<div>
    @if (auth()->user()->isSchool())
        <x-mary-header title="Pengadaan" subtitle="Kelola dan pantau riwayat pengadaan barang sekolah anda." />
    @else
        <x-mary-header title="Pengadaan" subtitle="Kelola dan pantau seluruh pengadaan barang dari sekolah." />
    @endif
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        @php
            $cards = [
                [
                    'label' => 'Total Pengajuan',
                    'value' => $stats['total'],
                    'icon' => 'o-document-text',
                    'color' => 'blue',
                ],
                ['label' => 'Draft', 'value' => $stats['draft'], 'icon' => 'o-clock', 'color' => 'gray'],
                [
                    'label' => 'Submitted',
                    'value' => $stats['submitted'],
                    'icon' => 'o-paper-airplane',
                    'color' => 'blue',
                ],
                [
                    'label' => 'Needs Revision',
                    'value' => $stats['needs_revision'],
                    'icon' => 'o-arrow-path',
                    'color' => 'red',
                ],
                [
                    'label' => 'Price Agreed',
                    'value' => $stats['price_agreed'],
                    'icon' => 'o-hand-thumb-up',
                    'color' => 'violet',
                ],
                ['label' => 'Selesai', 'value' => $stats['completed'], 'icon' => 'o-check-circle', 'color' => 'green'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
                <span @class([
                    'shrink-0 w-12 h-12 rounded-full flex items-center justify-center',
                    'bg-[#0046FF]/10 text-[#0046FF]' => $card['color'] === 'blue',
                    'bg-gray-100 text-gray-600' => $card['color'] === 'gray',
                    'bg-red-100 text-red-500' => $card['color'] === 'red',
                    'bg-violet-100 text-violet-600' => $card['color'] === 'violet',
                    'bg-green-100 text-green-600' => $card['color'] === 'green',
                ])>
                    <x-mary-icon :name="$card['icon']" class="w-6 h-6" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm text-gray-500">{{ $card['label'] }}</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                        {{ $card['value'] }}
                    </p>
                    <p class="text-xs text-gray-400 mt-1">Pengajuan</p>
                </div>
            </div>
        @endforeach
    </div>

    <x-mary-card shadow class="mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <x-mary-input placeholder="Cari kategori, nomor pengajuan (PGN-YYYY-NNNN), atau referensi..." wire:model.live.debounce.300ms="search"
                icon="o-magnifying-glass" class="w-full sm:w-72 lg:w-80" />
            <x-mary-select wire:model.live="filterStatus" :options="collect($statusOptions)
                ->map(fn($label, $id) => ['id' => $id, 'name' => $label])
                ->prepend(['id' => '', 'name' => 'Semua Status'])
                ->values()
                ->all()" class="w-full sm:w-44" />
            <x-mary-select wire:model.live="filterBudgetYear" :options="$budgetYears
                ->map(fn($year) => ['id' => $year->id, 'name' => $year->name])
                ->prepend(['id' => '', 'name' => 'Semua Tahun'])
                ->values()
                ->all()" class="w-full sm:w-44" />
            <x-mary-select wire:model.live="filterFundingSource" :options="$fundingSources
                ->map(fn($source) => ['id' => $source->id, 'name' => $source->name])
                ->prepend(['id' => '', 'name' => 'Semua Sumber Dana'])
                ->values()
                ->all()" class="w-full sm:w-52" />
            @if (auth()->user()->isSchool())
                <x-mary-button label="Ajukan Pengadaan" link="{{ route('procurement.create') }}" icon="o-plus"
                    class="bg-[#0046FF] hover:bg-[#0046FF]/90 text-white border-none ml-auto" wire:navigate />
            @endif
        </div>
    </x-mary-card>

    @php
        $procurementHeaders = [
            ['key' => 'no', 'label' => 'No.', 'class' => 'w-14', 'sortable' => false],
            [
                'key' => 'number',
                'label' => 'Nomor Pengajuan',
                'sortable' => true,
                'sortBy' => 'procurement_requests.id',
            ],
            ['key' => 'created_at', 'label' => 'Tanggal Pengajuan', 'sortable' => true],
        ];
        if (!auth()->user()->isSchool()) {
            $procurementHeaders[] = [
                'key' => 'school.name',
                'label' => 'Sekolah',
                'sortable' => true,
                'sortBy' => 'schools.name',
            ];
        }
        $procurementHeaders = array_merge($procurementHeaders, [
            [
                'key' => 'packageCategory.name',
                'label' => 'Kategori',
                'sortable' => true,
                'sortBy' => 'package_categories.name',
            ],
            [
                'key' => 'fundingSource.name',
                'label' => 'Sumber Dana',
                'sortable' => true,
                'sortBy' => 'funding_sources.name',
            ],
            [
                'key' => 'budgetYear.name',
                'label' => 'Tahun Anggaran',
                'sortable' => true,
                'sortBy' => 'budget_years.name',
            ],
            [
                'key' => 'total_value',
                'label' => 'Total Nilai',
                'sortable' => true,
                'sortBy' => 'procurement_requests.grand_total',
            ],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
        ]);
    @endphp

    <x-mary-card title="Daftar Pengajuan" separator shadow>
<x-mary-table :headers="$procurementHeaders" :rows="$requests" :sort-by="$sortBy" container-class="overflow-x-auto"
    class="w-full min-w-[820px] lg:table-fixed" :no-hover="true" :row-decoration="['hover:bg-slate-50' => fn() => true]" @row-click
    x-data="{ rowDownX: 0, rowDownY: 0 }"
    @mousedown="rowDownX = $event.clientX; rowDownY = $event.clientY">
            @scope('cell_no', $request)
                <span class="text-sm text-gray-400 select-text">{{ $request->row_no }}</span>
            @endscope
            @scope('cell_number', $request)
                <span class="font-mono text-sm font-semibold text-[#0046FF] hover:underline select-text"
                    data-url="{{ route('procurement.show', $request->id) }}">
                    PGN-{{ $request->created_at->format('Y') }}-{{ str_pad((string) $request->id, 4, '0', STR_PAD_LEFT) }}
                </span>
            @endscope
            @scope('cell_created_at', $request)
                <span class="text-sm text-gray-600 whitespace-nowrap select-text">
                    {{ $request->created_at->locale('id')->isoFormat('D MMM YYYY') }}
                </span>
            @endscope
            @scope('cell_school___name', $request)
                <span class="text-sm text-gray-700 select-text">{{ $request->school?->name ?? '-' }}</span>
            @endscope
            @scope('cell_packageCategory.name', $request)
                <span class="text-sm text-gray-700 select-text">{{ $request->packageCategory?->name ?? '-' }}</span>
            @endscope
            @scope('cell_fundingSource.name', $request)
                <span class="text-sm text-gray-700 select-text">{{ $request->fundingSource?->name ?? '-' }}</span>
            @endscope
            @scope('cell_budgetYear.name', $request)
                <span class="text-sm text-gray-700 select-text">{{ $request->budgetYear?->name ?? '-' }}</span>
            @endscope
            @scope('cell_total_value', $request)
                <span class="font-semibold text-[#0046FF] whitespace-nowrap select-text">
                    Rp {{ number_format((float) ($request->estimated_subtotal ?? 0), 0, ',', '.') }}
                </span>
            @endscope
            @scope('cell_status', $request)
                <span @class([
                    'inline-flex rounded-full px-3 py-1 text-xs font-semibold select-text',
                    \App\Models\ProcurementRequest::STATUS_PILL_CLASSES[$request->status] ??
                    'bg-gray-100 text-gray-700',
                ])>
                    {{ $statusOptions[$request->status] ?? \Illuminate\Support\Str::headline($request->status) }}
                </span>
            @endscope
        </x-mary-table>

        <script>
            (function () {
                var downX = 0;
                var downY = 0;
                document.addEventListener('mousedown', function (e) {
                    downX = e.clientX;
                    downY = e.clientY;
                });
                document.addEventListener('row-click', function (event) {
                    var row = event.detail;
                    if (!row || !row.id) {
                        return;
                    }
                    var target = event.target;
                    var isInteractive = target ? target.closest('a, button, input, select, textarea, label, [data-no-row-click]') : null;
                    var isDragged = Math.hypot(event.clientX - downX, event.clientY - downY) > 5;
                    var hasSelection = (window.getSelection ? (window.getSelection().toString() || '').trim() : '').length > 0;
                    if (isInteractive || isDragged || hasSelection) {
                        return;
                    }
                    var url = "{{ route('procurement.show', '__ID__') }}".replace('__ID__', row.id);
                    window.location.href = url;
                });
            })();
        </script>

        @if ($requests->total() > 0)
            <div
                class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-4 pt-2 text-xs text-slate-500">
                <div>
                    Menampilkan {{ $requests->firstItem() ?? 0 }}–{{ $requests->lastItem() ?? 0 }} dari
                    {{ $requests->total() }} pengajuan
                </div>
                <div>
                    {{ $requests->links('pagination.table') }}
                </div>
            </div>
        @endif
    </x-mary-card>

    @if (auth()->user()->isSchool())
        <x-mary-modal wire:model="confirmingDeleteDraft" title="Hapus Pengajuan" class="backdrop-blur"
            title-class="text-[#FF8040]">
            <div class="flex items-start gap-4">
                <div class="shrink-0 rounded-full bg-[#FF8040]/10 p-3 text-[#FF8040]">
                    <x-mary-icon name="o-trash" class="h-7 w-7" />
                </div>
                <div>
                    <p class="font-semibold text-black">
                        Hapus <span class="text-[#FF8040]">"{{ $targetDraftNumber }}"</span>?
                    </p>
                    <p class="mt-1 text-sm leading-relaxed text-gray-500">
                        Draf pengajuan dan rincian barangnya akan dihapus dari tampilan, tetapi tetap disimpan sebagai
                        riwayat dan tidak dapat dipulihkan langsung.
                    </p>
                </div>
            </div>
            <x-slot:actions>
                <x-mary-button label="Ya, Hapus" wire:click="deleteConfirmed" wire:loading.attr="disabled"
                    spinner="deleteConfirmed" class="border-none bg-[#FF8040] text-white" />
            </x-slot:actions>
        </x-mary-modal>
    @endif
</div>
