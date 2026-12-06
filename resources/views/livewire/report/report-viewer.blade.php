<div class="space-y-6">
    {{-- Header Halaman --}}
    <x-mary-header title="Laporan" :subtitle="'Lihat dan unduh laporan terkait pengadaan barang sekolah.'" />

    {{-- Kartu Informasi --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span
                class="shrink-0 w-12 h-12 rounded-full bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                <x-mary-icon name="o-document-text" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Total Transaksi</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                    {{ number_format($summary['total_transactions'], 0, ',', '.') }}</p>
                <p class="text-xs text-gray-400 mt-1 truncate">
                    {{ number_format($summary['total_item_types'], 0, ',', '.') }} jenis item |
                    {{ number_format($summary['total_quantity'], 0, ',', '.') }} unit
                </p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-sky-100 text-sky-600 flex items-center justify-center">
                <x-mary-icon name="o-banknotes" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Total Resmi</p>
                <p class="text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight mt-0.5 truncate"
                    title="Rp {{ number_format($summary['total_official'], 0, ',', '.') }}">
                    Rp {{ number_format($summary['total_official'], 0, ',', '.') }}</p>
                <p class="text-xs text-gray-400 mt-1 truncate">
                    Estimasi Rp {{ number_format($summary['total_estimated'], 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
                <x-mary-icon name="o-check-circle" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Transaksi Selesai</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                    {{ number_format($summary['completed_count'], 0, ',', '.') }}</p>
                <p class="text-xs text-green-600 mt-1 truncate">
                    Penghematan Rp {{ number_format($summary['saving_amount'], 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-red-100 text-red-500 flex items-center justify-center">
                <x-mary-icon name="o-x-circle" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Transaksi Ditolak</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                    {{ number_format($summary['rejected_count'], 0, ',', '.') }}</p>
                <p class="text-xs text-gray-400 mt-1 truncate">
                    {{ $summary['unsubsidiaried_count'] }} belum ditetapkan anak perusahaan</p>
            </div>
        </div>
    </div>

    {{-- Filter & Unduh Laporan --}}
    <x-mary-card shadow>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <x-mary-select wire:model.live.debounce.300ms="period" :options="$periodPresets" label="Periode" />

            @if ($period === \App\Support\ReportFilter::CUSTOM)
                <x-mary-input type="date" wire:model.blur="date_from" label="Dari Tanggal" />
                <x-mary-input type="date" wire:model.blur="date_to" label="Sampai Tanggal" />
            @endif

            <x-mary-select wire:model.live.debounce.300ms="school_id" :options="$schools" label="Sekolah" placeholder="Semua Sekolah" />
            <x-mary-select wire:model.live.debounce.300ms="subsidiary_id" :options="$subsidiaries" label="Anak Perusahaan"
                placeholder="Semua Anak Perusahaan" />
            <x-mary-select wire:model.live.debounce.300ms="funding_source_id" :options="$fundingSources" label="Sumber Dana"
                placeholder="Semua Sumber Dana" />
            <x-mary-select wire:model.live.debounce.300ms="budget_year_id" :options="$budgetYears" label="Tahun Anggaran"
                placeholder="Semua Tahun Anggaran" />
            <x-mary-select wire:model.live.debounce.300ms="status" :options="$statusLabels" label="Status" placeholder="Semua Status" />
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 mt-5 pt-4 border-t border-gray-100">
            <a href="{{ $this->exportUrl('excel') }}"
                class="btn gap-2 bg-green-100 text-green-700 border-none hover:bg-green-200">
                <x-mary-icon name="o-table-cells" class="w-4 h-4" />
                Unduh Excel
            </a>
            <a href="{{ $this->exportUrl('pdf') }}"
                class="btn gap-2 bg-[#0046FF] hover:bg-[#0046FF]/90 text-white border-none">
                <x-mary-icon name="o-document-arrow-down" class="w-4 h-4" />
                Unduh PDF
            </a>
        </div>
    </x-mary-card>

    {{-- Visualisasi: Rekap Anak Perusahaan & Distribusi Status --}}
    @php
        $totalTx = (int) ($summary['total_transactions'] ?? 0);
        $completedTx = (int) ($summary['completed_count'] ?? 0);
        $rejectedTx = (int) ($summary['rejected_count'] ?? 0);
        $inProgressTx = max(0, $totalTx - $completedTx - $rejectedTx);

        $safeTotal = max(1, $totalTx);
        $circumference = 251.33;
        $completedStroke = ($completedTx / $safeTotal) * $circumference;
        $rejectedStroke = ($rejectedTx / $safeTotal) * $circumference;
        $progressStroke = ($inProgressTx / $safeTotal) * $circumference;

        $completedPct = $totalTx > 0 ? round(($completedTx / $totalTx) * 100, 1) : 0;
        $rejectedPct = $totalTx > 0 ? round(($rejectedTx / $totalTx) * 100, 1) : 0;
        $progressPct = $totalTx > 0 ? max(0, round(100 - $completedPct - $rejectedPct, 1)) : 0;

        $maxSubsidiaryOfficial = max(1, (float) ($bySubsidiary->max('total_official') ?? 1));
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <x-mary-card title="Nilai Pengadaan per Anak Perusahaan"
            subtitle="Perbandingan nilai resmi dan volume transaksi grup" separator shadow class="lg:col-span-7">
            <div class="space-y-4">
                @forelse ($bySubsidiary->take(5) as $subRow)
                    @php
                        $barPercent = min(
                            100,
                            round(((float) $subRow['total_official'] / $maxSubsidiaryOfficial) * 100),
                        );
                    @endphp
                    <div>
                        <div class="flex items-center justify-between gap-3 text-sm mb-1.5">
                            <span class="font-semibold text-gray-900 truncate">{{ $subRow['subsidiary_name'] }}</span>
                            <span class="text-gray-500 whitespace-nowrap">
                                {{ number_format($subRow['total_transactions'], 0, ',', '.') }} trx |
                                <strong class="text-gray-900">Rp
                                    {{ number_format($subRow['total_official'], 0, ',', '.') }}</strong>
                            </span>
                        </div>
                        <div class="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full bg-[#0046FF] rounded-full transition-all duration-300"
                                style="width: {{ max($barPercent, $subRow['total_transactions'] > 0 ? 4 : 0) }}%">
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-sm text-gray-400 py-8">
                        Belum ada data anak perusahaan pada periode ini.</div>
                @endforelse
            </div>
        </x-mary-card>

        <x-mary-card title="Distribusi Status Pengadaan" subtitle="Proporsi penyelesaian transaksi pada filter aktif"
            separator shadow class="lg:col-span-5">
            <div class="flex flex-col sm:flex-row items-center justify-around gap-6">
                <div class="relative w-36 h-36 shrink-0">
                    <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                        <circle cx="50" cy="50" r="40" fill="transparent" stroke="#F3F4F6"
                            stroke-width="14" />
                        @if ($totalTx > 0)
                            <circle cx="50" cy="50" r="40" fill="transparent" stroke="#22C55E"
                                stroke-width="14" stroke-dasharray="{{ $completedStroke }} {{ $circumference }}"
                                stroke-dashoffset="0" />
                            <circle cx="50" cy="50" r="40" fill="transparent" stroke="#EF4444"
                                stroke-width="14" stroke-dasharray="{{ $rejectedStroke }} {{ $circumference }}"
                                stroke-dashoffset="-{{ $completedStroke }}" />
                            <circle cx="50" cy="50" r="40" fill="transparent" stroke="#F59E0B"
                                stroke-width="14" stroke-dasharray="{{ $progressStroke }} {{ $circumference }}"
                                stroke-dashoffset="-{{ $completedStroke + $rejectedStroke }}" />
                        @endif
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-2xl font-extrabold text-gray-900 leading-none">
                            {{ number_format($totalTx, 0, ',', '.') }}</span>
                        <span class="text-xs text-gray-500 mt-1">Total</span>
                    </div>
                </div>

                <div class="space-y-3 w-full sm:w-auto flex-1 max-w-[220px] text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2 text-gray-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-green-500"></span> Selesai
                        </span>
                        <span class="font-bold text-gray-900">{{ $completedPct }}%</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2 text-gray-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span> Ditolak
                        </span>
                        <span class="font-bold text-gray-900">{{ $rejectedPct }}%</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2 text-gray-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Proses / Lainnya
                        </span>
                        <span class="font-bold text-gray-900">{{ $progressPct }}%</span>
                    </div>
                </div>
            </div>
        </x-mary-card>
    </div>

    {{-- Detail & Rekap Bertab --}}
    <x-mary-card shadow>
        <nav class="flex overflow-x-auto border-b border-gray-200 bg-white" aria-label="Menu laporan">
            @php
                $tabs = [
                    ['key' => 'summary', 'label' => 'Ringkasan', 'icon' => 'o-chart-bar'],
                    ['key' => 'transactions', 'label' => 'Transaksi', 'icon' => 'o-list-bullet'],
                    ['key' => 'schools', 'label' => 'Per Sekolah', 'icon' => 'o-building-office-2'],
                    ['key' => 'subsidiaries', 'label' => 'Per Anak Perusahaan', 'icon' => 'o-truck'],
                    ['key' => 'statuses', 'label' => 'Per Status', 'icon' => 'o-flag'],
                ];
            @endphp
            @foreach ($tabs as $reportTab)
                @php
                    $isActive = $tab === $reportTab['key'];
                @endphp
                <button type="button" wire:click="$set('tab', '{{ $reportTab['key'] }}')"
                    @if ($isActive) aria-current="page" @endif
                    class="flex shrink-0 items-center gap-2 border-b-2 px-4 py-3 text-sm font-medium transition-all duration-200 ease-in-out
                        {{ $isActive
                            ? 'cursor-pointer text-blue-600 border-b-2 border-blue-600 font-semibold bg-blue-50/60 shadow-sm'
                            : 'cursor-pointer border-b-2 border-transparent text-gray-500 bg-white hover:bg-gray-50 hover:border-blue-100 hover:text-gray-700' }}">
                    <x-mary-icon name="{{ $reportTab['icon'] }}"
                        class="h-5 w-5 shrink-0 transition-colors duration-200
                            {{ $isActive ? 'text-blue-600' : 'text-gray-400 hover:text-gray-600' }}" />
                    <span class="transition-colors duration-200">{{ $reportTab['label'] }}</span>
                </button>
            @endforeach
        </nav>

        {{-- Tab 1: Ringkasan --}}
        @if ($tab === 'summary')
            <div class="pt-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                @php
                    $summaryTiles = [
                        [
                            'Jumlah Transaksi',
                            number_format($summary['total_transactions'], 0, ',', '.'),
                            'text-gray-900',
                        ],
                        ['Jumlah Item', number_format($summary['total_item_types'], 0, ',', '.'), 'text-gray-900'],
                        [
                            'Total Kuantitas',
                            number_format($summary['total_quantity'], 0, ',', '.'),
                            'text-gray-900',
                        ],
                        [
                            'Selesai / Ditolak',
                            number_format($summary['completed_count'], 0, ',', '.') .
                            ' / ' .
                            number_format($summary['rejected_count'], 0, ',', '.'),
                            'text-gray-900',
                        ],
                        [
                            'Total Estimasi',
                            'Rp ' . number_format($summary['total_estimated'], 0, ',', '.'),
                            'text-gray-900',
                        ],
                        [
                            'Total Resmi',
                            'Rp ' . number_format($summary['total_official'], 0, ',', '.'),
                            'text-gray-900',
                        ],
                        [
                            'Rata-rata per Transaksi',
                            'Rp ' . number_format($summary['average_value'], 0, ',', '.'),
                            'text-gray-900',
                        ],
                        [
                            'Penghematan',
                            'Rp ' . number_format($summary['saving_amount'], 0, ',', '.'),
                            'text-green-600',
                        ],
                    ];
                @endphp
                @foreach ($summaryTiles as [$tileLabel, $tileValue, $tileColor])
                    <div class="bg-gray-50 border border-gray-100 rounded-xl p-4">
                        <p class="text-xs text-gray-500">{{ $tileLabel }}</p>
                        <p class="text-lg font-bold mt-1 break-words {{ $tileColor }}">{{ $tileValue }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Tab 2: Daftar Transaksi --}}
        @if ($tab === 'transactions')
            <div class="pt-3">
                <div class="overflow-x-auto border border-gray-100 rounded-xl bg-white shadow-sm">
                    <x-mary-table :headers="$transactionHeaders" :rows="$transactions" :sort-by="$sortBy"
                        class="table-fixed w-full" :row-decoration="['hover:bg-slate-50' => fn() => true]">
                        @scope('cell_no', $row)
                            <span class="text-sm text-gray-400">{{ $loop->iteration }}</span>
                        @endscope

                        @scope('cell_number', $row)
                            <span class="font-mono text-sm font-semibold text-[#0046FF] hover:underline whitespace-nowrap"
                                data-url="{{ route('procurement.show', $row['uuid']) }}">
                                PGN-{{ \Illuminate\Support\Carbon::parse($row['requested_at'] ?? $row['created_at'])->format('Y') }}-{{ str_pad((string) ($row['id'] ?? ''), 4, '0', STR_PAD_LEFT) }}
                            </span>
                        @endscope

                        @scope('cell_created_at', $row)
                            <span class="text-sm text-gray-600 whitespace-nowrap">
                                {{ \Illuminate\Support\Carbon::parse($row['requested_at'] ?? $row['created_at'])->translatedFormat('d M Y') }}
                            </span>
                        @endscope

                        @scope('cell_school_name', $row)
                            <span class="block text-sm font-semibold text-gray-900">{{ $row['school_name'] }}</span>
                            <span class="block text-xs text-gray-400 font-mono">{{ $row['school_npsn'] }}</span>
                        @endscope

                        @scope('cell_status_label', $row)
                            @php
                                $statusText = strtolower($row['status_label'] ?? '');
                                $statusClass = match (true) {
                                    str_contains($statusText, 'tolak') => 'bg-red-100 text-red-600',
                                    str_contains($statusText, 'selesai') => 'bg-green-100 text-green-700',
                                    default => 'bg-blue-100 text-blue-700',
                                };
                            @endphp
                            <x-mary-badge :value="$row['status_label']"
                                class="{{ $statusClass }} border-none badge-sm font-semibold" />
                        @endscope

                        @scope('cell_total_quantity', $row)
                            <span class="text-right text-sm text-gray-700">
                                {{ number_format($row['total_quantity'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_estimated', $row)
                            <span class="text-right whitespace-nowrap text-sm text-gray-600">
                                Rp {{ number_format($row['total_estimated'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_official', $row)
                            <span class="text-right whitespace-nowrap text-sm font-bold text-gray-900">
                                Rp {{ number_format($row['total_official'], 0, ',', '.') }}
                            </span>
                        @endscope
                    </x-mary-table>
                </div>

                @if ($summary['total_transactions'] > \App\Services\ReportExportService::TRANSACTION_LIMIT)
                    <div
                        class="mt-3 flex items-start gap-2 rounded-lg bg-[#EEF3FF] px-3 py-2 text-xs text-gray-600">
                        <x-mary-icon name="o-information-circle" class="w-4 h-4 text-[#0046FF] shrink-0 mt-0.5" />
                        <p>
                            Preview menampilkan seluruh
                            {{ number_format($summary['total_transactions'], 0, ',', '.') }}
                            transaksi ({{ $transactions->count() }} per halaman). Export Excel/PDF membatasi
                            rincian
                            maksimal
                            {{ number_format(\App\Services\ReportExportService::TRANSACTION_LIMIT, 0, ',', '.') }}
                            baris — angka ringkasan & rekap tetap dihitung dari seluruh data.
                        </p>
                    </div>
                @endif

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-4 pt-2 text-xs text-slate-500">
                    <div>
                        Menampilkan {{ $transactions->firstItem() ?? 0 }}–{{ $transactions->lastItem() ?? 0 }} dari
                        {{ $transactions->total() }} transaksi
                    </div>
                    <div>
                        {{ $transactions->links('pagination.table') }}
                    </div>
                </div>
            </div>
        @endif

        {{-- Tab 3: Rekap per Sekolah --}}
        @if ($tab === 'schools')
            <div class="pt-3">
                <div class="overflow-x-auto border border-gray-100 rounded-xl bg-white shadow-sm">
                    <x-mary-table :headers="$schoolHeaders" :rows="$bySchool" :sort-by="$sortBy"
                        class="table-fixed w-full" :row-decoration="['hover:bg-slate-50' => fn() => true]">
                        @scope('cell_school_name', $row)
                            <span class="text-sm font-semibold text-gray-900">{{ $row['school_name'] }}</span>
                        @endscope

                        @scope('cell_school_npsn', $row)
                            <span class="font-mono text-sm text-gray-600">{{ $row['school_npsn'] }}</span>
                        @endscope

                        @scope('cell_total_transactions', $row)
                            <span class="text-right text-sm text-gray-700">
                                {{ number_format($row['total_transactions'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_quantity', $row)
                            <span class="text-right text-sm text-gray-700">
                                {{ number_format($row['total_quantity'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_estimated', $row)
                            <span class="text-right whitespace-nowrap text-sm text-gray-600">Rp
                                {{ number_format($row['total_estimated'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_official', $row)
                            <span class="text-right whitespace-nowrap text-sm font-bold text-gray-900">Rp
                                {{ number_format($row['total_official'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_completed_count', $row)
                            <span class="text-right text-sm text-gray-700">
                                {{ number_format($row['completed_count'], 0, ',', '.') }}
                            </span>
                        @endscope
                    </x-mary-table>
                </div>
            </div>
        @endif

        {{-- Tab 4: Rekap per Anak Perusahaan --}}
        @if ($tab === 'subsidiaries')
            <div class="pt-3">
                <div class="overflow-x-auto border border-gray-100 rounded-xl bg-white shadow-sm">
                    <x-mary-table :headers="$subsidiaryHeaders" :rows="$bySubsidiary" :sort-by="$sortBy"
                        class="table-fixed w-full" :row-decoration="['hover:bg-slate-50' => fn() => true]">
                        @scope('cell_subsidiary_name', $row)
                            <span class="text-sm font-semibold text-gray-900">{{ $row['subsidiary_name'] }}</span>
                        @endscope

                        @scope('cell_total_transactions', $row)
                            <span class="text-right text-sm text-gray-700">
                                {{ number_format($row['total_transactions'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_quantity', $row)
                            <span class="text-right text-sm text-gray-700">
                                {{ number_format($row['total_quantity'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_estimated', $row)
                            <span class="text-right whitespace-nowrap text-sm text-gray-600">Rp
                                {{ number_format($row['total_estimated'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_official', $row)
                            <span class="text-right whitespace-nowrap text-sm font-bold text-gray-900">Rp
                                {{ number_format($row['total_official'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_completed_count', $row)
                            <span class="text-right text-sm text-gray-700">
                                {{ number_format($row['completed_count'], 0, ',', '.') }}
                            </span>
                        @endscope
                    </x-mary-table>
                </div>
            </div>
        @endif

        {{-- Tab 5: Rekap per Status --}}
        @if ($tab === 'statuses')
            <div class="pt-3">
                <div class="overflow-x-auto border border-gray-100 rounded-xl bg-white shadow-sm">
                    <x-mary-table :headers="$statusHeaders" :rows="$byStatus" :sort-by="$sortBy"
                        class="table-fixed w-full" :row-decoration="['hover:bg-slate-50' => fn() => true]">
                        @scope('cell_label', $row)
                            <span class="text-sm font-semibold">{{ $row['label'] }}</span>
                        @endscope

                        @scope('cell_total_transactions', $row)
                            <span class="text-right text-sm">
                                {{ number_format($row['total_transactions'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_quantity', $row)
                            <span class="text-right text-sm">
                                {{ number_format($row['total_quantity'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_estimated', $row)
                            <span class="text-right whitespace-nowrap text-sm">Rp
                                {{ number_format($row['total_estimated'], 0, ',', '.') }}
                            </span>
                        @endscope

                        @scope('cell_total_official', $row)
                            <span class="text-right whitespace-nowrap text-sm font-bold">Rp
                                {{ number_format($row['total_official'], 0, ',', '.') }}
                            </span>
                        @endscope
                    </x-mary-table>
                </div>
            </div>
        @endif
    </x-mary-card>
</div>
