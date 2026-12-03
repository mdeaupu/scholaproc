<div class="space-y-6">
    {{-- Header Halaman --}}
    <x-mary-header :title="'Selamat datang, ' . auth()->user()->name" subtitle="Anda memiliki akses ke sistem sebagai Admin">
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

    {{-- 3 kartu headline --}}
    @php
        $headlines = [
            ['Menunggu Verifikasi', $pendingVerificationCount, 'o-shield-check', 'bg-amber-100 text-amber-600'],
            [
                'Negosiasi Menunggu Tanggapan',
                $pendingNegotiationCount,
                'o-arrows-right-left',
                'bg-violet-100 text-violet-600',
            ],
            ['Total Proses Aktif Berjalan', $totalActiveProcesses, 'o-cog-6-tooth', 'bg-[#0046FF]/10 text-[#0046FF]'],
        ];
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach ($headlines as [$hLabel, $hValue, $hIcon, $hTone])
            <div
                class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4 {{ $loop->last ? 'sm:col-span-2 xl:col-span-1' : '' }}">
                <span class="shrink-0 w-12 h-12 rounded-full flex items-center justify-center {{ $hTone }}">
                    <x-mary-icon :name="$hIcon" class="w-6 h-6" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm text-gray-500">{{ $hLabel }}</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                        {{ $hValue }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Perlu Ditindaklanjuti --}}
    @php
        $followUps = [
            ['Diproses', $processingCount, 'processing'],
            ['Diterima Sebagian', $partiallyReceivedCount, 'partially_received'],
            ['Diterima', $receivedCount, 'received'],
            ['Ditagih', $invoicedCount, 'invoiced'],
            ['Menunggu Pembayaran', $paymentPendingCount, 'payment_pending'],
            ['Bermasalah', $disputedCount, 'disputed'],
        ];
    @endphp

    <x-mary-card title="Perlu Ditindaklanjuti" separator shadow>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach ($followUps as [$fLabel, $fValue, $fStatus])
                <div
                    class="rounded-xl border border-gray-100 px-4 py-4 flex flex-col justify-between gap-3
                {{ \App\Models\ProcurementRequest::STATUS_PILL_CLASSES[$fStatus] ?? 'bg-gray-50 text-gray-600' }}">

                    <p class="text-xs font-semibold leading-relaxed">
                        {{ $fLabel }}
                    </p>

                    <p class="text-2xl font-extrabold leading-none tabular-nums">
                        {{ $fValue }}
                    </p>
                </div>
            @endforeach
        </div>
    </x-mary-card>

    {{-- Antrean Verifikasi & Negosiasi --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
        {{-- Antrean verifikasi --}}
        <x-mary-card title="Antrean Verifikasi Masuk" separator shadow>
            <div class="overflow-x-auto">
                <table class="table w-full">
                    <thead class="text-gray-500 text-xs">
                        <tr>
                            <th>No. Pengajuan</th>
                            <th>Asal Sekolah</th>
                            <th>Tanggal Masuk</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingVerifications as $request)
                            <tr class="hover:bg-slate-50">
                                <td class="font-mono text-sm font-semibold text-[#0046FF]">
                                    #{{ substr((string) $request->uuid, 0, 8) }}
                                </td>
                                <td>
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <span
                                            class="shrink-0 w-7 h-7 rounded-lg bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                                            <x-mary-icon name="o-building-library" class="w-4 h-4" />
                                        </span>
                                        <span class="text-sm font-semibold text-gray-900 truncate">
                                            {{ $request->school?->name ?? 'Sekolah Tidak Ditemukan' }}
                                        </span>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap text-sm text-gray-600">
                                    {{ $request->created_at->format('d M Y') }}
                                </td>
                                <td class="text-right">
                                    <button disabled class="btn btn-sm bg-[#0046FF] text-white border-none"
                                        title="Halaman verifikasi belum tersedia">
                                        Verifikasi
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-sm text-gray-400 py-8">
                                    Tarik napas! Tidak ada pengajuan yang menunggu verifikasi saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-mary-card>

        {{-- Negosiasi menunggu tanggapan --}}
        <x-mary-card title="Negosiasi Menunggu Tanggapan CV" separator shadow>
            <ul class="divide-y divide-gray-100">
                @forelse ($pendingNegotiations as $negotiation)
                    <li class="py-3 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <span
                                class="shrink-0 w-8 h-8 rounded-lg bg-violet-100 text-violet-600 flex items-center justify-center">
                                <x-mary-icon name="o-arrows-right-left" class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-900">
                                    #{{ substr((string) ($negotiation->procurementRequest?->uuid ?? ''), 0, 8) }}
                                    <span class="font-normal text-gray-500">
                                        &middot;
                                        {{ $negotiation->procurementRequest?->school?->name ?? 'Sekolah tidak diketahui' }}
                                    </span>
                                </p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Diajukan oleh {{ $negotiation->user?->name ?? 'Pengguna' }} &middot;
                                    Putaran {{ $negotiation->round_number }}
                                </p>
                            </div>
                        </div>
                        <x-mary-badge :value="'Rp ' . number_format((float) $negotiation->offered_price, 0, ',', '.')"
                            class="bg-amber-100 text-amber-700 border-none badge-sm font-semibold whitespace-nowrap" />
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-gray-400">
                        Tidak ada negosiasi yang menunggu tanggapan CV.
                    </li>
                @endforelse
            </ul>
        </x-mary-card>
    </div>
</div>
