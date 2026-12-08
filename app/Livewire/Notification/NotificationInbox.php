<?php

namespace App\Livewire\Notification;

use App\Models\Notification;
use Livewire\Component;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class NotificationInbox extends Component
{
    use Toast, WithPagination;

    public string $channelFilter = 'all';

    private const SORTABLE_COLUMNS = ['channel', 'status', 'created_at'];

    public array $sortBy = ['column' => 'created_at', 'direction' => 'desc'];

    public string $search = '';

    public bool $showDetailModal = false;

    public ?Notification $detailNotification = null;

    public function mount(): void
    {
        $this->normalizeChannelFilter();
    }

    public function updatedChannelFilter(): void
    {
        $this->resetPage();

        $this->normalizeChannelFilter();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function availableChannelOptions(): array
    {
        $options = [
            ['id' => 'all', 'name' => 'Semua Channel'],
            ['id' => 'in_app', 'name' => 'In-App'],
        ];

        if (! $this->isSchoolUser()) {
            $options[] = ['id' => 'whatsapp', 'name' => 'WhatsApp'];
            $options[] = ['id' => 'email', 'name' => 'Email'];
        }

        return $options;
    }

    public function isSchoolUser(): bool
    {
        return auth()->user()?->isSchool() ?? false;
    }

    private function normalizeChannelFilter(): void
    {
        if ($this->isSchoolUser() && ! in_array($this->channelFilter, ['all', 'in_app'], true)) {
            $this->channelFilter = 'all';
        }
    }

    protected function getListeners(): array
    {
        $user = auth()->user();
        $channels = [];

        if ($user?->isSchool() && $user->school_id) {
            $channels["echo-private:procurement-list.school.{$user->school_id},ProcurementUpdated"] = 'refresh';
        }

        if ($user?->isAdmin() || $user?->isSuperAdmin()) {
            $channels['echo-private:procurement-list.admin,ProcurementUpdated'] = 'refresh';
        }

        return array_merge(parent::getListeners(), $channels);
    }

    public function refresh(): void
    {
        // Sengaja kosong: pemanggilan method Livewire otomatis memicu re-render query terbaru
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

    public function toggleRead(int $notificationId): void
    {
        $notification = Notification::findOrFail($notificationId);

        $this->authorizeNotification($notification);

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

        $this->authorizeNotification($this->detailNotification);

        if (! $this->detailNotification->isRead()) {
            $this->detailNotification->markAsRead();
        }

        $this->showDetailModal = true;
    }

    public function render()
    {
        $user = auth()->user();
        $schoolId = $user?->school_id;

        $sortColumn = in_array($this->sortBy['column'] ?? null, self::SORTABLE_COLUMNS, true)
            ? $this->sortBy['column']
            : 'created_at';
        $sortDirection = ($this->sortBy['direction'] ?? null) === 'asc' ? 'asc' : 'desc';

        $query = Notification::with('procurementRequest');

        if ($user?->isSchool() && $schoolId) {
            $query->forSchool($schoolId);
        } elseif ($user?->isAdmin() || $user?->isSuperAdmin()) {
            $query->forInternal();
        }

        $query->whereIn('event_type', Notification::SCHOOL_EVENTS)
            ->orderBy($sortColumn, $sortDirection);

        if ($this->channelFilter !== 'all' && (! $this->isSchoolUser() || $this->channelFilter === Notification::CHANNEL_IN_APP)) {
            $query->where('channel', $this->channelFilter);
        }

        if ($this->search) {
            $query->where('message_content', 'like', "%{$this->search}%");
        }

        $notifications = $query->paginate(15);

        $firstItem = $notifications->firstItem();
        if ($firstItem !== null) {
            $notifications->getCollection()->each(function ($notif, int $index) use ($firstItem) {
                $notif->setAttribute('row_no', $firstItem + $index);
            });
        }

        $unreadQuery = Notification::unread()->whereIn('event_type', Notification::SCHOOL_EVENTS);
        if ($user?->isSchool() && $schoolId) {
            $unreadQuery->forSchool($schoolId);
        } elseif ($user?->isAdmin() || $user?->isSuperAdmin()) {
            $unreadQuery->forInternal();
        }

        $unreadCount = $unreadQuery->count();

        return view('livewire.notification.notification-inbox', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'headers' => [
                ['key' => 'id', 'label' => 'No.', 'sortable' => false],
                ['key' => 'message_content', 'label' => 'Pesan', 'sortable' => false],
                ['key' => 'channel', 'label' => 'Channel', 'sortable' => true],
                ['key' => 'status', 'label' => 'Status', 'sortable' => true],
                ['key' => 'created_at', 'label' => 'Waktu', 'sortable' => true],
            ],
        ])->layout('layouts.app');
    }

    private function authorizeNotification(Notification $notification): void
    {
        $user = auth()->user();

        // Sekolah hanya boleh mengakses notifikasi milik sekolahnya.
        if ($user?->isSchool()) {
            abort_unless(
                $notification->procurementRequest &&
                $notification->procurementRequest->school_id === $user->school_id,
                403
            );
        }

        // Admin & Superadmin: shared read status, dapat mengakses semua notifikasi internal.
    }
}
