<div class="space-y-6">
    {{-- Header Halaman --}}
    <x-mary-header :title="'Selamat datang, ' . auth()->user()->name" subtitle="Anda memiliki akses ke sistem sebagai Sekolah">
        <x-slot:actions>
            <span class="inline-flex items-center gap-2 text-sm text-gray-500">
                <x-mary-icon name="o-calendar-days" class="w-4 h-4 text-[#0046FF]" />
                {{ \Illuminate\Support\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}
            </span>
        </x-slot:actions>
    </x-mary-header>

    {{-- Filter tanggal --}}
    <x-mary-card shadow>
        <div class="flex flex-wrap items-end gap-3">
            <x-mary-input type="date" wire:model.live="dateFrom" label="Dari Tanggal Pengajuan" class="sm:w-52" />
            <x-mary-input type="date" wire:model.live="dateTo" label="Sampai Tanggal Pengajuan" class="sm:w-52" />
        </div>
    </x-mary-card>

    {{-- 5 kartu statistik --}}
    @php
        $kpis = [
            ['Pengajuan Aktif', $activeCount, 'o-clipboard-document-list', 'bg-[#0046FF]/10 text-[#0046FF]'],
            ['Menunggu Negosiasi', $negotiationWaitingCount, 'o-arrows-right-left', 'bg-amber-100 text-amber-600'],
            ['Menunggu Keputusan', $pendingNegotiationCount, 'o-hand-raised', 'bg-violet-100 text-violet-600'],
            ['Dalam Proses', $inProcessCount, 'o-cog-6-tooth', 'bg-teal-100 text-teal-600'],
            ['Selesai', $completedCount, 'o-check-circle', 'bg-green-100 text-green-600'],
        ];
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 2xl:grid-cols-5 gap-4">
        @foreach ($kpis as [$kpiLabel, $kpiValue, $kpiIcon, $kpiTone])
            <div
                class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4 {{ $loop->index < 3 ? 'lg:col-span-2' : 'lg:col-span-3' }} {{ $loop->last ? 'sm:col-span-2' : '' }} 2xl:col-span-1">
                <span class="shrink-0 w-12 h-12 rounded-full flex items-center justify-center {{ $kpiTone }}">
                    <x-mary-icon :name="$kpiIcon" class="w-6 h-6" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm text-gray-500">{{ $kpiLabel }}</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                        {{ $kpiValue }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Tren pengadaan & kategori paket --}}
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
        <x-mary-card title="Tren Pengadaan" subtitle="6 Bulan Terakhir" separator shadow class="lg:col-span-3">
            <x-slot:menu>
                <div class="flex items-center gap-4 text-xs text-gray-500">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#2563EB] inline-block"></span>
                        Jumlah Pengadaan
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-4 h-0.5 bg-[#2563EB] inline-block"></span>
                        Total Nilai (Rp)
                    </span>
                </div>
            </x-slot:menu>
            <div class="h-64 sm:h-80">
                <x-mary-chart wire:model="trendChart" class="h-64 sm:h-80" />
            </div>
        </x-mary-card>

        <x-mary-card title="Pengadaan Berdasarkan Kategori Paket" separator shadow class="lg:col-span-2">
            <div
                class="grid grid-cols-1 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] gap-4 lg:gap-6 items-center min-h-[320px] h-full">

                {{-- Chart --}}
                <div class="flex items-center justify-center w-full min-w-0">
                    <div class="relative w-64 h-64 max-w-full shrink-0">
                        <x-mary-chart wire:model="categoryChart" class="!h-full !w-full" />
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span class="text-3xl font-extrabold text-gray-900">
                                {{ $categoryGrandTotal }}
                            </span>
                            <span class="text-xs text-gray-400 font-medium">Pengajuan</span>
                        </div>
                    </div>
                </div>

                {{-- Category Legend --}}
                <div class="flex items-center w-full min-w-0">
                    <ul class="space-y-5 w-full">
                        @forelse ($categoryBreakdown as $index => $category)
                            <li class="flex items-center gap-3 w-full min-w-0">
                                <span class="w-3 h-3 rounded-full shrink-0"
                                    style="background-color: {{ $categoryColors[$index] ?? '#94A3B8' }}">
                                </span>
                                <span class="flex-1 min-w-0 text-sm text-gray-700 truncate">
                                    {{ $category['name'] }}
                                </span>
                                <span class="font-semibold text-sm text-gray-900 tabular-nums">
                                    {{ $category['count'] }}
                                </span>
                                <span class="w-12 text-right text-xs text-gray-400 tabular-nums">
                                    {{ $category['percentage'] }}%
                                </span>
                            </li>
                        @empty
                            <li class="text-sm text-gray-400 text-center py-8">
                                Belum ada data kategori.
                            </li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </x-mary-card>
    </div>
</div>
