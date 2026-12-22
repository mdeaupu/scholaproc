<?php

namespace App\Livewire\Procurement;

use App\Models\ProcurementRequest;
use App\Models\ProcurementVerificationFile;
use App\Models\User;
use App\Services\ProcurementProcessingService;
use Exception;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Mary\Traits\Toast;

class VerificationPanel extends Component
{
    use Toast, WithFileUploads;

    public ProcurementRequest $procurementRequest;

    public string $receiptDate = '';

    public array $receiptRows = [];

    public string $receiptNotes = '';

    public $receiptPhoto = null;

    public $receiptDocument = null;

    public int $uploadKey = 0;

    public bool $showConfirmModal = false;

    public bool $showDeleteModal = false;

    public ?int $deletingFileId = null;

    public $photos = [];

    public $documents = [];

    public function mount(ProcurementRequest $procurementRequest): void
    {
        $this->procurementRequest = $procurementRequest;
        $this->loadFiles();
        $this->resetReceiptForm();
    }

    public function loadFiles(): void
    {
        $this->procurementRequest->load([
            'school',
            'verifiedBy',
            'items.unit',
            'items.receiptItems.receipt',
            'items.deliveryItems',
            'deliveries.recordedBy',
            'receipts.recordedBy',
            'receipts.verifiedBy',
            'receipts.items',
            'verificationFiles.uploader',
        ]);
        $allFiles = $this->procurementRequest->verificationFiles;

        $this->photos = $allFiles->where('file_type', ProcurementVerificationFile::TYPE_PHOTO)->values();
        $this->documents = $allFiles->where('file_type', ProcurementVerificationFile::TYPE_SIGNED_DOCUMENT)->values();
    }

    public function recordReceipt(ProcurementProcessingService $service): void
    {
        $this->authorizeSchool();

        $this->validate([
            'receiptDate' => ['required', 'date'],
            'receiptRows' => ['required', 'array'],
            'receiptRows.*.quantity' => ['nullable', 'integer', 'min:0'],
            'receiptRows.*.condition' => ['required', 'in:good,incomplete,damaged,non_conforming'],
            'receiptRows.*.issue_notes' => ['nullable', 'string', 'max:2000'],
            'receiptNotes' => ['nullable', 'string', 'max:2000'],
            'receiptPhoto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'receiptDocument' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $rows = array_filter(
            $this->receiptRows,
            fn (array $row): bool => (int) ($row['quantity'] ?? 0) > 0
        );

        $files = [];
        if ($this->receiptPhoto) {
            $files[] = [
                'file' => $this->receiptPhoto,
                'type' => ProcurementVerificationFile::TYPE_PHOTO,
                'notes' => null,
            ];
        }
        if ($this->receiptDocument) {
            $files[] = [
                'file' => $this->receiptDocument,
                'type' => ProcurementVerificationFile::TYPE_SIGNED_DOCUMENT,
                'notes' => null,
            ];
        }

        try {
            $service->recordReceipt(
                $this->procurementRequest,
                auth()->user(),
                $this->receiptDate,
                $rows,
                $this->receiptNotes ?: null,
                $files
            );

            $this->procurementRequest->refresh();
            $this->loadFiles();
            $this->resetReceiptForm();
            $this->success('Penerimaan barang berhasil dicatat. Langkah berikutnya: unggah bukti penerimaan dan konfirmasi penerimaan.');
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    private function resetReceiptForm(): void
    {
        $this->receiptDate = now(config('report.timezone', 'Asia/Jakarta'))->toDateString();
        $this->receiptNotes = '';
        $this->receiptPhoto = null;
        $this->receiptDocument = null;
        $this->uploadKey++;
        $this->receiptRows = $this->procurementRequest->items
            ->mapWithKeys(fn ($item) => [
                $item->id => [
                    'quantity' => null,
                    'condition' => 'good',
                    'issue_notes' => null,
                ],
            ])
            ->all();
    }

    public function openDeleteModal(int $fileId): void
    {
        $this->authorizeSchool();

        if ($this->procurementRequest->verified_at !== null) {
            $this->error('Tidak dapat menghapus file setelah verifikasi dikonfirmasi.');

            return;
        }

        $this->deletingFileId = $fileId;
        $this->showDeleteModal = true;
    }

    public function confirmDelete(ProcurementProcessingService $service): void
    {
        $this->authorizeSchool();

        if ($this->deletingFileId === null) {
            return;
        }

        try {
            $service->deleteVerificationFile($this->procurementRequest, auth()->user(), $this->deletingFileId);
            $this->loadFiles();
            $this->showDeleteModal = false;
            $this->deletingFileId = null;
            $this->success('File berhasil dihapus.');
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    public function openConfirmModal(): void
    {
        $this->authorizeSchool();

        if (! $this->procurementRequest->canConfirmReceipt()) {
            $this->error('Verifikasi tidak dapat dilakukan. Pastikan minimal 1 dokumen bertanda tangan sudah diunggah dan status pengadaan siap diverifikasi.');

            return;
        }

        $this->showConfirmModal = true;
    }

    public function confirmMarkVerified(): void
    {
        $this->authorizeSchool();

        try {
            $this->procurementRequest->markVerified(auth()->user());
            $this->procurementRequest->notifyReceiptVerified();
            $this->procurementRequest->refresh();
            $this->loadFiles();
            $this->showConfirmModal = false;
            $this->success('Barang telah berhasil diverifikasi diterima. Langkah berikutnya: tunggu verifikasi Admin untuk menerbitkan BAST.');

            $this->dispatch('scroll-to-bast');
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    private function authorizeSchool(): void
    {
        $user = auth()->user();
        abort_unless($user->isSchool() && $user->school_id === $this->procurementRequest->school_id, 403);
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        abort_unless(
            $user->isAdmin() || $user->isSuperAdmin()
            || ($user->isSchool() && (int) $user->school_id === (int) $this->procurementRequest->school_id),
            403
        );
    }

    public function getFileUrl($verificationFile): string
    {
        return route('procurement.verification-files.show', [
            'procurementRequest' => $this->procurementRequest->id,
            'verificationFile' => $verificationFile->id,
        ]);
    }

    protected function getListeners(): array
    {
        return array_merge(parent::getListeners(), [
            "echo-private:procurement.{$this->procurementRequest->id},ProcurementUpdated" => 'syncProcurement',
        ]);
    }

    public function syncProcurement(): void
    {
        $this->authorizeAccess();
        $this->procurementRequest->refresh();
        $this->loadFiles();
    }

    public function render()
    {
        return view('livewire.procurement.verification-panel', [
            'photos' => $this->photos,
            'documents' => $this->documents,
        ])->layout('layouts.app');
    }
}
