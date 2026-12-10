<?php

use App\Livewire\Actions\Logout;
use App\Models\Notification;
use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component {
    public $notifications = [];

    public bool $logoutModal = false;

    public bool $notificationsLoaded = false;

    public ?int $activeProcurementRequestId = null;

    protected ?int $cachedUnreadCount = null;

    public function getUnreadCountProperty(): int
    {
        if ($this->cachedUnreadCount !== null) {
            return $this->cachedUnreadCount;
        }

        $user = auth()->user();

        if (!$user) {
            $this->cachedUnreadCount = 0;

            return 0;
        }

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            $count = Notification::inApp()->forInternal()->unread()->count();
        } else {
            $count = Notification::inApp()->forSchool($user->school_id)->unread()->count();
        }

        $this->cachedUnreadCount = $count;

        return $count;
    }

    protected function getListeners(): array
    {
        $user = auth()->user();
        $channels = [
            'notifications-updated' => 'refreshNotifications',
            'profile-updated' => '$refresh',
        ];

        if ($user?->isSchool() && $user->school_id) {
            $channels["echo-private:procurement-list.school.{$user->school_id},ProcurementUpdated"] = 'refreshNotifications';
        }

        if ($user?->isAdmin() || $user?->isSuperAdmin()) {
            $channels['echo-private:procurement-list.admin,ProcurementUpdated'] = 'refreshNotifications';
        }

        return array_merge(parent::getListeners(), $channels);
    }

    #[On('profile-updated')]
    public function updateSidebar() {}

    public function mount(): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (!$user) {
            return;
        }

        if (request()->routeIs('procurement.show')) {
            $this->activeProcurementRequestId = request()->route('procurementRequest')->getKey();
        }

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            $this->notifications = Notification::inApp()->forInternal()->whereNull('read_at')->latest()->take(15)->get();
        } elseif ($user->isSchool() && $user->school_id) {
            $this->notifications = Notification::inApp()->forSchool($user->school_id)->whereNull('read_at')->latest()->take(15)->get();
        }

        $this->notificationsLoaded = true;
    }

    public function loadNotifications(): void
    {
        if ($this->notificationsLoaded) {
            return;
        }

        $user = auth()->user();

        if (!$user) {
            $this->notifications = collect();
            $this->notificationsLoaded = true;

            return;
        }

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            $this->notifications = Notification::inApp()->forInternal()->whereNull('read_at')->latest()->take(15)->get();
        } elseif ($user->isSchool() && $user->school_id) {
            $this->notifications = Notification::inApp()->forSchool($user->school_id)->whereNull('read_at')->latest()->take(15)->get();
        } else {
            $this->notifications = collect();
        }

        $this->notificationsLoaded = true;
    }

    public function refreshNotifications(): void
    {
        $user = auth()->user();

        if (!$user) {
            return;
        }

        if ($this->activeProcurementRequestId !== null) {
            $query = Notification::inApp()->where('procurement_request_id', $this->activeProcurementRequestId)->unread();

            if ($user->isSuperAdmin() || $user->isAdmin()) {
                $query->forInternal();
            } elseif ($user->isSchool() && $user->school_id) {
                $query->forSchool($user->school_id);
            }

            $query->update(['read_at' => now()]);
        }

        $this->cachedUnreadCount = null;

        if (!$this->notificationsLoaded) {
            return;
        }

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            $this->notifications = Notification::inApp()->forInternal()->whereNull('read_at')->latest()->take(15)->get();
        } elseif ($user->isSchool() && $user->school_id) {
            $this->notifications = Notification::inApp()->forSchool($user->school_id)->whereNull('read_at')->latest()->take(15)->get();
        }
    }

    public function openNotification(int $notificationId)
    {
        $user = auth()->user();

        if (!$user) {
            return;
        }

        $notification = Notification::with('procurementRequest')->findOrFail($notificationId);

        if ($user->isSchool()) {
            abort_unless($notification->procurementRequest && $notification->procurementRequest->school_id === $user->school_id, 403);
        }

        if (!$notification->isRead()) {
            $notification->markAsRead();
        }

        $this->notifications = $this->notifications->filter(fn($n) => $n->id !== $notificationId)->values();

        if ($notification->procurement_request_id) {
            return $this->redirectRoute('procurement.show', ['procurementRequest' => $notification->procurement_request_id], navigate: true);
        }

        return $this->redirectRoute('notifications.inbox', navigate: true);
    }

    public function markAllNotificationsAsRead(): void
    {
        $user = auth()->user();

        if (!$user) {
            return;
        }

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            Notification::inApp()
                ->forInternal()
                ->unread()
                ->update(['read_at' => now()]);
        } elseif ($user->isSchool() && $user->school_id) {
            Notification::inApp()
                ->forSchool($user->school_id)
                ->unread()
                ->update(['read_at' => now()]);
        }

        $this->notifications = collect();
        $this->cachedUnreadCount = null;
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

@php
    $user = auth()->user();
    $identity = $user->name ?? '';
    $initials = collect(explode(' ', trim($identity)))
        ->filter()
        ->take(2)
        ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->join('');
    $roleLabel = match (true) {
        $user?->isSuperAdmin() => 'Superadmin',
        $user?->isAdmin() => 'Admin',
        default => 'Sekolah',
    };
    $avatarUrl = $user?->avatar_path ? asset('storage/' . ltrim($user->avatar_path, '/')) : null;
    $hasAvatar = $avatarUrl && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar_path);
@endphp

<div wire:key="navigation-root" class="sticky top-0 z-30">
    <x-mary-nav sticky :full-width="true"
        class="h-[65px] min-h-[65px] border-b border-gray-200 bg-white [&>div]:h-full [&>div]:py-0 [&>div]:flex [&>div]:items-center {{ $user?->isSchool() ? '[&>div]:max-w-7xl [&>div]:mx-auto [&>div]:px-4 sm:[&>div]:px-6 lg:[&>div]:px-8' : '' }}">
        <x-slot:brand>
            <div class="flex items-center gap-2.5 sm:gap-3">
                <!-- Hamburger Menu (Kiri) - seragam untuk semua role -->
                <label for="main-drawer"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-gray-600 hover:bg-gray-100 hover:text-gray-900 active:bg-gray-200/70 transition cursor-pointer lg:hidden"
                    aria-label="Buka menu navigasi">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </label>

                <!-- Brand Link: Logo + Nama -->
                <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex items-center gap-2.5 shrink-0">
                    <img src="https://www.keuangan-msa.com/assets/global/images/msa-bulat.png" alt="Scholaproc"
                        class="w-9 h-9 object-contain shrink-0" />
                    <span class="text-lg font-extrabold tracking-tight text-gray-900">Scholaproc</span>
                </a>

                <!-- Menu Horizontal Desktop Khusus School -->
                @if ($user?->isSchool())
                    <nav class="hidden lg:flex items-center gap-1.5 ml-5">
                        <a href="{{ route('dashboard') }}" wire:navigate
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-medium transition
                               {{ request()->routeIs('dashboard*') ? 'text-blue-600 bg-blue-50/70 font-semibold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                            <x-mary-icon name="o-squares-2x2" class="w-4 h-4" /> Dashboard
                        </a>
                        <a href="{{ route('procurement.index') }}" wire:navigate
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-medium transition
                               {{ request()->routeIs('procurement.*') ? 'text-blue-600 bg-blue-50/70 font-semibold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                            <x-mary-icon name="o-shopping-cart" class="w-4 h-4" /> Pengadaan
                        </a>
                        <a href="{{ route('notifications.inbox') }}" wire:navigate
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-medium transition
                               {{ request()->routeIs('notifications.*') ? 'text-blue-600 bg-blue-50/70 font-semibold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                            <x-mary-icon name="o-bell" class="w-4 h-4" /> Notifikasi
                        </a>
                    </nav>
                @endif
            </div>
        </x-slot:brand>

        <x-slot:actions>
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Notifikasi Bell - seragam untuk semua role -->
                <div class="relative" x-data="{ bellOpen: false }" @click.outside="bellOpen = false"
                    @keydown.escape.window="bellOpen = false" wire:key="nav-bell-dropdown">
                    <button
                        @click="if (!bellOpen && !$wire.notificationsLoaded) { $wire.loadNotifications() }; bellOpen = !bellOpen"
                        class="relative inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition cursor-pointer"
                        title="Notifikasi" :aria-expanded="bellOpen">
                        <x-mary-icon name="o-bell-alert" class="w-5 h-5" />
                        @if ($this->unreadCount > 0)
                            <span
                                class="absolute top-1 right-1 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white z-10"></span>
                            <span
                                class="absolute top-0 right-0 -mt-px -mr-px bg-red-500 text-white text-[10px] font-bold rounded-full min-w-[1.2rem] h-[1.2rem] leading-none flex items-center justify-center z-20">
                                {{ $this->unreadCount > 99 ? '99+' : $this->unreadCount }}
                            </span>
                        @endif
                    </button>

                    <div x-show="bellOpen" x-cloak x-transition
                        class="fixed left-4 right-4 top-[68px] mx-auto max-w-sm z-50 rounded-xl bg-white shadow-lg border border-gray-200 sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 sm:w-96 sm:max-w-none">
                        <div class="px-4 py-3 flex items-center justify-between border-b border-gray-100">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900">Notifikasi</h3>
                                @if ($this->unreadCount > 0)
                                    <p class="text-xs text-gray-500">{{ $this->unreadCount }} Baru</p>
                                @endif
                            </div>
                            @if ($this->unreadCount > 0)
                                <button wire:click="markAllNotificationsAsRead" @click="bellOpen = false"
                                    class="text-xs font-medium text-[#0046FF] hover:underline px-2 py-1">
                                    Tandai semua dibaca
                                </button>
                            @endif
                        </div>

                        <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                            @forelse ($notifications as $notification)
                                <button wire:click="openNotification({{ $notification->id }})"
                                    @click="bellOpen = false"
                                    class="flex items-start gap-3 px-4 py-3 hover:bg-blue-50/60 transition cursor-pointer border-b border-gray-50 last:border-b-0">
                                    @if ($notification->read_at === null)
                                        <span class="mt-1 shrink-0 w-2 h-2 rounded-full bg-[#0046FF]"></span>
                                    @else
                                        <span class="mt-1 shrink-0 w-2 h-2 rounded-full bg-transparent"></span>
                                    @endif>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-gray-900 leading-tight">
                                            {{ \Illuminate\Support\Str::limit($notification->message_content, 50) }}
                                        </p>
                                        <p class="text-xs text-gray-600 line-clamp-2 mt-0.5">
                                            {{ \Illuminate\Support\Str::limit($notification->message_content, 100) }}
                                        </p>
                                        <p class="text-[11px] text-gray-400 mt-1">
                                            {{ $notification->created_at->diffForHumans() }}</p>
                                    </div>
                                </button>
                            @empty
                                <div class="px-4 py-6 text-center">
                                    <x-mary-icon name="o-bell" class="w-8 h-8 text-gray-300 mx-auto mb-2" />
                                    <p class="text-sm text-gray-500">Tidak ada notifikasi terbaru</p>
                                </div>
                            @endforelse
                        </div>

                        <div class="border-t border-gray-100 px-4 py-3">
                            <a href="{{ route('notifications.inbox') }}" wire:navigate @click="bellOpen = false"
                                class="block text-center text-sm font-medium text-[#0046FF] hover:underline">
                                Lihat Semua Notifikasi
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Dropdown Profil - seragam untuk semua role -->
                                <div x-data="{ profileOpen: false }" @click.outside="profileOpen = false"
                    @keydown.escape.window="profileOpen = false" class="relative inline-flex items-center">
                    <button type="button" @click="profileOpen = ! profileOpen"
                        class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-gray-50/80 hover:bg-gray-100 px-2.5 py-1 transition cursor-pointer">
                        @if ($hasAvatar)
                            <img src="{{ $avatarUrl }}" alt="{{ $identity }}"
                                class="w-7 h-7 rounded-full object-cover shrink-0 sm:w-8 sm:h-8" />
                        @else
                            <div class="w-7 h-7 rounded-full bg-[#0046FF]/10 text-[#0046FF] font-semibold text-[10px] flex items-center justify-center shrink-0 sm:w-8 sm:h-8 sm:text-xs">
                                {{ $initials ?: '?' }}
                            </div>
                        @endif
                        <div class="min-w-0 flex flex-col items-start text-left">
                            <p class="p-0.5 font-semibold text-xs sm:text-sm font-semibold leading-none text-gray-800 max-w-[88px] sm:max-w-[140px]">
                                {{ $identity ?: 'Pengguna' }}
                            </p>
                            <p class="p-0.5 text-[10px] leading-none text-gray-500 mt-0.5 truncate">
                                {{ $roleLabel }}
                            </p>
                        </div>
                        <x-mary-icon name="o-chevron-down" class="w-4 h-4 text-gray-400 shrink-0" />
                    </button>

                    <div x-show="profileOpen" x-cloak x-transition
                        class="fixed right-4 top-[68px] w-48 z-50 rounded-xl border border-gray-200 bg-white py-1.5 shadow-lg sm:absolute sm:right-0 sm:top-full sm:mt-2">
                        <a href="{{ route('profile') }}" wire:navigate @click="profileOpen = false"
                            class="flex items-center gap-2 px-3 py-2 text-sm text-gray-900 hover:bg-base-200! hover:text-[#0046FF] rounded-md transition-colors">
                            <x-mary-icon name="o-user-circle" class="w-4 h-4" />
                            <span>Profil</span>
                        </a>
                        <div class="border-t border-base-content/10 my-1"></div>
                        <button wire:click="logout" @click="profileOpen = false"
                            class="w-full flex items-center gap-2 px-3 py-2 cursor-pointer text-sm text-red-600 hover:bg-red-50 rounded-md transition-colors text-left">
                            <x-mary-icon name="o-power" class="w-4 h-4" />
                            <span>Logout</span>
                        </button>
                    </div>
                </div>
            </div>
        </x-slot:actions>

        <template x-teleport="body">
            <x-mary-modal wire:model="logoutModal" title="Konfirmasi Keluar" class="backdrop-blur"
                title-class="text-[#FF8040]">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-[#FF8040]/10 text-[#FF8040] rounded-full shrink-0">
                        <x-mary-icon name="o-power" class="w-7 h-7" />
                    </div>
                </div>
            </x-mary-modal>
        </template>
    </x-mary-nav>
</div>

