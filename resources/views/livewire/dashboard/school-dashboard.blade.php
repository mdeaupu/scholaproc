<div class="space-y-6">
    {{-- Header Halaman --}}
    <x-mary-header :title="'Selamat datang, ' . $schoolName" subtitle="Berikut adalah ringkasan pengadaan barang di sekolah Anda.">
        <x-slot:actions>
            <span class="inline-flex items-center gap-2 text-sm text-gray-500">
                <x-mary-icon name="o-calendar-days" class="w-4 h-4 text-[#0046FF]" />
                {{ $todayLabel }}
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
            ['Menunggu Keputusan Sekolah', $pendingNegotiationCount, 'o-hand-raised', 'bg-violet-100 text-violet-600'],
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
                    <p class="text-xs text-gray-400 mt-1">dari total {{ $totalRequests }}</p>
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
            <div class="flex flex-wrap items-center gap-5">
                <div class="relative w-40 h-40 shrink-0">
                    <x-mary-chart wire:model="categoryChart" class="h-40 w-40" />
                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                        <span class="text-2xl font-extrabold text-gray-900">{{ $categoryGrandTotal }}</span>
                        <span class="text-xs text-gray-400">Pengajuan</span>
                    </div>
                </div>
                <ul class="flex-1 space-y-2.5 min-w-0">
                    @forelse ($categoryBreakdown as $index => $category)
                        <li class="flex items-center gap-2 text-sm">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                style="background-color: {{ $categoryColors[$index] ?? '#94A3B8' }}"></span>
                            <span class="text-gray-700 truncate">{{ $category['name'] }}</span>
                            <span class="ms-auto font-semibold text-gray-900">{{ $category['count'] }}</span>
                            <span class="text-gray-400 w-12 text-right">{{ $category['percentage'] }}%</span>
                        </li>
                    @empty
                        <li class="text-sm text-gray-400">Belum ada data kategori.</li>
                    @endforelse
                </ul>
            </div>
        </x-mary-card>
    </div>

    {{-- Pengajuan terbaru --}}
    <x-mary-card title="Pengajuan Terbaru" separator shadow>
        <div class="overflow-x-auto">
            <table class="table w-full">
                <thead class="text-gray-500 text-xs">
                    <tr>
                        <th>No. Pengajuan</th>
                        <th>Tanggal</th>
                        <th>Kategori Paket</th>
                        <th>Status</th>
                        <th>Total Estimasi</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentRequests as $request)
                        <tr class="hover:bg-slate-50">
                            <td class="font-mono text-sm font-semibold text-[#0046FF]">
                                #{{ substr((string) $request->uuid, 0, 8) }}
                            </td>
                            <td class="whitespace-nowrap text-sm text-gray-600">
                                {{ $request->created_at->copy()->locale('id')->isoFormat('D MMM YYYY') }}
                            </td>
                            <td class="text-sm text-gray-600">{{ $request->packageCategory?->name ?? '-' }}</td>
                            <td>
                                <x-mary-badge :value="$request->status_label"
                                    class="{{ $request->status_pill_class }} border-none badge-sm font-semibold" />
                            </td>
                            <td class="whitespace-nowrap text-sm font-semibold text-gray-900">
                                Rp {{ number_format($request->total_estimated_amount, 0, ',', '.') }}
                            </td>
                            <td class="text-right">
                                <button disabled class="btn btn-sm bg-[#0046FF] text-white border-none"
                                    title="Halaman detail pengajuan belum tersedia">
                                    Lihat
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-sm text-gray-400 py-8">
                                Belum ada riwayat pengajuan barang. Mulai lengkapi infrastruktur sekolah Anda!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-mary-card>

    {{-- Negosiasi menunggu keputusan & langkah selanjutnya --}}
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
        <x-mary-card title="Negosiasi Harga yang Menunggu Keputusan Anda" separator shadow class="lg:col-span-3">
            <div class="overflow-x-auto">
                <table class="table w-full">
                    <thead class="text-gray-500 text-xs">
                        <tr>
                            <th>No. Pengajuan</th>
                            <th>Nama Barang</th>
                            <th>Anak Perusahaan (diwakili Admin Pusat)</th>
                            <th>Harga Negosiasi Terakhir</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingNegotiationItems as $negotiation)
                            <tr class="hover:bg-slate-50">
                                <td class="font-mono text-sm font-semibold text-[#0046FF]">
                                    #{{ substr((string) ($negotiation->procurementRequest?->uuid ?? ''), 0, 8) }}
                                </td>
                                <td class="text-sm text-gray-700">
                                    {{ $negotiation->procurementRequestItem?->item_name ?? '-' }}
                                </td>
                                <td class="text-sm text-gray-600">
                                    {{ $negotiation->procurementRequest?->subsidiary?->name ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap text-sm font-semibold text-gray-900">
                                    Rp {{ number_format((float) $negotiation->offered_price, 0, ',', '.') }}
                                </td>
                                <td class="text-right">
                                    <button disabled class="btn btn-sm bg-[#0046FF] text-white border-none"
                                        title="Halaman negosiasi belum tersedia">
                                        Lihat & Tanggapi
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-sm text-gray-400 py-8">
                                    Tidak ada negosiasi yang menunggu keputusan Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-mary-card>

        <x-mary-card shadow class="lg:col-span-2">
            <div class="flex items-start gap-4">
                <span
                    class="shrink-0 w-12 h-12 rounded-full bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                    <x-mary-icon name="o-light-bulb" class="w-6 h-6" />
                </span>
                <div class="min-w-0">
                    <h2 class="font-bold text-gray-900">Langkah Selanjutnya</h2>
                    @if ($pendingNegotiationCount > 0)
                        <p class="text-sm text-gray-600 mt-1 leading-relaxed">
                            Terdapat {{ $pendingNegotiationCount }} pengajuan yang menunggu keputusan Anda
                            (terima/tolak hasil negosiasi harga).
                        </p>
                        <button disabled class="btn bg-[#0046FF] text-white border-none mt-4"
                            title="Halaman pengajuan belum tersedia">
                            Lihat Pengajuan
                        </button>
                    @else
                        <p class="text-sm text-gray-600 mt-1 leading-relaxed">
                            Semua negosiasi harga sudah Anda putuskan. Pengajuan yang telah disepakati akan
                            diproses oleh Admin Pusat.
                        </p>
                    @endif
                </div>
            </div>
        </x-mary-card>
    </div>

    {{-- Dokumen terbaru & menunggu pembayaran --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <x-mary-card title="Dokumen Terbaru" separator shadow class="lg:col-span-2">
            <ul class="divide-y divide-gray-100">
                @forelse ($recentDocuments as $document)
                    <li class="py-3 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <span
                                class="shrink-0 w-8 h-8 rounded-lg bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                                <x-mary-icon name="o-document-text" class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ ucfirst(str_replace('_', ' ', (string) $document->document_type)) }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    Pengajuan
                                    #{{ substr((string) ($document->procurementRequest?->uuid ?? ''), 0, 8) }}
                                </p>
                            </div>
                        </div>
                        <span class="text-xs text-gray-400 whitespace-nowrap">
                            {{ $document->generated_at?->format('d M Y') }}
                        </span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-gray-400">
                        Belum ada dokumen yang diterbitkan.
                    </li>
                @endforelse
            </ul>
        </x-mary-card>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center">
                <x-mary-icon name="o-credit-card" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Menunggu Pembayaran</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                    {{ $paymentPendingCount }}</p>
                <p class="text-xs text-gray-400 mt-1">pengajuan sedang menunggu pembayaran</p>
            </div>
        </div>
    </div>
</div>
