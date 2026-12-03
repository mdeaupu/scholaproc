<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component {
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="flex flex-col h-full">
    <div class="m-3 p-3 bg-base-200 rounded-xl flex items-center gap-3">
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
                $user?->isAdmin() => 'Admin Pusat',
                default => 'Sekolah',
            };
        @endphp
        @php
            $avatarUrl = $user?->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar_path) : null;
            $hasAvatar = $avatarUrl && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar_path);
        @endphp
        @if ($hasAvatar)
            <img src="{{ $avatarUrl }}" alt="{{ $identity }}" class="w-10 h-10 rounded-full object-cover shrink-0" />
        @else
            <div class="w-10 h-10 rounded-full bg-[#0046FF]/10 text-[#0046FF] font-semibold text-sm flex items-center justify-center shrink-0">
                {{ $initials ?: '?' }}
            </div>
        @endif
        <div class="min-w-0 flex-1">
            <p class="font-bold text-sm text-gray-900 truncate">{{ $identity ?: 'Pengguna' }}</p>
            <p class="text-xs text-gray-500 truncate">{{ $roleLabel }}</p>
        </div>
    </div>

    <x-mary-menu activate-by-route>
        <x-mary-menu-item title="Dashboard" icon="o-squares-2x2" route="dashboard" :active="request()->routeIs('dashboard*')" />
        @if (!auth()->user()?->isSuperAdmin())
            <x-mary-menu-item title="Pengajuan Pengadaan" icon="o-shopping-cart" route="procurement.index"
                :active="request()->routeIs('procurement.*')" />
        @endif
        @if (auth()->user()?->isSuperAdmin())
            <x-mary-menu-item title="Manajemen Sekolah" icon="o-academic-cap" route="schools.index" :active="request()->routeIs('schools.*')" />
        @endif
        @if (auth()->user()?->isSuperAdmin())
            <x-mary-menu-item title="Manajemen Anak Perusahaan" icon="o-building-office-2"
                route="superadmin.subsidiaries.index" :active="request()->routeIs('superadmin.subsidiaries.*')" />
        @endif
        @if (auth()->user()?->isSuperAdmin())
            <x-mary-menu-item title="Manajemen Admin" icon="o-users" route="admins.index" :active="request()->routeIs('admins.*')" />
        @endif
        @if (auth()->user()?->isSuperAdmin())
            <x-mary-menu-sub title="Master Data" icon="o-circle-stack" :open="request()->routeIs('master.*')">
                <x-mary-menu-item title="Kategori Paket" icon="o-tag" route="master.package-categories"
                    :active="request()->routeIs('master.package-categories')" />
                <x-mary-menu-item title="Sumber Dana" icon="o-banknotes" route="master.funding-sources"
                    :active="request()->routeIs('master.funding-sources')" />
                <x-mary-menu-item title="Tahun Anggaran" icon="o-calendar-days" route="master.budget-years"
                    :active="request()->routeIs('master.budget-years')" />
                <x-mary-menu-item title="Satuan Barang" icon="o-scale" route="master.item-units" :active="request()->routeIs('master.item-units')" />
                <x-mary-menu-item title="Aturan Pajak" icon="o-receipt-percent" route="master.tax-rules"
                    :active="request()->routeIs('master.tax-rules')" />
            </x-mary-menu-sub>
            <x-mary-menu-item title="Pengajuan Pengadaan" icon="o-shopping-cart" route="procurement.index"
                :active="request()->routeIs('procurement.*')" />
        @endif
        @if ($user->isSuperAdmin() || $user->isAdmin())
            <x-mary-menu-item title="Laporan" icon="o-document-chart-bar" link="{{ route('reports.index') }}"
                :active="request()->routeIs('reports.*')" />
        @endif
        <x-mary-menu-item title="Notifikasi" icon="o-bell"
            link="{{ auth()->user()?->isSchool() ? route('notifications.inbox') : route('notifications.index') }}"
            :active="request()->routeIs('notifications.*')" />
        @if (auth()->user()?->isSuperAdmin())
            <x-mary-menu-item title="WhatsApp" icon="o-chat-bubble-left-right" route="whatsapp.session"
                :active="request()->routeIs('whatsapp.*')" />
        @endif
        <x-mary-menu-item title="Profil" icon="o-user-circle" route="profile" />
    </x-mary-menu>

    <div class="mt-auto p-3">
        <button wire:click="logout"
            class="w-full flex items-center gap-3 py-2 px-4 rounded-lg text-gray-500 hover:bg-base-200 hover:text-[#0046FF] transition-colors">
            <x-mary-icon name="o-arrow-left-on-rectangle" class="w-5 h-5" />
            <span class="font-semibold text-sm">Logout</span>
        </button>
    </div>
</div>
