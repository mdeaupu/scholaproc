<?php

use App\Livewire\Actions\Logout;
use App\Models\Notification;
use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component
{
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

        if (! $user) {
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

        if (! $user) {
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

        if (! $user) {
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

        if (! $user) {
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

        if (! $this->notificationsLoaded) {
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

        if (! $user) {
            return;
        }

        $notification = Notification::with('procurementRequest')->findOrFail($notificationId);

        if ($user->isSchool()) {
            abort_unless($notification->procurementRequest && $notification->procurementRequest->school_id === $user->school_id, 403);
        }

        if (! $notification->isRead()) {
            $notification->markAsRead();
        }

        $this->notifications = $this->notifications->filter(fn ($n) => $n->id !== $notificationId)->values();

        if ($notification->procurement_request_id) {
            return $this->redirectRoute('procurement.show', ['procurementRequest' => $notification->procurement_request_id], navigate: true);
        }

        return $this->redirectRoute('notifications.inbox', navigate: true);
    }

    public function markAllNotificationsAsRead(): void
    {
        $user = auth()->user();

        if (! $user) {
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
    $identity = $user?->isSchool() && $user->school?->name ? $user->school->name : $user->name ?? '';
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
    @if ($user?->isSchool())
        <div>
            <header wire:key="school-header" x-data="{ mobileMenuOpen: false }" @click.outside="mobileMenuOpen = false"
                class="bg-white border-b border-gray-200">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center justify-between h-16 gap-4">
                        <!-- Kiri: Logo + Menu Navigasi Desktop -->
                        <div class="flex items-center gap-8 min-w-0">
                            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-3 shrink-0">
                                <img src="https://www.keuangan-msa.com/assets/global/images/msa-bulat.png"
                                    alt="Scholaproc" class="w-9 h-9 rounded-full object-cover shrink-0" />
                                <span class="leading-tight text-left">
                                    <span
                                        class="block font-extrabold text-sm sm:text-base text-gray-900">Scholaproc</span>
                                </span>
                            </a>
                            <nav class="hidden md:flex items-center gap-1.5">
                                <a href="{{ route('dashboard') }}" wire:navigate
                                    class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors flex items-center gap-2
                                       {{ request()->routeIs('dashboard*') ? 'bg-blue-50 text-[#0046FF] font-semibold border-b-2 border-[#0046FF]' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' }}">
                                    <x-mary-icon name="o-squares-2x2" class="w-4 h-4" /> Dashboard
                                </a>
                                <a href="{{ route('procurement.index') }}" wire:navigate
                                    class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors flex items-center gap-2
                                       {{ request()->routeIs('procurement.*') ? 'bg-blue-50 text-[#0046FF] font-semibold border-b-2 border-[#0046FF]' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' }}">
                                    <x-mary-icon name="o-shopping-cart" class="w-4 h-4" /> Pengadaan
                                </a>
                                <a href="{{ route('notifications.inbox') }}" wire:navigate
                                    class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors flex items-center gap-2
                                       {{ request()->routeIs('notifications.*') ? 'bg-blue-50 text-[#0046FF] font-semibold border-b-2 border-[#0046FF]' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' }}">
                                    <x-mary-icon name="o-bell" class="w-4 h-4" /> Notifikasi
                                </a>
                            </nav>
                        </div>

                        <!-- Kanan: Lonceng Notifikasi + Dropdown Profil + Toggle Mobile -->
                        <div class="flex items-center gap-3 shrink-0">
                            <!-- Notifikasi Bell -->
                            <div class="relative" x-data="{ bellOpen: false }" @click.outside="bellOpen = false"
                                @keydown.escape.window="bellOpen = false" wire:key="school-bell-dropdown">
                                <button
                                    @click="if (!bellOpen && !$wire.notificationsLoaded) { $wire.loadNotifications() }; bellOpen = !bellOpen"
                                    class="relative p-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition shrink-0"
                                    title="Notifikasi" :aria-expanded="bellOpen">
                                    <x-mary-icon name="o-bell-alert" class="w-6 h-6" />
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
                                    class="w-80 sm:w-96 right-0 mt-2 absolute rounded-xl bg-white shadow-lg ring-1 ring-black/5 border border-gray-100 z-50">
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
                                                    <span
                                                        class="mt-1 shrink-0 w-2 h-2 rounded-full bg-[#0046FF]"></span>
                                                @else
                                                    <span
                                                        class="mt-1 shrink-0 w-2 h-2 rounded-full bg-transparent"></span>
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
                                                <x-mary-icon name="o-bell"
                                                    class="w-8 h-8 text-gray-300 mx-auto mb-2" />
                                                <p class="text-sm text-gray-500">Tidak ada notifikasi terbaru</p>
                                            </div>
                                        @endforelse
                                    </div>

                                    <div class="border-t border-gray-100 px-4 py-3">
                                        <a href="{{ route('notifications.inbox') }}" wire:navigate
                                            @click="bellOpen = false"
                                            class="block text-center text-sm font-medium text-[#0046FF] hover:underline">
                                            Lihat Semua Notifikasi
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Dropdown Profil -->
                            <div class="relative" x-data="{ profileOpen: false }" @click.outside="profileOpen = false"
                                @keydown.escape.window="profileOpen = false" wire:key="school-profile-dropdown">
                                <button @click="profileOpen = !profileOpen"
                                    class="bg-base-200 rounded-lg px-2 py-1 sm:px-3 sm:py-1.5 flex items-center gap-2 hover:bg-[#0046FF]/10 hover:text-[#0046FF] transition-colors cursor-pointer list-none"
                                    :aria-expanded="profileOpen">
                                    @if ($hasAvatar)
                                        <img src="{{ $avatarUrl }}" alt="{{ $identity }}"
                                            class="w-7 h-7 rounded-full object-cover shrink-0 sm:w-8 sm:h-8" />
                                    @else
                                        <div
                                            class="w-7 h-7 rounded-full bg-[#0046FF]/10 text-[#0046FF] font-semibold text-[10px] flex items-center justify-center shrink-0 sm:w-8 sm:h-8 sm:text-xs">
                                            {{ $initials ?: '?' }}
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex flex-col items-start text-left">
                                        <p
                                            class="p-0.5 font-semibold text-[10px] sm:text-xs text-gray-900 truncate leading-none">
                                            {{ $identity ?: 'Pengguna' }}</p>
                                        <p
                                            class="p-0.5 text-[9px] sm:text-[10px] text-gray-500 truncate sm:block hidden leading-none">
                                            {{ $roleLabel }}</p>
                                    </div>
                                    <x-mary-icon name="o-chevron-down"
                                        class="w-3 h-3 text-gray-500 shrink-0 ml-1 sm:ml-2" />
                                </button>

                                <div x-show="profileOpen" x-cloak
                                    class="w-48 absolute right-0 mt-2 rounded-lg bg-base-100 border border-base-content/10 shadow-lg z-50">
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

                            <!-- Toggle Menu Mobile -->
                            <button @click="mobileMenuOpen = !mobileMenuOpen"
                                class="md:hidden btn btn-square btn-ghost text-gray-600 hover:text-[#0046FF] hover:bg-[#0046FF]/10">
                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Menu Mobile Responsif -->
                    <div x-show="mobileMenuOpen" x-cloak wire:key="school-mobile-drawer"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-2"
                        class="md:hidden border-t border-gray-100 py-3 space-y-1">
                        <a href="{{ route('dashboard') }}" wire:navigate @click="mobileMenuOpen = false"
                            class="block px-4 py-2 rounded-lg text-sm font-medium transition-colors
                               {{ request()->routeIs('dashboard*') ? 'bg-blue-50 text-[#0046FF] font-semibold' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900' }}">
                            <x-mary-icon name="o-squares-2x2" class="w-4 h-4 mr-3" /> Dashboard
                        </a>
                        <a href="{{ route('procurement.index') }}" wire:navigate @click="mobileMenuOpen = false"
                            class="block px-4 py-2 rounded-lg text-sm font-medium transition-colors
                               {{ request()->routeIs('procurement.*') ? 'bg-blue-50 text-[#0046FF] font-semibold' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900' }}">
                            <x-mary-icon name="o-shopping-cart" class="w-4 h-4 mr-3" /> Pengadaan
                        </a>
                        <a href="{{ route('notifications.inbox') }}" wire:navigate @click="mobileMenuOpen = false"
                            class="block px-4 py-2 rounded-lg text-sm font-medium transition-colors
                               {{ request()->routeIs('notifications.*') ? 'bg-blue-50 text-[#0046FF] font-semibold' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900' }}">
                            <x-mary-icon name="o-bell" class="w-4 h-4 mr-3" /> Notifikasi
                        </a>
                    </div>
                </div>
            </header>

            <x-mary-modal wire:model="logoutModal" title="Konfirmasi Keluar" class="backdrop-blur"
                title-class="text-[#FF8040]">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-[#FF8040]/10 text-[#FF8040] rounded-full shrink-0">
                        <x-mary-icon name="o-power" class="w-7 h-7" />
                    </div>
                </div>
            </x-mary-modal>
        </div>
    @else
        <x-mary-nav sticky :full-width="true" class="h-16.25 min-h-16.25">
            <x-slot:brand>
                @unless ($user?->isSchool())
                    <label for="sidebar" class="btn btn-square btn-ghost swap swap-rotate lg:hidden">
                        <input type="checkbox" />
                        <svg class="swap-off fill-current" xmlns="http://www.w3.org/2000/svg" width="20"
                            height="20" viewBox="0 0 24 24">
                            <path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" fill="none"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <svg class="swap-on fill-current" xmlns="http://www.w3.org/2000/svg" width="20"
                            height="20" viewBox="0 0 24 24">
                            <path d="M6 18L18 6M6 6l12 12" stroke="currentColor" stroke-width="2" fill="none"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </label>
                @endunless

                <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-3">
                    <img src="https://www.keuangan-msa.com/assets/global/images/msa-bulat.png" alt="Scholaproc"
                        class="w-9 h-9 rounded-full object-cover shrink-0" />
                    <span class="leading-tight text-left">
                        <span class="block font-extrabold text-sm sm:text-base text-gray-900">Scholaproc</span>
                    </span>
                </a>
            </x-slot:brand>

            <x-slot:actions>
                @if ($user?->isSuperAdmin() || $user?->isAdmin())
                    <div class="relative" x-data="{ bellOpen: false }" @click.outside="bellOpen = false"
                        @keydown.escape.window="bellOpen = false" wire:key="internal-bell-dropdown">
                        <button
                            @click="if (!bellOpen && !$wire.notificationsLoaded) { $wire.loadNotifications() }; bellOpen = !bellOpen"
                            class="relative p-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition shrink-0"
                            title="Notifikasi" :aria-expanded="bellOpen">
                            <x-mary-icon name="o-bell-alert" class="w-6 h-6" />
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
                            class="w-80 sm:w-96 right-0 mt-2 absolute rounded-xl bg-white shadow-lg ring-1 ring-black/5 border border-gray-100 z-50">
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
                @endif

                <!-- User Profile Dropdown -->
                <x-mary-dropdown right>
                    <x-slot:trigger>
                        <div
                            class="bg-base-200 rounded-lg px-2 py-1 sm:px-3 sm:py-1.5 flex items-center gap-2 hover:bg-[#0046FF]/10 hover:text-[#0046FF] transition-colors cursor-pointer list-none">
                            @if ($hasAvatar)
                                <img src="{{ $avatarUrl }}" alt="{{ $identity }}"
                                    class="w-7 h-7 rounded-full object-cover shrink-0 sm:w-8 sm:h-8" />
                            @else
                                <div
                                    class="w-7 h-7 rounded-full bg-[#0046FF]/10 text-[#0046FF] font-semibold text-[10px] flex items-center justify-center shrink-0 sm:w-8 sm:h-8 sm:text-xs">
                                    {{ $initials ?: '?' }}
                                </div>
                            @endif
                            <div class="min-w-0 flex flex-col items-start text-left">
                                <p
                                    class=" p-0.5 font-semibold text-[10px] sm:text-xs text-gray-900 truncate leading-none">
                                    {{ $identity ?: 'Pengguna' }}</p>
                                <p
                                    class="p-0.5 text-[9px] sm:text-[10px] text-gray-500 truncate sm:block hidden leading-none">
                                    {{ $roleLabel }}</p>
                            </div>
                            <x-mary-icon name="o-chevron-down" class="w-3 h-3 text-gray-500 shrink-0 ml-1 sm:ml-2" />
                        </div>
                    </x-slot:trigger>

                    <div class="w-48">
                        <a href="{{ route('profile') }}" wire:navigate
                            class="flex items-center gap-2 px-3 py-2 text-sm text-gray-900 hover:bg-base-200! hover:text-[#0046FF] rounded-md transition-colors">
                            <x-mary-icon name="o-user-circle" class="w-4 h-4" />
                            <span>Profil</span>
                        </a>
                        <div class="border-t border-base-content/10 my-1"></div>
                        <button wire:click="logout"
                            class="w-full flex items-center gap-2 px-3 py-2 cursor-pointer text-sm text-red-600 hover:bg-red-50 rounded-md transition-colors text-left">
                            <x-mary-icon name="o-power" class="w-4 h-4" />
                            <span>Logout</span>
                        </button>
                    </div>
                </x-mary-dropdown>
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
    @endif
</div>
