<div class="space-y-6">
    {{-- Header Halaman --}}
    <x-mary-header :title="'Selamat datang, ' . auth()->user()->name" subtitle="Anda memiliki akses penuh ke sistem.">
        <x-slot:actions>
            <span class="inline-flex items-center gap-2 text-sm text-gray-500">
                <x-mary-icon name="o-calendar-days" class="w-4 h-4 text-[#0046FF]" />
                {{ \Illuminate\Support\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}
            </span>
        </x-slot:actions>
    </x-mary-header>

    {{-- Filter --}}
    @php
        $budgetYearOptions = collect($budgetYears)
            ->map(fn($year) => ['id' => $year->id, 'name' => $year->name . ($year->is_active ? ' (aktif)' : '')])
            ->values()
            ->all();
        $schoolOptions = collect($schools)
            ->map(fn($school) => ['id' => $school->id, 'name' => $school->name])
            ->values()
            ->all();
    @endphp
    <x-mary-card shadow>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-mary-select wire:model.live="budgetYearId" :options="$budgetYearOptions" label="Tahun Anggaran"
                placeholder="Semua Tahun Anggaran" />
            <x-mary-select wire:model.live="schoolId" :options="$schoolOptions" label="Sekolah" placeholder="Semua Sekolah" />
            <x-mary-input type="date" wire:model.live="dateFrom" label="Dari Tanggal" />
            <x-mary-input type="date" wire:model.live="dateTo" label="Sampai Tanggal" />
        </div>
    </x-mary-card>

    {{-- Kartu statistik --}}
    @php
        $kpis = [
            ['Sekolah Aktif', $totalSchools, null, 'o-building-library', 'bg-[#0046FF]/10 text-[#0046FF]'],
            [
                'Pengguna Aktif',
                $totalActiveUsers,
                $totalAdminUsers . ' admin | ' . $totalSchoolUsers . ' sekolah',
                'o-users',
                'bg-violet-100 text-violet-600',
            ],
            ['Total Pengajuan', $totalRequests, null, 'o-clipboard-document-list', 'bg-teal-100 text-teal-600'],
            ['Menunggu Verifikasi', $totalSubmittedRequests, null, 'o-shield-check', 'bg-amber-100 text-amber-600'],
            ['Pengadaan Selesai', $totalCompletedRequests, null, 'o-check-circle', 'bg-green-100 text-green-600'],
        ];
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 2xl:grid-cols-5 gap-4">
        @foreach ($kpis as [$kpiLabel, $kpiValue, $kpiSub, $kpiIcon, $kpiTone])
            <div
                class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4 {{ $loop->index < 3 ? 'lg:col-span-2' : 'lg:col-span-3' }} {{ $loop->last ? 'sm:col-span-2' : '' }} 2xl:col-span-1">
                <span class="shrink-0 w-12 h-12 rounded-full flex items-center justify-center {{ $kpiTone }}">
                    <x-mary-icon :name="$kpiIcon" class="w-6 h-6" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm text-gray-500">{{ $kpiLabel }}</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                        {{ $kpiValue }}</p>
                    @if ($kpiSub)
                        <p class="text-xs text-gray-400 mt-1">{{ $kpiSub }}</p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Status pengadaan --}}
    <x-mary-card title="Status Pengadaan" separator shadow>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">
            @foreach (\App\Models\ProcurementRequest::STATUS_LABELS as $status => $label)
                <div
                    class="rounded-xl border border-gray-100 px-4 py-3 flex items-center justify-between gap-2 {{ \App\Models\ProcurementRequest::STATUS_PILL_CLASSES[$status] }}">
                    <span class="text-xs font-semibold">{{ $label }}</span>
                    <span class="text-xl font-bold">{{ $statusBreakdown[$status] ?? 0 }}</span>
                </div>
            @endforeach
        </div>
    </x-mary-card>

    {{-- Nilai transaksi --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center">
                <x-mary-icon name="o-calculator" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Total Nilai Estimasi (Kebutuhan Sekolah)</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5 break-words">Rp
                    {{ number_format($grandTotalEstimated, 0, ',', '.') }}</p>
            </div>
        </div>
        <div class="bg-[#0046FF]/5 rounded-xl border border-[#0046FF]/20 shadow-sm p-5 flex items-center gap-4">
            <span
                class="shrink-0 w-12 h-12 rounded-full bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                <x-mary-icon name="o-banknotes" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-[#0046FF]">Total Nilai Resmi (Disepakati CV)</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-[#0046FF] leading-tight mt-0.5 break-words">Rp
                    {{ number_format($grandTotalOfficial, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- Dokumen & aktivitas --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4 self-start">
            <span
                class="shrink-0 w-12 h-12 rounded-full bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                <x-mary-icon name="o-document-text" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Dokumen Diterbitkan</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">{{ $totalDocuments }}
                </p>
                <p class="text-xs text-gray-400 mt-1">Dokumen resmi yang telah dihasilkan sistem.</p>
            </div>
        </div>

        <x-mary-card title="Aktivitas Pengguna Terakhir" separator shadow>
            <ul class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                @forelse ($recentActivity as $activity)
                    <li class="py-3 flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900">
                                {{ $activity->causer?->name ?? 'Sistem' }}
                            </p>
                            <p class="text-sm text-gray-500">{{ $activity->description }}</p>
                        </div>
                        <span class="text-xs text-gray-400 whitespace-nowrap">
                            {{ $activity->created_at?->diffForHumans() }}
                        </span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-gray-400">
                        Belum ada aktivitas tercatat.
                    </li>
                @endforelse
            </ul>
        </x-mary-card>
    </div>
</div>
