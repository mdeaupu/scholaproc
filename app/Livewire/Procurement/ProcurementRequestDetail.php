<?php

namespace App\Livewire\Procurement;

use App\Actions\Procurement\SubmitProcurementRequest as SubmitProcurementRequestAction;
use App\Models\Notification;
use App\Models\ProcurementRequest;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Mary\Traits\Toast;

class ProcurementRequestDetail extends Component
{
    use Toast;

    public ProcurementRequest $procurementRequest;

    public bool $confirmingDeleteDraft = false;

    #[Url(as: 'tab', history: true)]
    public string $activeTab = 'informasi';

    public function mount(ProcurementRequest $procurementRequest): void
    {
        $this->authorizeSchoolScope($procurementRequest);
        $this->procurementRequest = $procurementRequest;
        $this->markCurrentProcurementNotificationsAsRead();
        if ($procurementRequest->status === ProcurementRequest::STATUS_NEGOTIATION) {
            $this->activeTab = 'negosiasi';
        }
        $this->loadDetails();
        $this->advanceTabToStage();

        if (session()->has('toast_success')) {
            $this->success(
                title: 'Berhasil!',
                description: session('toast_success'),
                position: 'toast-top toast-end',
                icon: 'o-check-circle',
                css: 'alert-success'
            );
        }
    }

    public function submitRequest(SubmitProcurementRequestAction $submitRequest): void
    {
        $this->authorizeSchoolOwner();

        try {
            $this->procurementRequest = $submitRequest->handle($this->procurementRequest, auth()->user());
            $this->loadDetails(true);
            $this->success('Pengajuan berhasil dikirim untuk diverifikasi.');
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
        }
    }

    public function confirmDeleteDraft(): void
    {
        $this->authorizeSchoolOwner();
        abort_unless($this->procurementRequest->status === ProcurementRequest::STATUS_DRAFT, 403);

        $this->confirmingDeleteDraft = true;
    }

    public function setActiveTab(string $tab): void
    {
        abort_unless(in_array($tab, ['informasi', 'negosiasi', 'pengiriman', 'dokumen', 'riwayat'], true), 404);
        abort_if($this->isTabLocked($tab), 403);

        $this->activeTab = $tab;
    }

    public function isTabLocked(string $tab): bool
    {
        $request = $this->procurementRequest;
        $isSchool = auth()->user()?->isSchool() ?? false;

        $isEarlyStage = in_array($request->status, [
            ProcurementRequest::STATUS_DRAFT,
            ProcurementRequest::STATUS_NEEDS_REVISION,
            ProcurementRequest::STATUS_REJECTED,
            ProcurementRequest::STATUS_SUBMITTED,
        ], true);

        $isShippingUnlocked = in_array($request->status, [
            ProcurementRequest::STATUS_PRICE_AGREED,
            ProcurementRequest::STATUS_PROCESSING,
            ProcurementRequest::STATUS_PARTIALLY_RECEIVED,
            ProcurementRequest::STATUS_DISPUTED,
            ProcurementRequest::STATUS_RECEIVED,
            ProcurementRequest::STATUS_INVOICED,
            ProcurementRequest::STATUS_PAYMENT_PENDING,
            ProcurementRequest::STATUS_COMPLETED,
        ], true);

        return match ($tab) {
            'negosiasi' => $isEarlyStage || ($isSchool && ! $request->canShowNegotiation()),
            'pengiriman' => ! $isShippingUnlocked,
            'dokumen' => $isEarlyStage,
            default => false,
        };
    }

    public function tabLockReason(string $tab): string
    {
        return match ($tab) {
            'negosiasi' => 'Prasyarat: Pengajuan harus diverifikasi & ditetapkan anak perusahaan',
            'pengiriman' => 'Prasyarat: Harga negosiasi harus disepakati terlebih dahulu',
            'dokumen' => 'Prasyarat: Pengajuan harus diverifikasi terlebih dahulu',
            default => '',
        };
    }

    public function markCurrentProcurementNotificationsAsRead(): void
    {
        $user = auth()->user();

        if (! $user) {
            return;
        }

        $query = Notification::inApp()
            ->where('procurement_request_id', $this->procurementRequest->id)
            ->unread();

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            $query->forInternal();
        } elseif ($user->isSchool() && $user->school_id) {
            $query->forSchool($user->school_id);
        }

        if ($query->update(['read_at' => now()]) > 0) {
            $this->dispatch('notifications-updated');
        }
    }

    public function getLatestFailedWhatsappProperty(): ?Notification
    {
        return Notification::where('procurement_request_id', $this->procurementRequest->id)
            ->where('channel', Notification::CHANNEL_WHATSAPP)
            ->whereIn('status', [Notification::STATUS_FAILED, Notification::STATUS_PENDING])
            ->latest()
            ->first();
    }

    public function retryLastWhatsappNotification(): void
    {
        $user = auth()->user();
        abort_unless($user?->isSuperAdmin() || $user?->isAdmin(), 403);

        $notification = $this->latestFailedWhatsapp;

        if (! $notification) {
            $this->error('Tidak ada notifikasi WhatsApp gagal yang dapat dikirim ulang.');

            return;
        }

        $notification->retry();

        $this->success('Notifikasi WhatsApp berhasil dikirim ulang.');
    }

    private function defaultTabForStatus(string $status): string
    {
        return match (true) {
            in_array($status, [
                ProcurementRequest::STATUS_DRAFT,
                ProcurementRequest::STATUS_SUBMITTED,
                ProcurementRequest::STATUS_NEEDS_REVISION,
                ProcurementRequest::STATUS_VERIFIED,
            ], true) => 'informasi',
            $status === ProcurementRequest::STATUS_NEGOTIATION => 'negosiasi',
            in_array($status, [
                ProcurementRequest::STATUS_PRICE_AGREED,
                ProcurementRequest::STATUS_PROCESSING,
                ProcurementRequest::STATUS_PARTIALLY_RECEIVED,
                ProcurementRequest::STATUS_DISPUTED,
                ProcurementRequest::STATUS_RECEIVED,
                ProcurementRequest::STATUS_INVOICED,
                ProcurementRequest::STATUS_PAYMENT_PENDING,
            ], true) => 'pengiriman',
            $status === ProcurementRequest::STATUS_COMPLETED => 'dokumen',
            default => 'informasi',
        };
    }

    private function advanceTabToStage(): void
    {
        $target = $this->defaultTabForStatus($this->procurementRequest->status);

        if ($this->stageOrder($target) > $this->stageOrder($this->activeTab)) {
            $this->activeTab = $target;
        }
    }

    private function stageOrder(string $tab): int
    {
        return match ($tab) {
            'informasi' => 0,
            'negosiasi' => 1,
            'pengiriman' => 2,
            'dokumen' => 3,
            'riwayat' => 99,
            default => -1,
        };
    }

    public function deleteDraft()
    {
        $this->authorizeSchoolOwner();
        abort_unless($this->procurementRequest->status === ProcurementRequest::STATUS_DRAFT, 403);

        DB::transaction(function (): void {
            $this->procurementRequest->items->each(fn ($item) => $item->delete());
            $this->procurementRequest->delete();
        });

        $this->confirmingDeleteDraft = false;
        session()->flash('toast_success', 'Draft pengajuan berhasil dihapus.');

        return $this->redirectRoute('procurement.index', navigate: true);
    }

    public function render()
    {
        $this->authorizeSchoolScope($this->procurementRequest);
        $this->loadDetails();

        return view('livewire.procurement.procurement-request-detail')
            ->layout('layouts.app');
    }

    #[On('procurement-request-updated')]
    public function refreshDetails(): void
    {
        $this->authorizeSchoolScope($this->procurementRequest);
        $this->procurementRequest->refresh();
        $this->loadDetails(true);
        $this->markCurrentProcurementNotificationsAsRead();
        $this->advanceTabToStage();
    }

    protected function getListeners(): array
    {
        return array_merge(parent::getListeners(), [
            "echo-private:procurement.{$this->procurementRequest->id},ProcurementUpdated" => 'syncProcurement',
        ]);
    }

    public function syncProcurement(): void
    {
        $this->refreshDetails();
    }

    private function loadDetails(bool $force = false): void
    {
        $method = $force ? 'load' : 'loadMissing';

        // Relasi inti header — selalu dibutuhkan (ringkasan yang selalu terlihat)
        $this->procurementRequest->{$method}([
            'school.account',
            'packageCategory',
            'fundingSource',
            'budgetYear',
            'items.unit',
        ]);

        // Relasi berat khusus tab — muat hanya saat tab relevan aktif
        if ($this->activeTab === 'riwayat') {
            $this->procurementRequest->{$method}('histories.createdBy');
        }

        if ($this->activeTab === 'pengiriman') {
            $this->procurementRequest->{$method}([
                'deliveries.items.requestItem',
                'receipts.items.requestItem',
            ]);
        }

        if ($this->activeTab === 'dokumen') {
            $this->procurementRequest->{$method}('documents');
        }
    }

    private function authorizeSchoolScope(ProcurementRequest $request): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        abort_unless(! $user->isSchool() || $request->school_id === $user->school_id, 404);
    }

    private function authorizeSchoolOwner(): void
    {
        $user = auth()->user();
        abort_unless($user?->isSchool() && $user->school_id, 403);
        abort_unless($this->procurementRequest->school_id === $user->school_id, 404);
    }
}
