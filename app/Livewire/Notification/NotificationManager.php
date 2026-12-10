<?php

namespace App\Livewire\Notification;

use App\Models\Notification;
use App\Services\WhatsAppService;
use Livewire\Component;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class NotificationManager extends Component
{
    use Toast, WithPagination;

    public string $statusFilter = 'all';

    public string $channelFilter = 'all';

    public string $search = '';

    public bool $showDeleteModal = false;

    public ?int $deletingNotificationId = null;

    public bool $showDetailModal = false;

    public ?Notification $detailNotification = null;

    public string $waStatus = 'UNKNOWN';

    public ?string $waPhoneName = null;

    private const SORTABLE_COLUMNS = ['channel', 'recipient', 'status', 'created_at'];

    public array $sortBy = ['column' => 'created_at', 'direction' => 'desc'];

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user->isSuperAdmin() || $user->isAdmin(), 403);

        $this->checkWhatsAppStatus();
    }

    public function checkWhatsAppStatus(): void
    {
        /** @var WhatsAppService $wa */
        $wa = app(WhatsAppService::class);

        $info = $wa->getSessionInfo();

        if ($info) {
            $this->waStatus = $info['status'] ?? 'UNKNOWN';
            $this->waPhoneName = $info['me']['pushName'] ?? null;
        } else {
            $this->waStatus = 'UNAVAILABLE';
            $this->waPhoneName = null;
        }
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedChannelFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function pollNotifications(): void
    {
        $this->checkWhatsAppStatus();
        $this->dispatch('$refresh');
    }

    public function sendAllPending(): void
    {
        $this->authorizeInternal();

        $pending = Notification::where('status', Notification::STATUS_PENDING)
            ->where('channel', Notification::CHANNEL_WHATSAPP)
            ->get();

        foreach ($pending as $notification) {
            $notification->retry();
        }

        $this->success('Proses kirim ulang semua WhatsApp menunggu selesai.');
    }

    public function resend(int $notificationId): void
    {
        $this->authorizeInternal();

        $notification = Notification::findOrFail($notificationId);

        if ($notification->channel !== Notification::CHANNEL_WHATSAPP) {
            $this->error('Hanya notifikasi WhatsApp yang dapat dikirim ulang dari halaman ini.');

            return;
        }

        if ($notification->status === Notification::STATUS_SENT) {
            $this->error('Notifikasi WhatsApp sudah terkirim. Tidak perlu dikirim ulang.');

            return;
        }

        $notification->retry();

        $this->success('Notifikasi WhatsApp berhasil dikirim ulang.');
    }

    private function emailNotificationsEnabled(): bool
    {
        return (bool) config('mail.email_notifications_enabled', false);
    }

    public function getChannelFilterOptionsProperty(): array
    {
        $options = [
            ['id' => 'all', 'name' => 'Semua Channel'],
            ['id' => 'whatsapp', 'name' => 'WhatsApp'],
        ];

        if ($this->emailNotificationsEnabled()) {
            $options[] = ['id' => 'email', 'name' => 'Email'];
        }

        return $options;
    }

    public function openDeleteModal(int $notificationId): void
    {
        $this->deletingNotificationId = $notificationId;
        $this->showDeleteModal = true;
    }

    public function confirmDelete(): void
    {
        $this->authorizeInternal();

        $notification = Notification::findOrFail($this->deletingNotificationId);
        $notification->delete();

        $this->showDeleteModal = false;
        $this->deletingNotificationId = null;
        $this->success('Notifikasi berhasil dihapus.');
    }

    public function delete(int $notificationId): void
    {
        $this->authorizeInternal();

        $notification = Notification::findOrFail($notificationId);
        $notification->delete();
        $this->success('Notifikasi berhasil dihapus.');
    }

    public function toggleRead(int $notificationId): void
    {
        $notification = Notification::findOrFail($notificationId);

        if ($notification->isRead()) {
            $notification->markAsUnread();
            $this->success('Notifikasi ditandai belum dibaca.');
        } else {
            $notification->markAsRead();
            $this->success('Notifikasi ditandai sudah dibaca.');
        }
    }

    public function showDetail(int $notificationId): void
    {
        $this->detailNotification = Notification::with('procurementRequest.school', 'triggeredBy')
            ->findOrFail($notificationId);

        if (! $this->detailNotification->isRead()) {
            $this->detailNotification->markAsRead();
        }

        $this->showDetailModal = true;
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, self::SORTABLE_COLUMNS, true)) {
            return;
        }

        if ($this->sortBy['column'] === $column) {
            $this->sortBy['direction'] = $this->sortBy['direction'] === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = ['column' => $column, 'direction' => 'asc'];
        }

        $this->resetPage();
    }

    private function authorizeInternal(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin() || auth()->user()?->isAdmin(), 403);
    }

    public function render()
    {
        $sortColumn = in_array($this->sortBy['column'] ?? null, self::SORTABLE_COLUMNS, true)
            ? $this->sortBy['column']
            : 'created_at';
        $sortDirection = ($this->sortBy['direction'] ?? null) === 'asc' ? 'asc' : 'desc';

        $query = Notification::with('procurementRequest.school')
            ->orderBy($sortColumn, $sortDirection);

        if ($this->emailNotificationsEnabled()) {
            if ($this->channelFilter !== 'all') {
                $query->where('channel', $this->channelFilter);
            }
        } else {
            $query->where('channel', Notification::CHANNEL_WHATSAPP);
        }

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('recipient', 'like', "%{$this->search}%")
                    ->orWhere('message_content', 'like', "%{$this->search}%");
            });
        }

        $notifications = $query->paginate(15);

        $firstItem = $notifications->firstItem();
        if ($firstItem !== null) {
            $notifications->getCollection()->each(function ($notif, int $index) use ($firstItem) {
                $notif->setAttribute('row_no', $firstItem + $index);
            });
        }

        $baseStats = Notification::where('channel', Notification::CHANNEL_WHATSAPP);

        $stats = [
            'total' => $baseStats->count(),
            'pending' => $baseStats->pending()->count(),
            'sent' => $baseStats->sent()->count(),
            'failed' => $baseStats->failed()->count(),
        ];

        return view('livewire.notification.notification-manager', [
            'notifications' => $notifications,
            'stats' => $stats,
            'headers' => [
                ['key' => 'id', 'label' => 'No.', 'sortable' => false],
                ['key' => 'message_content', 'label' => 'Judul Notifikasi', 'sortable' => false],
                ['key' => 'channel', 'label' => 'Kategori', 'sortable' => true],
                ['key' => 'recipient', 'label' => 'Penerima', 'sortable' => true],
                ['key' => 'status', 'label' => 'Status', 'sortable' => true],
                ['key' => 'created_at', 'label' => 'Waktu', 'sortable' => true],
                ['key' => 'actions', 'label' => 'Aksi', 'class' => 'w-24 text-right pl-4', 'sortable' => false],
            ],
        ])->layout('layouts.app');
    }
}
