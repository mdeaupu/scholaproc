<?php

namespace App\Livewire\Procurement;

use App\Livewire\Procurement\Concerns\GuardsWhatsAppProcurement;
use App\Models\ProcurementNegotiation;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\User;
use App\Services\DocumentGenerationService;
use Exception;
use Illuminate\Support\Collection;
use Livewire\Component;
use LogicException;
use Mary\Traits\Toast;

class NegotiationPanel extends Component
{
    use GuardsWhatsAppProcurement;
    use Toast;

    public ProcurementRequest $procurementRequest;

    public ?int $selectedItemId = null;

    public $items = [];

    public float $offerPrice = 0;

    public string $offerNotes = '';

    public bool $showRejectModal = false;

    public ?int $rejectingNegotiationId = null;

    public string $rejectReason = '';

    public bool $showDetailModal = false;

    public ?ProcurementNegotiation $detailNegotiation = null;

    public function mount(ProcurementRequest $procurementRequest): void
    {
        $this->procurementRequest = $procurementRequest;
        $this->loadItems();

        if ($this->items->isNotEmpty() && ! $this->selectedItemId) {
            $this->selectedItemId = $this->items->first()->id;
        }
    }

    public function loadItems(): void
    {
        $this->procurementRequest->load('items.unit', 'items.negotiations');
        $this->items = $this->procurementRequest->items;
    }

    public function selectItem(int $itemId): void
    {
        $this->selectedItemId = $itemId;
        $this->resetOfferFields();
    }

    private function getSelectedItem(): ?ProcurementRequestItem
    {
        if (! $this->selectedItemId) {
            return null;
        }

        return $this->items->firstWhere('id', $this->selectedItemId);
    }

    private function getNegotiations(): Collection
    {
        if (! $this->selectedItemId) {
            return collect();
        }

        $item = $this->procurementRequest->items()
            ->whereKey($this->selectedItemId)
            ->first();

        if (! $item) {
            return collect();
        }

        return $item->negotiations()
            ->with('user')
            ->orderBy('round_number')
            ->get();
    }

    public function offer(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if (! $user->isSchool() && ! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->validate([
            'offerPrice' => 'required|numeric|min:1',
        ], [
            'offerPrice.required' => 'Harga penawaran wajib diisi.',
            'offerPrice.numeric' => 'Harga harus berupa angka.',
            'offerPrice.min' => 'Harga minimal Rp 1.',
        ]);

        $item = ProcurementRequestItem::query()
            ->where('procurement_request_id', $this->procurementRequest->id)
            ->findOrFail($this->selectedItemId);

        $offeredBy = $user->isSchool()
            ? ProcurementNegotiation::OFFERED_BY_SCHOOL
            : ProcurementNegotiation::OFFERED_BY_ADMIN;

        try {
            $negotiation = ProcurementNegotiation::offer(
                $item,
                $user,
                $offeredBy,
                $this->offerPrice,
                $this->offerNotes ?: null
            );

            $this->procurementRequest->notifyNegotiationOffer($item, $negotiation);

            $this->success('Tawaran harga berhasil diajukan. Langkah berikutnya: tunggu tanggapan atau terima penawaran pihak lawan.');
            $this->resetOfferFields();
            $this->loadItems();
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    public function accept(int $negotiationId): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if (! $user->isSchool() && ! $this->ensureWhatsAppConnected()) {
            return;
        }

        if (! $user->canDecideNegotiation($this->procurementRequest)
            && ! $user->isAdmin()
            && ! $user->isSuperAdmin()) {
            $this->error('Anda tidak memiliki hak akses untuk menerima tawaran.');

            return;
        }

        $negotiation = $this->findNegotiationForRequest($negotiationId);

        try {
            $negotiation->accept($user);
            $item = $negotiation->procurementRequestItem;
            $this->procurementRequest->notifyNegotiationDecided($item, $negotiation, 'accepted');
            $this->procurementRequest->refresh();

            if ($this->procurementRequest->status === ProcurementRequest::STATUS_PRICE_AGREED) {
                $this->dispatch('procurement-request-updated');

                // Terbitkan dokumen hasil negosiasi secara otomatis (non-blokir).
                // Gagalnya berkas kop surat tidak boleh membatalkan persetujuan item terakhir.
                try {
                    app(DocumentGenerationService::class)->issue($this->procurementRequest, 'negotiation', $user);
                } catch (LogicException $e) {
                    $this->warning('Semua harga telah disepakati. Dokumen hasil negosiasi gagal diterbitkan secara otomatis: '.$e->getMessage().'. Buka tab Dokumen untuk menerbitkan dokumen setelah melengkapi berkas kop surat Anak Perusahaan.');
                }

                if (auth()->user()->isSchool()) {
                    $this->success('Semua harga telah disepakati. Konfirmasi Kepala Sekolah, lengkapi Pemeriksa Barang, lalu terbitkan Surat Pesanan.');
                } else {
                    $this->success('Semua harga telah disepakati. Menunggu Sekolah menerbitkan Surat Pesanan sebelum pemrosesan pengiriman dimulai.');
                }
            } else {
                $this->success('Tawaran harga diterima. Langkah berikutnya: jika semua harga disepakati, lanjutkan ke tab Dokumen.');
            }
            $this->loadItems();
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    public function openRejectModal(int $negotiationId): void
    {
        $user = auth()->user();

        if (! $user->canDecideNegotiation($this->procurementRequest)) {
            $this->error('Anda tidak memiliki hak akses untuk menolak tawaran.');

            return;
        }

        $this->rejectingNegotiationId = $negotiationId;
        $this->rejectReason = '';
        $this->showRejectModal = true;
    }

    public function confirmReject(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        if (! $user->isSchool() && ! $this->ensureWhatsAppConnected()) {
            return;
        }

        $this->validate([
            'rejectReason' => 'required|string|min:3',
        ], [
            'rejectReason.required' => 'Alasan penolakan wajib diisi.',
            'rejectReason.min' => 'Alasan minimal 3 karakter.',
        ]);

        abort_if($this->rejectingNegotiationId === null, 404);
        $negotiation = $this->findNegotiationForRequest($this->rejectingNegotiationId);

        try {
            $negotiation->reject($user, $this->rejectReason);
            $item = $negotiation->procurementRequestItem;
            $decidedBy = $user->isSchool() ? 'school' : 'admin';
            $this->procurementRequest->notifyNegotiationDecided($item, $negotiation, 'rejected', [
                'decided_by' => $decidedBy,
            ]);
            $this->success('Tawaran harga ditolak. Langkah berikutnya: ajukan penawaran balik baru jika diperlukan.');
            $this->showRejectModal = false;
            $this->rejectingNegotiationId = null;
            $this->rejectReason = '';
            $this->loadItems();
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    public function showDetail(int $negotiationId): void
    {
        $this->detailNegotiation = $this->findNegotiationForRequest($negotiationId)->load('user');
        $this->showDetailModal = true;
    }

    public function render()
    {
        return view('livewire.procurement.negotiation-panel', [
            'selectedItem' => $this->getSelectedItem(),
            'negotiations' => $this->getNegotiations(),
        ])->layout('layouts.app');
    }

    protected function getListeners(): array
    {
        return array_merge(parent::getListeners(), [
            "echo-private:procurement.{$this->procurementRequest->id},ProcurementUpdated" => 'syncProcurement',
        ]);
    }

    public function syncProcurement(): void
    {
        $this->procurementRequest->refresh();
        $this->loadItems();
    }

    private function resetOfferFields(): void
    {
        $this->offerPrice = 0;
        $this->offerNotes = '';
    }

    private function findNegotiationForRequest(int $negotiationId): ProcurementNegotiation
    {
        return ProcurementNegotiation::query()
            ->whereHas('procurementRequestItem', fn ($query) => $query
                ->where('procurement_request_id', $this->procurementRequest->id))
            ->findOrFail($negotiationId);
    }
}
