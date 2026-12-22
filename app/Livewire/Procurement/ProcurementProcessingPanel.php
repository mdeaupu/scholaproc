<?php

namespace App\Livewire\Procurement;

use App\Events\ProcurementUpdated;
use App\Livewire\Procurement\Concerns\GuardsWhatsAppProcurement;
use App\Models\ProcurementPayment;
use App\Models\ProcurementReceipt;
use App\Models\ProcurementReceiptItem;
use App\Models\ProcurementRequest;
use App\Models\User;
use App\Services\DocumentGenerationService;
use App\Services\NotificationService;
use App\Services\ProcurementProcessingService;
use Exception;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Mary\Traits\Toast;

class ProcurementProcessingPanel extends Component
{
    use GuardsWhatsAppProcurement;
    use Toast;

    public ProcurementRequest $procurementRequest;

    public string $deliveryDate = '';

    public string $receiptDate = '';

    public array $deliveryQuantities = [];

    public array $receiptRows = [];

    public string $deliveryNotes = '';

    public string $receiptNotes = '';

    public string $resolutionNotes = '';

    public string $paymentAmount = '';

    public string $paymentMethod = '';

    public array $paymentMethodOptions = [
        ['id' => 'cash', 'name' => 'Cash'],
        ['id' => 'transfer', 'name' => 'Transfer'],
    ];

    public string $paymentReference = '';

    public string $paymentDate = '';

    public bool $confirmingComplete = false;

    public string $inspectorName = '';

    public string $inspectorNip = '';

    public string $inspectorTitle = 'Pemeriksa Barang';

    public bool $editingSignatories = false;

    public function mount(ProcurementRequest $procurementRequest): void
    {
        $this->procurementRequest = $procurementRequest;
        $this->authorizeAccess();
        $this->deliveryDate = now(config('report.timezone', 'Asia/Jakarta'))->toDateString();
        $this->receiptDate = now(config('report.timezone', 'Asia/Jakarta'))->toDateString();
        $this->paymentDate = now(config('report.timezone', 'Asia/Jakarta'))->toDateString();
        $this->loadDetails();
        $this->fillInspectorForm();
        $this->syncPaymentAmount();
    }

    private function syncPaymentAmount(): void
    {
        if (
            $this->paymentAmount === ''
            && $this->procurementRequest->invoice
            && ! $this->procurementRequest->invoice->payment
        ) {
            $this->paymentAmount = number_format(
                (float) $this->procurementRequest->invoice->total_amount,
                2,
                '.',
                ''
            );
        }
    }

    public function startProcessing(ProcurementProcessingService $service): void
    {
        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->perform(fn () => $service->startProcessing($this->procurementRequest, auth()->user()), 'Pemrosesan pesanan dimulai. Langkah berikutnya: catat pengiriman barang ke sekolah.');
    }

    public function recordDelivery(ProcurementProcessingService $service): void
    {
        $this->authorizeInternal();

        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->validate([
            'deliveryDate' => ['required', 'date'],
            'deliveryQuantities' => ['required', 'array'],
            'deliveryQuantities.*' => ['nullable', 'integer', 'min:0'],
            'deliveryNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        $quantities = array_filter(
            array_map('intval', $this->deliveryQuantities),
            fn (int $quantity): bool => $quantity > 0
        );

        $this->perform(fn () => $service->recordDelivery(
            $this->procurementRequest,
            auth()->user(),
            $this->deliveryDate,
            $this->deliveryQuantities,
            $this->deliveryNotes
        ), 'Pengiriman berhasil dicatat. Langkah berikutnya: verifikasi penerimaan barang oleh sekolah.');
        $this->deliveryNotes = '';
        $this->deliveryQuantities = [];
    }

    public function recordReceipt(ProcurementProcessingService $service): void
    {
        $this->authorizeInternal();

        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->validate([
            'receiptDate' => ['required', 'date'],
            'receiptRows' => ['required', 'array'],
            'receiptRows.*.quantity' => ['nullable', 'integer', 'min:0'],
            'receiptRows.*.condition' => ['required', 'in:good,incomplete,damaged,non_conforming'],
            'receiptRows.*.issue_notes' => ['nullable', 'string', 'max:2000'],
            'receiptNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        $rows = array_filter(
            $this->receiptRows,
            fn (array $row): bool => (int) ($row['quantity'] ?? 0) > 0
        );
        $this->perform(fn () => $service->recordReceipt(
            $this->procurementRequest,
            auth()->user(),
            $this->receiptDate,
            $rows,
            $this->receiptNotes
        ), 'Penerimaan barang berhasil dicatat. Langkah berikutnya: unggah bukti dan konfirmasi penerimaan.');
        $this->receiptRows = [];
        $this->receiptNotes = '';
    }

    public function verifyReceipt(int $receiptId, ProcurementProcessingService $service): void
    {
        $this->authorizeInternal();

        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $receipt = $this->procurementRequest->receipts()->findOrFail($receiptId);
        $this->perform(fn () => $service->verifyReceipt($receipt, auth()->user()), 'Penerimaan berhasil diverifikasi. Langkah berikutnya: proses Invoice setelah BAST diterbitkan.');
    }

    public function resolveIssue(int $itemId, ProcurementProcessingService $service): void
    {
        $this->authorizeInternal();

        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->validate(['resolutionNotes' => ['required', 'string', 'min:5', 'max:2000']]);

        $item = ProcurementReceiptItem::query()
            ->whereHas('receipt', fn ($query) => $query->where('procurement_request_id', $this->procurementRequest->id))
            ->findOrFail($itemId);
        $this->perform(fn () => $service->resolveReceiptIssue($item, auth()->user(), $this->resolutionNotes), 'Isu penerimaan telah diselesaikan. Langkah berikutnya: lanjutkan verifikasi penerimaan barang.');
        $this->resolutionNotes = '';
    }

    public function processInvoice(ProcurementProcessingService $service): void
    {
        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->perform(fn () => $service->processInvoice($this->procurementRequest, auth()->user()), 'Invoice berhasil diterbitkan. Langkah berikutnya: catat pembayaran.');
        $this->syncPaymentAmount();
    }

    public function recordPayment(ProcurementProcessingService $service): void
    {
        $this->authorizeInternal();

        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->validate([
            'paymentAmount' => ['required', 'string', 'max:50'],
            'paymentMethod' => ['required', 'string', 'in:cash,transfer'],
            'paymentReference' => ['nullable', 'string', 'max:255'],
            'paymentDate' => ['required', 'date'],
        ]);

        $invoice = $this->procurementRequest->invoice()->firstOrFail();

        $amountRaw = (string) $this->paymentAmount;
        if (str_contains($amountRaw, ',')) {
            $amountRaw = str_replace('.', '', $amountRaw);
            $amountRaw = str_replace(',', '.', $amountRaw);
        }
        $amount = (float) $invoice->total_amount;

        $this->perform(fn () => $service->recordPayment(
            $invoice,
            auth()->user(),
            $amount,
            $this->paymentMethod,
            $this->paymentReference,
            $this->paymentDate
        ), 'Pembayaran berhasil dicatat. Langkah berikutnya: konfirmasi pembayaran.');
        $this->paymentAmount = '';
        $this->paymentMethod = '';
        $this->paymentReference = '';
    }

    public function confirmPayment(ProcurementProcessingService $service): void
    {
        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $payment = $this->procurementRequest->invoice?->payment;
        abort_unless($payment instanceof ProcurementPayment, 404);
        $this->perform(fn () => $service->confirmPayment($payment, auth()->user()), 'Pembayaran telah dikonfirmasi. Langkah berikutnya: terbitkan Kuitansi.');
    }

    public function issueReceipt(DocumentGenerationService $documents): void
    {
        $this->perform(fn () => $documents->issue($this->procurementRequest, 'receipt', auth()->user()), 'Kuitansi telah diterbitkan.');
    }

    public function canIssuePurchaseOrder(): bool
    {
        $request = $this->procurementRequest;

        if ($this->editingSignatories) {
            return false;
        }

        return $request->status === ProcurementRequest::STATUS_PRICE_AGREED
            && $request->isTotalsLocked()
            && $request->hasSubsidiary()
            && $request->isTaxConfigurationValidated()
            && filled($request->school?->principal_name)
            && $request->hasSignatories()
            && ! $request->hasIssuedDocument('purchase_order');
    }

    public function headmasterSignatory(): ?array
    {
        $school = $this->procurementRequest->school;
        $saved = $this->procurementRequest->signatories->firstWhere('role', 'headmaster');

        if ($saved) {
            return [
                'name' => $saved->name,
                'nip' => $saved->nip,
                'title' => $saved->title ?: 'Kepala Sekolah',
            ];
        }

        return [
            'name' => $school?->principal_name ?? '-',
            'nip' => $school?->principal_nip ?? null,
            'title' => 'Kepala Sekolah',
        ];
    }

    public function editSignatories(): void
    {
        $this->authorizeSchoolOwner();

        $this->editingSignatories = true;
    }

    public function cancelEditSignatories(): void
    {
        $this->authorizeSchoolOwner();

        $this->fillInspectorForm();
        $this->resetValidation();
        $this->editingSignatories = false;
    }

    public function saveSignatories(): void
    {
        $this->authorizeSchoolOwner();

        if ($this->procurementRequest->hasIssuedDocument('purchase_order')) {
            $this->error('Surat Pesanan sudah terbit. Data penandatanganan tidak dapat diubah kembali.');

            return;
        }

        $this->inspectorName = trim((string) $this->inspectorName);
        $this->inspectorNip = trim((string) $this->inspectorNip);
        $this->inspectorTitle = trim((string) $this->inspectorTitle);

        $this->validate([
            'inspectorName' => ['required', 'string', 'max:255'],
            'inspectorNip' => ['nullable', 'string', 'max:50'],
            'inspectorTitle' => ['required', 'string', 'max:100'],
        ], [
            'inspectorName.required' => 'Nama Pemeriksa Barang wajib diisi.',
            'inspectorTitle.required' => 'Jabatan Pemeriksa Barang wajib diisi.',
        ]);

        $school = $this->procurementRequest->school;

        $this->performSchool(function () use ($school): void {
            $this->procurementRequest->signatories()->updateOrCreate(
                ['role' => 'headmaster'],
                [
                    'name' => $school->principal_name ?? '-',
                    'nip' => $school->principal_nip,
                    'title' => 'Kepala Sekolah',
                ]
            );

            $this->procurementRequest->signatories()->updateOrCreate(
                ['role' => 'inspector'],
                [
                    'name' => trim((string) $this->inspectorName),
                    'nip' => trim((string) $this->inspectorNip) !== '' ? trim((string) $this->inspectorNip) : null,
                    'title' => trim((string) $this->inspectorTitle),
                ]
            );
        }, 'Penandatangan sekolah berhasil disimpan. Kepala Sekolah diisi otomatis dari profil sekolah.');

        $this->fillInspectorForm();
        $this->editingSignatories = false;
    }

    public function issuePurchaseOrder(DocumentGenerationService $documents): void
    {
        $this->authorizeSchoolOwner();

        $request = $this->procurementRequest;

        if (! $request->isTotalsLocked()) {
            $this->error('Total harga belum dikunci. Pastikan kesepakatan harga sudah disetujui dan total telah terkunci.');

            return;
        }

        if (! $request->hasSubsidiary()) {
            $this->error('Anak Perusahaan belum ditetapkan pada transaksi ini.');

            return;
        }

        if (! $request->isTaxConfigurationValidated()) {
            $this->error('Konfigurasi pajak transaksi belum tervalidasi.');

            return;
        }

        if (blank($request->school?->principal_name)) {
            $this->error('Data profil sekolah belum lengkap; nama Kepala Sekolah wajib diisi di database sekolah.');

            return;
        }

        if (! $request->hasSignatories()) {
            $this->error('Penandatangan sekolah belum lengkap. Simpan Kepala Sekolah dan Pemeriksa Barang terlebih dahulu sebelum menerbitkan Surat Pesanan.');

            return;
        }

        $this->performSchool(function () use ($request, $documents): void {
            $documents->issue($request, 'purchase_order', auth()->user());

            // Auto-transisi ke pemrosesan setelah Surat Pesanan terbit, jika prasyarat terpenuhi.
            $fresh = $request->fresh();
            if (
                $fresh->status === ProcurementRequest::STATUS_PRICE_AGREED
                && $fresh->isTotalsLocked()
                && $fresh->hasSubsidiary()
                && $fresh->isTaxConfigurationValidated()
                && $fresh->hasIssuedDocument('purchase_order')
            ) {
                $fresh->update(['status' => ProcurementRequest::STATUS_PROCESSING]);
                $fresh->recordHistory(auth()->user(), ProcurementRequest::STATUS_PROCESSING, 'Pemrosesan pesanan dimulai otomatis setelah terbitnya Surat Pesanan.');
            }
        }, 'Surat Pesanan telah diterbitkan oleh sekolah. Transaksi telah melanjut ke tahap pemrosesan pengiriman barang.');

        DB::afterCommit(function () use ($request): void {
            try {
                $fresh = $request->fresh();
                ProcurementUpdated::dispatch(
                    procurementId: $fresh->id,
                    schoolId: $fresh->school_id,
                    status: $fresh->status,
                    eventAction: 'purchase_order_issued',
                    updatedBy: auth()->id(),
                );

                if ($fresh->status === ProcurementRequest::STATUS_PROCESSING) {
                    app(NotificationService::class)->notify($fresh, 'processing_started', [], auth()->user());
                }
            } catch (\Throwable $e) {
                \Log::warning('Gagal broadcast terbitnya Surat Pesanan', [
                    'request_id' => $request->id,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    public function complete(): void
    {
        if (! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->perform(fn () => $this->procurementRequest->complete(auth()->user()), 'Pengadaan telah ditandai selesai. Semua administrasi pembayaran dan dokumen telah tuntas.');
        $this->confirmingComplete = false;
    }

    public function render()
    {
        $this->authorizeAccess();
        $this->loadDetails();

        return view('livewire.procurement.procurement-processing-panel', [
            'openIssues' => $this->procurementRequest->receipts
                ->flatMap(fn (ProcurementReceipt $receipt) => $receipt->items)
                ->where('follow_up_status', ProcurementReceiptItem::FOLLOW_UP_OPEN),
            'canIssuePurchaseOrder' => $this->canIssuePurchaseOrder(),
            'poIssued' => $this->procurementRequest->hasIssuedDocument('purchase_order'),
            'headmaster' => $this->headmasterSignatory(),
            'signatories' => $this->procurementRequest->signatories->keyBy('role'),
            'inspectorName' => $this->inspectorName,
            'inspectorNip' => $this->inspectorNip,
            'inspectorTitle' => $this->inspectorTitle,
            'editingSignatories' => $this->editingSignatories,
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
        $this->loadDetails();
        $this->fillInspectorForm();
        $this->syncPaymentAmount();
    }

    private function loadDetails(): void
    {
        $this->procurementRequest->load([
            'school',
            'signatories',
            'items.unit',
            'items.deliveryItems',
            'items.receiptItems.receipt',
            'deliveries.items.requestItem',
            'receipts.recordedBy',
            'receipts.items.requestItem',
            'invoice.payment',
            'documents',
        ]);
    }

    private function perform(callable $action, ?string $successMessage = null): void
    {
        $this->authorizeInternal();

        try {
            $action();
            $this->loadDetails();
            $this->dispatch('procurement-request-updated');
            $this->success($successMessage ?? 'Perubahan pemrosesan berhasil dicatat.');
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    private function authorizeInternal(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && ($user->isAdmin() || $user->isSuperAdmin()), 403);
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

    private function authorizeSchoolOwner(): void
    {
        $user = auth()->user();
        abort_unless(
            $user instanceof User
            && $user->isSchool()
            && (int) $user->school_id === (int) $this->procurementRequest->school_id,
            403
        );
    }

    private function fillInspectorForm(): void
    {
        $existing = $this->procurementRequest->signatories->keyBy('role');
        $inspector = $existing->get('inspector');

        $this->inspectorName = (string) ($inspector?->name ?? '');
        $this->inspectorNip = (string) ($inspector?->nip ?? '');
        $this->inspectorTitle = (string) ($inspector?->title ?? 'Pemeriksa Barang');
    }

    private function performSchool(callable $action, ?string $successMessage = null): void
    {
        $this->authorizeSchoolOwner();

        try {
            $action();
            $this->loadDetails();
            $this->dispatch('procurement-request-updated');
            $this->success($successMessage ?? 'Perubahan berhasil dicatat.');
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
        }
    }
}
