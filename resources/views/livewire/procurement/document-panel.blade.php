<div x-data="{
    rowDownX: 0,
    rowDownY: 0,
    previewOpen: false,
    previewLoading: false,
    previewUrl: '',
    downloadUrl: '',
    previewTitle: '',
    init() {
        this.$watch('previewOpen', value => {
            if (value) {
                document.body.classList.add('overflow-hidden');
            } else {
                document.body.classList.remove('overflow-hidden');
            }
        });
    },
    handleRowClick(event) {
        var target = event.target;
        var row = event.currentTarget;
        var isInteractive = target ? target.closest('a, button, input, select, textarea, label, [data-no-row-click]') : null;
        var isDragged = Math.hypot(event.clientX - this.rowDownX, event.clientY - this.rowDownY) > 5;
        var hasSelection = (window.getSelection ? (window.getSelection().toString() || '').trim() : '').length > 0;
        if (isInteractive || isDragged || hasSelection) {
            return;
        }
        this.openPreview(
            row.dataset.previewUrl,
            row.dataset.downloadUrl,
            row.dataset.docTitle
        );
    },
    openPreview(url, downloadUrl, title) {
        this.previewUrl = url;
        this.downloadUrl = downloadUrl;
        this.previewTitle = title;
        this.previewLoading = true;
        this.previewOpen = true;
        setTimeout(() => {
            if (this.previewLoading) {
                this.previewLoading = false;
            }
        }, 10000);
    },
    closePreview() {
        this.previewOpen = false;
        this.previewUrl = '';
        this.downloadUrl = '';
        this.previewTitle = '';
        this.previewLoading = false;
    }
}"
     @mousedown="rowDownX = $event.clientX; rowDownY = $event.clientY">

    <p class="mt-1 text-xs text-slate-500">Klik baris dokumen yang tersedia untuk melihat pratinjau.</p>

    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Dokumen Terkait</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Berikut adalah dokumen yang tersedia dan dapat diunduh sesuai tahapan pengajuan.
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-700">
                <x-mary-icon name="o-information-circle" class="h-4 w-4 shrink-0" />
                <span>Dokumen akan muncul sesuai dengan status transaksi.</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-y border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                        <th scope="col" class="px-3 py-3">No</th>
                        <th scope="col" class="px-3 py-3">Nama Dokumen</th>
                        <th scope="col" class="px-3 py-3">Deskripsi</th>
                        <th scope="col" class="px-3 py-3">Tipe</th>
                        <th scope="col" class="px-3 py-3">Status</th>
                        <th scope="col" class="px-3 py-3">Tanggal Dibuat</th>
                        <th scope="col" class="px-3 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($documents as $index => $row)
                        <tr wire:key="procurement-document-{{ $row['type'] }}"
                            @if ($row['available'])
                                @click="handleRowClick($event)"
                                class="cursor-pointer hover:bg-slate-50/60 transition-colors"
                                title="Klik untuk pratinjau dokumen"
                                data-preview-url="{{ route('procurement.documents.preview', [$procurementRequest, $row['document']], false) }}"
                                data-download-url="{{ route('procurement.documents.download', [$procurementRequest, $row['document']], false) }}"
                                data-doc-title="{{ $row['name'] }}"
                            @endif
                            class="text-slate-700">
                            <td class="whitespace-nowrap px-3 py-3"><span class="select-text">{{ $index + 1 }}</span></td>
                            <td class="min-w-48 px-3 py-3 font-medium text-slate-900"><span class="select-text">{{ $row['name'] }}</span></td>
                            <td class="min-w-64 px-3 py-3"><span class="select-text">{{ $row['description'] }}</span></td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                    PDF
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">
                                @if ($row['available'])
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                        Tersedia
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800">
                                        Belum Tersedia
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3"><span class="select-text">{{ $row['document']?->created_at?->format('d M Y H:i') ?? '-' }}</span></td>
                            <td class="whitespace-nowrap px-3 py-3">
                                @if ($row['available'])
                                    <a href="{{ route('procurement.documents.download', [$procurementRequest, $row['document']]) }}"
                                        data-no-row-click
                                        @click.stop
                                        class="inline-flex items-center gap-2 rounded-md border border-blue-300 px-3 py-2 text-xs font-medium text-blue-700 transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1">
                                        <x-mary-icon name="o-arrow-down-tray" class="h-4 w-4" />
                                        Unduh
                                    </a>
                                @else
                                    <button type="button" disabled
                                        class="inline-flex cursor-not-allowed items-center gap-2 rounded-md border border-slate-200 px-3 py-2 text-xs font-medium text-slate-400">
                                        <x-mary-icon name="o-arrow-down-tray" class="h-4 w-4" />
                                        Belum Tersedia
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($voidedDocuments->isNotEmpty())
    <section class="mt-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h3 class="mb-3 text-sm font-bold text-slate-900">Riwayat Dokumen Dibatalkan (Void)</h3>
        <ul class="space-y-2 text-sm text-slate-700">
            @foreach ($voidedDocuments as $voided)
                <li class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2">
                    <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700">Dibatalkan (Void)</span>
                    <span class="ml-2 font-medium">{{ $voided->document_number ?? $voided->document_type }}</span>
                    <span class="ml-2 text-xs text-slate-500">{{ $voided->voided_at?->format('d M Y H:i') }}</span>
                    @if ($voided->void_reason)
                        <div class="mt-1 text-xs text-slate-600">Alasan: {{ $voided->void_reason }}</div>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
    @endif

    <!-- Modal teleported to body: single root element inside <template x-teleport="body"> -->
    <template x-teleport="body">
        <div
            x-show="previewOpen"
            x-cloak
            style="display: none;"
            class="fixed inset-0 z-[9999] flex items-center justify-center p-4 sm:p-6"
            @keydown.escape.window="closePreview"
        >
            <!-- Backdrop: closes modal when clicked outside panel -->
            <div
                class="absolute inset-0 bg-black/60 backdrop-blur-sm"
                @click="closePreview"
            ></div>

            <!-- Panel Modal (no x-show / x-cloak / style="display: none;") -->
            <div
                class="relative z-10 flex h-[85vh] sm:h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl border border-slate-200"
                @click.stop
            >
                <!-- Header: always visible, never covered by loading overlay -->
                <div class="p-4 border-b flex justify-between items-center shrink-0 bg-white">
                    <h3 class="font-semibold text-slate-900 truncate" x-text="previewTitle || 'Pratinjau Dokumen'">Pratinjau Dokumen</h3>
                    <button type="button" @click="closePreview"
                        class="cursor-pointer text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-full p-1 transition-colors" aria-label="Tutup pratinjau">
                        <x-mary-icon name="o-x-circle" class="h-5 w-5" />
                    </button>
                </div>

                <!-- Body: iframe area only -->
                <div class="flex-1 min-h-0 bg-gray-50 relative overflow-hidden">
                    <!-- Loading overlay covers only the iframe area, never the header -->
                    <div x-show="previewLoading"
                        class="absolute inset-0 z-20 flex flex-col items-center justify-center bg-white/90 backdrop-blur-sm">
                        <div class="h-8 w-8 rounded-full border-b-3 border-blue-600 animate-spin"></div>
                        <span class="mt-2 text-sm text-slate-500">Memuat pratinjau…</span>
                    </div>

                    <!-- Iframe: recreated cleanly via x-if each open; destroyed on close -->
                    <template x-if="previewOpen && previewUrl">
                        <iframe :src="previewUrl"
                            @load="previewLoading = false"
                            title="Pratinjau Dokumen PDF"
                            class="w-full h-full border-0 bg-white"></iframe>
                    </template>

                    <!-- Fallback: only when previewUrl is empty and not loading -->
                    <div x-show="!previewLoading && !previewUrl"
                        class="h-full flex flex-col items-center justify-center text-slate-500 px-6">
                        <p class="mb-3">Pratinjau tidak tersedia.</p>
                        <a :href="downloadUrl" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded-md border border-blue-300 px-3 py-2 text-xs font-medium text-blue-700 hover:bg-blue-50">
                            <x-mary-icon name="o-arrow-right-circle" class="h-4 w-4" />
                            Buka di tab baru
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
