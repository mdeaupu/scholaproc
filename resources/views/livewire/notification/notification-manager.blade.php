<div wire:poll.10s="pollNotifications" class="space-y-6">
    {{-- Banner Status Koneksi WhatsApp (WAHA) --}}
    @if ($waStatus === 'WORKING')
        <div class="alert alert-success text-sm rounded-2xl">
            <x-mary-icon name="o-check-circle" class="w-5 h-5" />
            <span>
                WhatsApp Terhubung
                @if ($waPhoneName)
                    — <strong>{{ $waPhoneName }}</strong>
                @endif
            </span>
        </div>
    @elseif ($waStatus === 'SCAN_QR_CODE')
        <div class="alert alert-warning text-sm rounded-2xl">
            <x-mary-icon name="o-qr-code" class="w-5 h-5" />
            <span>WhatsApp Menunggu Scan QR</span>
            @if (auth()->user()->isSuperAdmin())
                <a href="{{ route('whatsapp.session') }}" class="link link-primary ml-2" wire:navigate>Buka Halaman
                    Session</a>
            @endif
        </div>
    @elseif ($waStatus === 'STOPPED' || $waStatus === 'TIMEOUT')
        <div class="alert alert-error text-sm rounded-2xl">
            <x-mary-icon name="o-exclamation-triangle" class="w-5 h-5" />
            <span>WhatsApp Terputus. Notifikasi WhatsApp tidak dapat dikirim.</span>
            @if (auth()->user()->isSuperAdmin())
                <a href="{{ route('whatsapp.session') }}" class="link link-primary ml-2" wire:navigate>Buka Halaman
                    Session</a>
            @else
                <span class="ml-1">Hubungi superadmin untuk memulihkan koneksi.</span>
            @endif
        </div>
    @else
        <div class="alert alert-warning text-sm rounded-2xl">
            <x-mary-icon name="o-question-mark-circle" class="w-5 h-5" />
            <span>Status WhatsApp tidak diketahui. Pastikan WAHA server aktif.</span>
            @if (auth()->user()->isSuperAdmin())
                <a href="{{ route('whatsapp.session') }}" class="link link-primary ml-2" wire:navigate>Buka Halaman
                    Session</a>
            @endif
        </div>
    @endif

    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Notifikasi</h1>
            <p class="text-sm text-slate-500 mt-1">Riwayat notifikasi yang telah dikirim oleh sistem.</p>
        </div>

        <div class="flex items-center gap-2">
            <x-mary-button label="Kirim Semua Menunggu" icon="o-paper-airplane"
                class="btn-sm bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl shadow-xs"
                wire:click="sendAllPending" spinner="sendAllPending" />
        </div>
    </div>

    {{-- 4 Kartu Statistik KPI (Gaya Template: Ikon Pastel Bulat di Kiri + Angka & Persentase) --}}
    @php
        $totalNotif = (int) ($stats['total'] ?? 0);
        $sentNotif = (int) ($stats['sent'] ?? 0);
        $failedNotif = (int) ($stats['failed'] ?? 0);
        $pendingNotif = (int) ($stats['pending'] ?? 0);

        $sentPct = $totalNotif > 0 ? number_format(($sentNotif / $totalNotif) * 100, 1) : '0.0';
        $failedPct = $totalNotif > 0 ? number_format(($failedNotif / $totalNotif) * 100, 1) : '0.0';
        $pendingPct = $totalNotif > 0 ? number_format(($pendingNotif / $totalNotif) * 100, 1) : '0.0';
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- Kartu 1: Total Terkirim --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-blue-50 text-[#0046FF] flex items-center justify-center shrink-0">
                <x-mary-icon name="o-paper-airplane" class="w-6 h-6 -rotate-12" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500">Total Terkirim</p>
                <p class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">
                    {{ number_format($totalNotif, 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Kartu 2: Berhasil Terkirim --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 flex items-center gap-4">
            <div
                class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <x-mary-icon name="o-check-circle" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500">Berhasil Terkirim</p>
                <div class="flex items-center gap-2.5 mt-0.5">
                    <p class="text-2xl font-extrabold text-slate-900 tracking-tight">
                        {{ number_format($sentNotif, 0, ',', '.') }}
                    </p>
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600">
                        {{ $sentPct }}%
                    </span>
                </div>
            </div>
        </div>

        {{-- Kartu 3: Gagal Terkirim --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center shrink-0">
                <x-mary-icon name="o-x-circle" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500">Gagal Terkirim</p>
                <div class="flex items-center gap-2.5 mt-0.5">
                    <p class="text-2xl font-extrabold text-slate-900 tracking-tight">
                        {{ number_format($failedNotif, 0, ',', '.') }}
                    </p>
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-500">
                        {{ $failedPct }}%
                    </span>
                </div>
            </div>
        </div>

        {{-- Kartu 4: Menunggu --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <x-mary-icon name="o-clock" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500">Menunggu</p>
                <div class="flex items-center gap-2.5 mt-0.5">
                    <p class="text-2xl font-extrabold text-slate-900 tracking-tight">
                        {{ number_format($pendingNotif, 0, ',', '.') }}
                    </p>
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-600">
                        {{ $pendingPct }}%
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Bar Pencarian, Filter Status & Channel, serta Tombol Refresh --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            <div class="flex-1 min-w-0">
                <x-mary-input placeholder="Cari judul notifikasi atau penerima..." wire:model.live="search"
                    icon="o-magnifying-glass" class="input-sm bg-white text-slate-900 w-full" />
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                <select
                    class="select select-bordered select-sm bg-white text-slate-900 [color-scheme:light] [&>option]:bg-white [&>option]:text-slate-900 w-full sm:w-44"
                    wire:model.live="statusFilter">
                    <option value="all">Semua Status</option>
                    <option value="sent">Terkirim</option>
                    <option value="failed">Gagal</option>
                    <option value="pending">Menunggu</option>
                </select>

                <select
                    class="select select-bordered select-sm bg-white text-slate-900 [color-scheme:light] [&>option]:bg-white [&>option]:text-slate-900 w-full sm:w-44"
                    wire:model.live="channelFilter">
                    <option value="all">Semua Channel</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="email">Email</option>
                </select>

                <button type="button" wire:click="pollNotifications"
                    class="btn btn-sm h-9 px-4 bg-[#0046FF] hover:bg-[#0036CC] border-0 text-white font-semibold rounded-xl shadow-sm inline-flex items-center justify-center gap-2">
                    <x-mary-icon name="o-arrow-path" class="w-4 h-4" wire:loading.class="animate-spin"
                        wire:target="pollNotifications" />
                    <span>Refresh</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Tabel Daftar Notifikasi --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5">
        <h2 class="text-base sm:text-lg font-bold text-slate-900 mb-4">Daftar Notifikasi</h2>

        <div class="overflow-x-auto rounded-xl border border-slate-200/70">
            <table class="table table-sm">
                <thead class="bg-[#F4F7FE] text-slate-700 text-xs">
                    <tr>
                        <th class="w-14">No.</th>
                        <th>Judul Notifikasi</th>
                        <th>Kategori</th>
                        <th>Penerima</th>
                        <th>Status</th>
                        <th>Tanggal Dikirim</th>
                        <th>Waktu</th>
                        <th class="text-center w-16">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($notifications as $index => $notif)
                        @php
                            $rowNumber =
                                method_exists($notifications, 'firstItem') && $notifications->firstItem()
                                    ? $notifications->firstItem() + $index
                                    : $index + 1;
                            $displayDate = $notif->sent_at ?? $notif->created_at;
                        @endphp
                        <tr
                            class="{{ $notif->read_at === null ? 'bg-blue-50/30 hover:bg-blue-50/50' : 'hover:bg-slate-50/80' }}">
                            <td class="text-slate-600 font-medium">{{ $rowNumber }}</td>

                            <td>
                                <div class="flex items-start gap-2">
                                    @if ($notif->read_at === null)
                                        <span class="w-2 h-2 rounded-full bg-[#0046FF] mt-1.5 shrink-0"
                                            title="Belum dibaca"></span>
                                    @endif
                                    <div class="min-w-0">
                                        <button type="button" wire:click="showDetail({{ $notif->id }})"
                                            class="text-left text-sm font-medium text-slate-900 hover:text-[#0046FF] transition-colors line-clamp-1"
                                            title="Klik untuk melihat detail">
                                            {{ Str::limit($notif->message_content, 65) }}
                                        </button>
                                        @if ($notif->status === 'failed' && $notif->error_message)
                                            <p class="text-xs text-rose-500 mt-0.5 line-clamp-1"
                                                title="{{ $notif->error_message }}">
                                                {{ Str::limit($notif->error_message, 50) }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td>
                                @if ($notif->channel === 'whatsapp')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700">
                                        WhatsApp
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-blue-50 text-[#0046FF]">
                                        Email
                                    </span>
                                @endif
                            </td>

                            <td>
                                <span class="text-sm font-medium text-slate-800">{{ $notif->recipient }}</span>
                                @if ($notif->procurementRequest)
                                    <span class="block text-xs text-slate-400">Pengadaan
                                        #{{ $notif->procurement_request_id }}</span>
                                @endif
                            </td>

                            <td>
                                @if ($notif->status === 'sent')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Terkirim
                                    </span>
                                @elseif ($notif->status === 'failed')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Gagal
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-600">
                                        <x-mary-icon name="o-clock" class="w-3.5 h-3.5" />
                                        Menunggu
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap text-sm text-slate-700">
                                {{ $displayDate->translatedFormat('d M Y') }}
                            </td>

                            <td class="whitespace-nowrap text-sm text-slate-600">
                                {{ $displayDate->format('H:i') }}
                            </td>

                            <td class="text-center">
                                <x-mary-dropdown right>
                                    <x-slot:trigger>
                                        <button type="button"
                                            class="btn btn-ghost btn-xs btn-square text-slate-500 hover:text-slate-900"
                                            title="Aksi">
                                            <x-mary-icon name="o-ellipsis-vertical" class="w-4 h-4" />
                                        </button>
                                    </x-slot:trigger>

                                    <li>
                                        <button type="button" wire:click="showDetail({{ $notif->id }})"
                                            class="flex items-center gap-2 text-xs font-medium text-slate-700">
                                            <x-mary-icon name="o-document-text" class="w-4 h-4 text-slate-500" />
                                            <span>Detail Notifikasi</span>
                                        </button>
                                    </li>

                                    <li>
                                        <button type="button" wire:click="toggleRead({{ $notif->id }})"
                                            class="flex items-center gap-2 text-xs font-medium text-slate-700">
                                            <x-mary-icon name="{{ $notif->isRead() ? 'o-eye-slash' : 'o-eye' }}"
                                                class="w-4 h-4 {{ $notif->isRead() ? 'text-slate-400' : 'text-amber-600' }}" />
                                            <span>{{ $notif->isRead() ? 'Tandai Belum Dibaca' : 'Tandai Sudah Dibaca' }}</span>
                                        </button>
                                    </li>

                                    @if ($notif->status !== 'sent')
                                        <li>
                                            <button type="button" wire:click="resend({{ $notif->id }})"
                                                class="flex items-center gap-2 text-xs font-medium text-[#0046FF]">
                                                <x-mary-icon name="o-arrow-path" class="w-4 h-4" />
                                                <span>Kirim Ulang</span>
                                            </button>
                                        </li>
                                    @endif

                                    <li>
                                        <button type="button" wire:click="openDeleteModal({{ $notif->id }})"
                                            class="flex items-center gap-2 text-xs font-medium text-rose-600">
                                            <x-mary-icon name="o-trash" class="w-4 h-4" />
                                            <span>Hapus</span>
                                        </button>
                                    </li>
                                </x-mary-dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-slate-400 py-8">
                                Tidak ada data notifikasi yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer Paginasi --}}
        @if (method_exists($notifications, 'total'))
            <div
                class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-4 pt-2 text-xs text-slate-500">
                <div>
                    Menampilkan {{ $notifications->firstItem() ?? 0 }}–{{ $notifications->lastItem() ?? 0 }} dari
                    {{ $notifications->total() }} data
                </div>
                <div>
                    {{ $notifications->links() }}
                </div>
            </div>
        @endif
    </div>

    {{-- Modal Konfirmasi Hapus --}}
    <x-mary-modal wire:model="showDeleteModal" title="Hapus Notifikasi">
        <p>Apakah Anda yakin ingin menghapus notifikasi ini?</p>
        <x-slot:actions>
            <x-mary-button label="Batal" @click="$wire.showDeleteModal = false" />
            <x-mary-button label="Hapus" class="bg-error text-white" wire:click="confirmDelete"
                spinner="confirmDelete" />
        </x-slot:actions>
    </x-mary-modal>

    {{-- Modal Detail Notifikasi --}}
    <x-mary-modal wire:model="showDetailModal" title="Detail Notifikasi">
        @if ($detailNotification)
            <div class="space-y-4">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-medium text-gray-500 w-24">Channel</span>
                    @if ($detailNotification->channel === 'whatsapp')
                        <span class="badge badge-success badge-sm gap-1">
                            <x-mary-icon name="o-chat-bubble-left" class="w-3 h-3" />
                            WhatsApp
                        </span>
                    @else
                        <span class="badge badge-info badge-sm gap-1">
                            <x-mary-icon name="o-envelope" class="w-3 h-3" />
                            Email
                        </span>
                    @endif
                </div>

                <div class="flex items-start gap-2">
                    <span class="text-sm font-medium text-gray-500 w-24">Penerima</span>
                    <span class="text-sm">{{ $detailNotification->recipient }}</span>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-sm font-medium text-gray-500 w-24">Status</span>
                    @if ($detailNotification->status === 'pending')
                        <span class="badge badge-warning badge-sm gap-1">
                            <span class="loading loading-spinner loading-xs"></span>
                            Menunggu
                        </span>
                    @elseif ($detailNotification->status === 'sent')
                        <span class="badge badge-success badge-sm">Terkirim</span>
                    @else
                        <span class="badge badge-error badge-sm">Gagal</span>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-sm font-medium text-gray-500 w-24">Waktu</span>
                    <span class="text-sm">{{ $detailNotification->created_at->format('d M Y H:i:s') }}</span>
                </div>

                @if ($detailNotification->sent_at)
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-medium text-gray-500 w-24">Dikirim</span>
                        <span class="text-sm">{{ $detailNotification->sent_at->format('d M Y H:i:s') }}</span>
                    </div>
                @endif

                @if ($detailNotification->triggeredBy)
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-medium text-gray-500 w-24">Ditambah oleh</span>
                        <span class="text-sm">{{ $detailNotification->triggeredBy->name }}</span>
                    </div>
                @endif

                @if ($detailNotification->procurementRequest)
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-medium text-gray-500 w-24">Pengadaan</span>
                        <a href="{{ route('procurement.show', $detailNotification->procurement_request_id) }}"
                            class="text-sm text-blue-600 hover:underline" wire:navigate>
                            #{{ $detailNotification->procurement_request_id }}
                        </a>
                    </div>
                @endif

                <div class="mt-4">
                    <span class="text-sm font-medium text-gray-500 block mb-2">Pesan</span>
                    <div class="bg-gray-50 rounded-lg p-4 text-sm whitespace-pre-wrap">
                        {{ $detailNotification->message_content }}</div>
                </div>

                @if ($detailNotification->error_message)
                    <div class="mt-4">
                        <span class="text-sm font-medium text-red-500 block mb-2">Error</span>
                        <div class="bg-red-50 rounded-lg p-4 text-sm text-red-600">
                            {{ $detailNotification->error_message }}</div>
                    </div>
                @endif
            </div>
        @endif

        <x-slot:actions>
            <x-mary-button label="Tutup" @click="$wire.showDetailModal = false" />
        </x-slot:actions>
    </x-mary-modal>
</div>
