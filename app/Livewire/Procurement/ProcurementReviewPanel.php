<?php

namespace App\Livewire\Procurement;

use App\Livewire\Procurement\Concerns\GuardsWhatsAppProcurement;
use App\Models\ProcurementRequest;
use App\Models\Subsidiary;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Mary\Traits\Toast;

class ProcurementReviewPanel extends Component
{
    use GuardsWhatsAppProcurement;
    use Toast;

    public ProcurementRequest $procurementRequest;

    public string $revisionReason = '';

    public string $rejectReason = '';

    public string $cancellationReason = '';

    public bool $revisionModal = false;

    public bool $verifyModal = false;

    public bool $rejectModal = false;

    public bool $cancelModal = false;

    public bool $negotiationModal = false;

    public ?int $subsidiaryId = null;

    public string $assignmentReason = '';

    public function mount(ProcurementRequest $procurementRequest): void
    {
        $this->authorizeAccess();
        $this->procurementRequest = $procurementRequest;
        $this->subsidiaryId = $procurementRequest->subsidiary_id;
        $this->loadDetails();
    }

    public function confirmVerify(): void
    {
        $this->authorizeInternalStaff();
        $this->verifyModal = true;
    }

    public function verify(): void
    {
        $this->authorizeInternalStaff();

        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        try {
            $this->procurementRequest->verify(auth()->user());
            $this->verifyModal = false;
            $this->refreshAfterTransition();
            $this->success('Pengajuan berhasil diverifikasi. Langkah berikutnya: tetapkan Anak Perusahaan lalu lanjutkan ke negosiasi.');
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    public function requestRevision(): void
    {
        $this->authorizeInternalStaff();

        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->validate([
            'revisionReason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $this->procurementRequest->requestRevision(auth()->user(), $this->revisionReason);
            $this->refreshAfterTransition();
            $this->revisionModal = false;
            $this->revisionReason = '';
            $this->success('Permintaan revisi berhasil dicatat. Langkah berikutnya: perbaiki data dan kirim ulang pengajuan.');
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    public function reject(): void
    {
        $this->authorizeInternalStaff();

        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->validate([
            'rejectReason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $this->procurementRequest->reject(auth()->user(), $this->rejectReason);
            $this->refreshAfterTransition();
            $this->rejectModal = false;
            $this->rejectReason = '';
            $this->success('Pengajuan ditolak dan alasannya telah dicatat.');
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    public function startNegotiation(): void
    {
        $this->authorizeInternalStaff();

        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        try {
            $this->procurementRequest->startNegotiation(auth()->user());
            $this->refreshAfterTransition();
            $this->negotiationModal = false;
            $this->success('Pengajuan berhasil diteruskan ke negosiasi. Langkah berikutnya: ajukan penawaran harga per item.');
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    public function confirmStartNegotiation(): void
    {
        $this->authorizeInternalStaff();
        abort_unless($this->procurementRequest->canStartNegotiation(), 403);

        $this->negotiationModal = true;
    }

    public function assignSubsidiary(): void
    {
        $this->authorizeInternalStaff();
        abort_if($this->procurementRequest->status === ProcurementRequest::STATUS_NEGOTIATION, 403);

        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->validate([
            'subsidiaryId' => ['required', 'integer', 'exists:subsidiaries,id'],
        ]);

        $subsidiary = Subsidiary::query()->findOrFail($this->subsidiaryId);

        // Pencegahan dini: periksa ketersediaan berkas kop surat Anak Perusahaan
        // sebelum Admin melanjutkan ke tahap negosiasi.
        $letterheadPath = $subsidiary->letterhead_path ?? null;
        $letterheadReady = is_string($letterheadPath) && $letterheadPath !== ''
            && Storage::disk('public')->exists($letterheadPath);

        if (! $letterheadReady) {
            $this->warning('Kop surat Anak Perusahaan '.$subsidiary->name.' belum tersedia. Silakan unggah berkas kop surat pada menu Anak Perusahaan sebelum melanjutkan ke tahap negosiasi.');
        }

        try {
            if ($this->procurementRequest->officialDocuments()->whereNotNull('issued_at')->exists()) {
                $this->procurementRequest->correctSubsidiary(
                    $subsidiary,
                    auth()->user(),
                    $this->assignmentReason
                );
            } else {
                $this->procurementRequest->assignSubsidiary($subsidiary, auth()->user());
            }

            $this->assignmentReason = '';
            $this->subsidiaryId = null;
            $this->refreshAfterTransition();
            $this->success('Anak Perusahaan transaksi berhasil ditetapkan beserta konfigurasi pajak yang tervalidasi.');
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    public function evaluateTaxConfiguration(): void
    {
        $this->authorizeInternalStaff();

        try {
            $result = $this->procurementRequest->evaluateTaxConfiguration(auth()->user());
            $this->refreshAfterTransition();
            if ($result['status'] === 'RESOLVED') {
                $this->success('Evaluasi pajak berhasil: aturan aktif diterapkan.');
            } else {
                $this->error('Evaluasi pajak: '.$result['basis']);
            }
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    public function cancelRequest(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if ($user->isSchool()) {
            $this->authorizeSchoolOwner();
        } else {
            $this->authorizeInternalStaff();
        }

        $this->validate([
            'cancellationReason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $this->procurementRequest->cancel($user, $this->cancellationReason);
            $this->refreshAfterTransition();
            $this->cancelModal = false;
            $this->cancellationReason = '';
            $this->success('Pengajuan berhasil dibatalkan.');
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    public function render()
    {
        $this->authorizeAccess();
        $this->loadDetails();

        return view('livewire.procurement.procurement-review-panel', [
            'activeSubsidiaries' => Subsidiary::query()->active()->orderBy('name')->get()
                ->map(fn (Subsidiary $subsidiary): array => [
                    'id' => $subsidiary->id,
                    'name' => $subsidiary->name.' · NPWP '.$subsidiary->npwp,
                ]),
        ]);
    }

    private function refreshAfterTransition(): void
    {
        $this->loadDetails();
        $this->dispatch('procurement-request-updated');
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
        $this->loadDetails();
    }

    private function loadDetails(): void
    {
        $this->procurementRequest->load([
            'school.account',
            'packageCategory',
            'fundingSource',
            'budgetYear',
            'items.unit',
            'histories.createdBy',
        ]);
    }

    private function authorizeInternalStaff(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && ($user->isAdmin() || $user->isSuperAdmin()), 403);
    }

    private function authorizeSchoolOwner(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isSchool() && $user->school_id, 403);
        abort_unless($this->procurementRequest->school_id === $user->school_id, 404);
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
}
