<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="flex flex-col min-h-0 flex-1">
    @php
        $user = auth()->user();
    @endphp
        <x-mary-menu class="sidebar-menu pt-3" activate-by-route active-bg-color="bg-base-200">
        <!-- Dashboard (standalone) -->
        <x-mary-menu-item title="Dashboard" icon="o-squares-2x2" route="dashboard" :active="request()->routeIs('dashboard*')"
            class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
            @click="document.getElementById('main-drawer').checked = false" />

        <!-- Pengajuan Pengadaan (standalone) -->
        <x-mary-menu-item title="Pengadaan" icon="o-shopping-cart" route="procurement.index" :active="request()->routeIs('procurement.*')"
            class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
            @click="document.getElementById('main-drawer').checked = false" />

        @if (auth()->user()?->isSuperAdmin())
            <!-- MANAJEMEN -->
            <x-mary-menu-title title="MANAJEMEN" />
            <x-mary-menu-item title="Sekolah" icon="o-academic-cap" route="schools.index" :active="request()->routeIs('schools.*')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
            <x-mary-menu-item title="Anak Perusahaan" icon="o-building-office-2" route="superadmin.subsidiaries.index"
                :active="request()->routeIs('superadmin.subsidiaries.*')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
            <x-mary-menu-item title="Admin" icon="o-users" route="admins.index" :active="request()->routeIs('admins.*')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
        @endif

        @if (auth()->user()?->isSuperAdmin())
            <!-- MASTER DATA -->
            <x-mary-menu-title title="MASTER DATA" />
            <x-mary-menu-item title="Kategori Paket" icon="o-tag" route="master.package-categories" :active="request()->routeIs('master.package-categories')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
            <x-mary-menu-item title="Sumber Dana" icon="o-banknotes" route="master.funding-sources" :active="request()->routeIs('master.funding-sources')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
            <x-mary-menu-item title="Tahun Anggaran" icon="o-calendar-days" route="master.budget-years"
                :active="request()->routeIs('master.budget-years')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
            <x-mary-menu-item title="Satuan Barang" icon="o-scale" route="master.item-units" :active="request()->routeIs('master.item-units')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
            <x-mary-menu-item title="Aturan Pajak" icon="o-receipt-percent" route="master.tax-rules" :active="request()->routeIs('master.tax-rules')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
        @endif

        <!-- INFORMASI & KOMUNIKASI -->
        @if ($user->isSchool())
            <x-mary-menu-item title="Notifikasi" icon="o-bell" link="{{ route('notifications.inbox') }}"
                :active="request()->routeIs('notifications.*')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
            <x-mary-menu-item title="Profil" icon="o-user-circle" link="{{ route('profile') }}"
                :active="request()->routeIs('profile')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
        @endif
        @if ($user->isSuperAdmin() || $user->isAdmin())
            <x-mary-menu-title title="INFORMASI & KOMUNIKASI" />
            <x-mary-menu-item title="Laporan" icon="o-document-chart-bar" link="{{ route('reports.index') }}"
                :active="request()->routeIs('reports.*')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
            <x-mary-menu-item title="Notifikasi" icon="o-bell" link="{{ route('notifications.inbox') }}"
                :active="request()->routeIs('notifications.inbox')" exact
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
            <x-mary-menu-item title="Log WhatsApp" icon="o-chat-bubble-left-right"
                link="{{ route('notifications.whatsapp') }}" :active="request()->routeIs('notifications.whatsapp')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
        @endif

        @if (auth()->user()?->isSuperAdmin())
            <x-mary-menu-item title="Session WhatsApp" icon="o-chat-bubble-left-right" route="whatsapp.session"
                :active="request()->routeIs('whatsapp.*')"
                class="text-gray-900 hover:text-[#0046FF]! hover:bg-base-200! [&.mary-active-menu]:text-[#0046FF]"
                @click="document.getElementById('main-drawer').checked = false" />
        @endif
    </x-mary-menu>
</div>
