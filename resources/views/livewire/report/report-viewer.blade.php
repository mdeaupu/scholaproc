<div class="space-y-6">
    {{-- Header Halaman --}}
    <x-mary-header title="Laporan Pengadaan" :subtitle="'Lihat dan unduh laporan terkait pengadaan barang sekolah · ' .
        $this->periodLabel() .
        ' (' .
        number_format($summary['total_transactions'], 0, ',', '.') .
        ' transaksi)'" />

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
            <x-mary-select wire:model.live="period" :options="$periodPresets" label="Periode" />

            @if ($period === \App\Support\ReportFilter::CUSTOM)
                <x-mary-input type="date" wire:model.live="date_from" label="Dari Tanggal" />
                <x-mary-input type="date" wire:model.live="date_to" label="Sampai Tanggal" />
            @endif

            <x-mary-select wire:model.live="school_id" :options="$schools" label="Sekolah" placeholder="Semua Sekolah" />
            <x-mary-select wire:model.live="subsidiary_id" :options="$subsidiaries" label="Anak Perusahaan"
                placeholder="Semua Anak Perusahaan" />
            <x-mary-select wire:model.live="funding_source_id" :options="$fundingSources" label="Sumber Dana"
                placeholder="Semua Sumber Dana" />
            <x-mary-select wire:model.live="budget_year_id" :options="$budgetYears" label="Tahun Anggaran"
                placeholder="Semua Tahun Anggaran" />
            <x-mary-select wire:model.live="status" :options="$statusLabels" label="Status" placeholder="Semua Status" />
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
        <x-mary-tabs wire:model.live="tab" label-class="font-semibold"
            label-div-class="flex overflow-x-auto gap-1 bg-gray-50 p-1.5 rounded-xl"
            active-class="bg-white text-[#0046FF] rounded-lg shadow-sm">
            {{-- Tab 1: Ringkasan --}}
            <x-mary-tab name="summary" label="Ringkasan" icon="o-chart-bar">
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
            </x-mary-tab>

            {{-- Tab 2: Daftar Transaksi --}}
            <x-mary-tab name="transactions" label="Transaksi ({{ $summary['total_transactions'] }})"
                icon="o-list-bullet">
                <div class="pt-3">
                    <div class="overflow-x-auto">
                        <table class="table w-full">
                            <thead class="text-gray-500 text-xs">
                                <tr>
                                    <th>No. Pengajuan</th>
                                    <th>Tanggal</th>
                                    <th>Sekolah</th>
                                    <th>Anak Perusahaan</th>
                                    <th>Sumber Dana</th>
                                    <th>Tahun Anggaran</th>
                                    <th>Status</th>
                                    <th class="text-right">Qty</th>
                                    <th class="text-right">Estimasi</th>
                                    <th class="text-right">Resmi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($transactions as $transaction)
                                    @php
                                        $statusText = strtolower($transaction['status_label'] ?? '');
                                        $statusClass = match (true) {
                                            str_contains($statusText, 'tolak') => 'bg-red-100 text-red-600',
                                            str_contains($statusText, 'selesai') => 'bg-green-100 text-green-700',
                                            default => 'bg-blue-100 text-blue-700',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50">
                                        <td class="font-mono text-xs whitespace-nowrap">
                                            <a href="{{ route('procurement.show', $transaction['uuid']) }}"
                                                target="_blank" rel="noopener noreferrer"
                                                class="text-[#0046FF] font-semibold hover:underline">
                                                {{ $transaction['uuid'] }}
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap text-sm text-gray-600">
                                            {{ \Illuminate\Support\Carbon::parse($transaction['requested_at'] ?? $transaction['created_at'])->translatedFormat('d M Y') }}
                                        </td>
                                        <td>
                                            <span
                                                class="block text-sm font-semibold text-gray-900">{{ $transaction['school_name'] }}</span>
                                            <span
                                                class="block text-xs text-gray-400 font-mono">{{ $transaction['school_npsn'] }}</span>
                                        </td>
                                        <td class="text-sm text-gray-700">{{ $transaction['subsidiary_name'] }}</td>
                                        <td class="text-sm text-gray-600">{{ $transaction['funding_source_name'] }}
                                        </td>
                                        <td class="text-sm text-gray-600">{{ $transaction['budget_year_name'] }}</td>
                                        <td>
                                            <x-mary-badge :value="$transaction['status_label']"
                                                class="{{ $statusClass }} border-none badge-sm font-semibold" />
                                        </td>
                                        <td class="text-right text-sm text-gray-700">
                                            {{ number_format($transaction['total_quantity'], 0, ',', '.') }}</td>
                                        <td class="text-right whitespace-nowrap text-sm text-gray-600">
                                            Rp {{ number_format($transaction['total_estimated'], 0, ',', '.') }}</td>
                                        <td class="text-right whitespace-nowrap text-sm font-bold text-gray-900">
                                            Rp {{ number_format($transaction['total_official'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center text-sm text-gray-400 py-8">
                                            Tidak ada transaksi yang cocok filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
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

                    <div class="mt-4">{{ $transactions->links('pagination.table') }}</div>
                </div>
            </x-mary-tab>

            {{-- Tab 3: Rekap per Sekolah --}}
            <x-mary-tab name="schools" label="Per Sekolah ({{ $bySchool->count() }})" icon="o-building-office-2">
                <div class="pt-3 overflow-x-auto">
                    <table class="table w-full">
                        <thead class="text-gray-500 text-xs">
                            <tr>
                                <th>Sekolah</th>
                                <th>NPSN</th>
                                <th class="text-right">Transaksi</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Estimasi</th>
                                <th class="text-right">Resmi</th>
                                <th class="text-right">Selesai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bySchool as $row)
                                <tr class="hover:bg-slate-50">
                                    <td class="text-sm font-semibold text-gray-900">{{ $row['school_name'] }}</td>
                                    <td class="font-mono text-sm text-gray-600">{{ $row['school_npsn'] }}</td>
                                    <td class="text-right text-sm text-gray-700">
                                        {{ number_format($row['total_transactions'], 0, ',', '.') }}</td>
                                    <td class="text-right text-sm text-gray-700">
                                        {{ number_format($row['total_quantity'], 0, ',', '.') }}</td>
                                    <td class="text-right whitespace-nowrap text-sm text-gray-600">Rp
                                        {{ number_format($row['total_estimated'], 0, ',', '.') }}</td>
                                    <td class="text-right whitespace-nowrap text-sm font-bold text-gray-900">Rp
                                        {{ number_format($row['total_official'], 0, ',', '.') }}</td>
                                    <td class="text-right text-sm text-gray-700">
                                        {{ number_format($row['completed_count'], 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-sm text-gray-400 py-8">
                                        Tidak ada data sekolah.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-mary-tab>

            {{-- Tab 4: Rekap per Anak Perusahaan --}}
            <x-mary-tab name="subsidiaries" label="Per Anak Perusahaan ({{ $bySubsidiary->count() }})"
                icon="o-truck">
                <div class="pt-3 overflow-x-auto">
                    <table class="table w-full">
                        <thead class="text-gray-500 text-xs">
                            <tr>
                                <th>Anak Perusahaan</th>
                                <th class="text-right">Transaksi</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Estimasi</th>
                                <th class="text-right">Resmi</th>
                                <th class="text-right">Selesai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bySubsidiary as $row)
                                <tr class="hover:bg-slate-50">
                                    <td class="text-sm font-semibold text-gray-900">{{ $row['subsidiary_name'] }}</td>
                                    <td class="text-right text-sm text-gray-700">
                                        {{ number_format($row['total_transactions'], 0, ',', '.') }}</td>
                                    <td class="text-right text-sm text-gray-700">
                                        {{ number_format($row['total_quantity'], 0, ',', '.') }}</td>
                                    <td class="text-right whitespace-nowrap text-sm text-gray-600">Rp
                                        {{ number_format($row['total_estimated'], 0, ',', '.') }}</td>
                                    <td class="text-right whitespace-nowrap text-sm font-bold text-gray-900">Rp
                                        {{ number_format($row['total_official'], 0, ',', '.') }}</td>
                                    <td class="text-right text-sm text-gray-700">
                                        {{ number_format($row['completed_count'], 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-sm text-gray-400 py-8">
                                        Tidak ada data anak perusahaan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-mary-tab>

            {{-- Tab 5: Rekap per Status --}}
            <x-mary-tab name="statuses" label="Per Status" icon="o-flag">
                <div class="pt-3 overflow-x-auto">
                    <table class="table w-full">
                        <thead class="text-gray-500 text-xs">
                            <tr>
                                <th>Status</th>
                                <th class="text-right">Transaksi</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Estimasi</th>
                                <th class="text-right">Resmi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($byStatus as $row)
                                <tr
                                    class="{{ $row['total_transactions'] === 0 ? 'text-gray-400' : 'hover:bg-slate-50' }}">
                                    <td class="text-sm font-semibold">{{ $row['label'] }}</td>
                                    <td class="text-right text-sm">
                                        {{ number_format($row['total_transactions'], 0, ',', '.') }}</td>
                                    <td class="text-right text-sm">
                                        {{ number_format($row['total_quantity'], 0, ',', '.') }}</td>
                                    <td class="text-right whitespace-nowrap text-sm">Rp
                                        {{ number_format($row['total_estimated'], 0, ',', '.') }}</td>
                                    <td class="text-right whitespace-nowrap text-sm font-bold">Rp
                                        {{ number_format($row['total_official'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-mary-tab>
        </x-mary-tabs>
    </x-mary-card>
</div>
