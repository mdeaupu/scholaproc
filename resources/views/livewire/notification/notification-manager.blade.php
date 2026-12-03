<div wire:poll.10s="pollNotifications" class="space-y-6">
    {{-- Banner Status Koneksi WhatsApp (WAHA): disembunyikan saat sesi sudah terhubung --}}
    @if ($waStatus !== 'WORKING')
        @php
            $waBanner = match ($waStatus) {
                'SCAN_QR_CODE' => [
                    'icon' => 'o-qr-code',
                    'box' => 'border-amber-200 bg-amber-50',
                    'iconBox' => 'bg-amber-100 text-amber-600',
                    'title' => 'WhatsApp menunggu scan QR',
                    'desc' => 'Pindai kode QR pada halaman session agar notifikasi WhatsApp dapat dikirim.',
                ],
                'STOPPED', 'TIMEOUT' => [
                    'icon' => 'o-exclamation-triangle',
                    'box' => 'border-red-200 bg-red-50',
                    'iconBox' => 'bg-red-100 text-red-500',
                    'title' => 'WhatsApp terputus',
                    'desc' => 'Notifikasi WhatsApp tidak dapat dikirim sampai koneksi dipulihkan.',
                ],
                default => [
                    'icon' => 'o-question-mark-circle',
                    'box' => 'border-gray-200 bg-gray-50',
                    'iconBox' => 'bg-gray-200 text-gray-500',
                    'title' => 'Status WhatsApp tidak diketahui',
                    'desc' => 'Pastikan server WAHA aktif, lalu klik Refresh untuk memeriksa ulang.',
                ],
            };
            $isSuperAdmin = auth()->user()->isSuperAdmin();
        @endphp

        <div class="flex flex-col sm:flex-row sm:items-center gap-4 rounded-xl border p-4 {{ $waBanner['box'] }}">
            <span class="shrink-0 w-10 h-10 rounded-full flex items-center justify-center {{ $waBanner['iconBox'] }}">
                <x-mary-icon :name="$waBanner['icon']" class="w-5 h-5" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-gray-900">{{ $waBanner['title'] }}</p>
                <p class="text-xs text-gray-600 mt-0.5">
                    {{ $waBanner['desc'] }}
                    @if (!$isSuperAdmin && in_array($waStatus, ['STOPPED', 'TIMEOUT'], true))
                        Hubungi superadmin untuk memulihkan koneksi.
                    @endif
                </p>
            </div>
        </div>
    @endif

    {{-- Header Halaman --}}
    <x-mary-header title="Notifikasi" subtitle="Riwayat notifikasi yang telah dikirim oleh sistem." />

    {{-- Kartu Informasi --}}
    @php
        $totalNotif = (int) ($stats['total'] ?? 0);
        $sentNotif = (int) ($stats['sent'] ?? 0);
        $failedNotif = (int) ($stats['failed'] ?? 0);
        $pendingNotif = (int) ($stats['pending'] ?? 0);

        $percent = fn(int $count): string => number_format(
            $totalNotif > 0 ? ($count * 100) / $totalNotif : 0,
            1,
            ',',
            '.',
        );
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span
                class="shrink-0 w-12 h-12 rounded-full bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                <x-mary-icon name="o-bell" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Total Notifikasi</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                    {{ number_format($totalNotif, 0, ',', '.') }}</p>
                <p class="text-xs text-gray-400 mt-1">WhatsApp dan Email</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
                <x-mary-icon name="o-check-circle" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Berhasil Terkirim</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                    {{ number_format($sentNotif, 0, ',', '.') }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $percent($sentNotif) }}% dari total</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-red-100 text-red-500 flex items-center justify-center">
                <x-mary-icon name="o-x-circle" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Gagal Terkirim</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                    {{ number_format($failedNotif, 0, ',', '.') }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $percent($failedNotif) }}% dari total</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center">
                <x-mary-icon name="o-clock" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Menunggu</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                    {{ number_format($pendingNotif, 0, ',', '.') }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $percent($pendingNotif) }}% dari total</p>
            </div>
        </div>
    </div>

    {{-- Pencarian & Filter --}}
    <x-mary-card shadow>
        <div class="flex flex-wrap items-center gap-3">
            <x-mary-input placeholder="Cari pesan atau penerima..." wire:model.live.debounce.300ms="search"
                icon="o-magnifying-glass" class="w-full sm:w-72 lg:w-80" />
            <x-mary-select wire:model.live="statusFilter" :options="[
                ['id' => 'all', 'name' => 'Semua Status'],
                ['id' => 'sent', 'name' => 'Terkirim'],
                ['id' => 'failed', 'name' => 'Gagal'],
                ['id' => 'pending', 'name' => 'Menunggu'],
            ]" class="w-40" />
            <x-mary-select wire:model.live="channelFilter" :options="[
                ['id' => 'all', 'name' => 'Semua Channel'],
                ['id' => 'whatsapp', 'name' => 'WhatsApp'],
                ['id' => 'email', 'name' => 'Email'],
            ]" class="w-40" />
            <div class="flex flex-wrap items-center gap-3 ml-auto">
                <x-mary-button label="Kirim Semua Menunggu" icon="o-paper-airplane" wire:click="sendAllPending"
                    spinner="sendAllPending"
                    class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200" />
                <x-mary-button label="Refresh" icon="o-arrow-path" wire:click="pollNotifications"
                    spinner="pollNotifications" class="bg-[#0046FF] hover:bg-[#0046FF]/90 text-white border-none" />
            </div>
        </div>
    </x-mary-card>

    {{-- Tabel Daftar Notifikasi --}}
    <x-mary-card title="Daftar Notifikasi" separator shadow>
        <x-mary-table :headers="$headers" :rows="$notifications" :sort-by="$sortBy" container-class="overflow-visible"
            class="table-fixed w-full" :no-hover="true" :row-decoration="['bg-blue-50/30' => fn($notif) => $notif->read_at === null, 'hover:bg-slate-50' => fn() => true]"
            @row-click="$wire.showDetail($event.detail.id)">
            @scope('cell_id', $notif)
                <span class="text-sm text-gray-400">{{ $notif->row_no }}</span>
            @endscope
            @scope('cell_message_content', $notif)
                <div class="flex items-start gap-2.5 min-w-0">
                    <span
                        class="shrink-0 w-7 h-7 rounded-lg bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                        <x-mary-icon
                            name="{{ $notif->channel === 'whatsapp' ? 'o-chat-bubble-left-right' : 'o-envelope' }}"
                            class="w-4 h-4" />
                    </span>
                    <div class="min-w-0">
                        <button type="button" wire:click="showDetail({{ $notif->id }})" @click.stop
                            class="flex items-center gap-2 max-w-full text-left text-sm text-gray-900 hover:text-[#0046FF] transition-colors {{ $notif->read_at === null ? 'font-semibold' : 'font-medium' }}"
                            title="Klik untuk melihat detail">
                            @if ($notif->read_at === null)
                                <span class="w-2 h-2 rounded-full bg-[#0046FF] shrink-0" title="Belum dibaca"></span>
                            @endif
                            <span class="truncate">{{ Str::limit($notif->message_content, 65) }}</span>
                        </button>
                        @if ($notif->status === 'failed' && $notif->error_message)
                            <p class="text-xs text-red-500 mt-0.5 truncate" title="{{ $notif->error_message }}">
                                {{ Str::limit($notif->error_message, 50) }}
                            </p>
                        @endif
                    </div>
                </div>
            @endscope
            @scope('cell_channel', $notif)
                @if ($notif->channel === 'whatsapp')
                    <x-mary-badge value="WhatsApp" class="bg-green-100 text-green-700 border-none badge-sm font-semibold" />
                @else
                    <x-mary-badge value="Email" class="bg-blue-100 text-blue-700 border-none badge-sm font-semibold" />
                @endif
            @endscope
            @scope('cell_recipient', $notif)
                <span class="block truncate text-sm font-medium text-gray-800"
                    title="{{ $notif->recipient }}">{{ $notif->recipient }}</span>
                @if ($notif->procurementRequest)
                    <span class="block text-xs text-gray-400">Pengadaan
                        #{{ $notif->procurement_request_id }}</span>
                @endif
            @endscope
            @scope('cell_status', $notif)
                @if ($notif->status === 'sent')
                    <x-mary-badge value="Terkirim" class="bg-green-100 text-green-700 border-none badge-sm font-semibold" />
                @elseif ($notif->status === 'failed')
                    <x-mary-badge value="Gagal" class="bg-red-100 text-red-600 border-none badge-sm font-semibold" />
                @else
                    <x-mary-badge value="Menunggu" class="bg-amber-100 text-amber-700 border-none badge-sm font-semibold" />
                @endif
            @endscope
            @scope('cell_created_at', $notif)
                @php
                    $displayDate = $notif->sent_at ?? $notif->created_at;
                @endphp
                <span class="text-sm text-gray-600 whitespace-nowrap">
                    {{ $displayDate->translatedFormat('d M Y') }} · {{ $displayDate->format('H:i') }}
                </span>
            @endscope
            @scope('cell_actions', $notif)
                <div class="flex items-center justify-end gap-1.5">
                    @if ($notif->status !== 'sent')
                        <x-mary-button icon="o-arrow-path" title="Kirim Ulang" wire:click="resend({{ $notif->id }})"
                            class="btn-ghost btn-sm btn-square text-[#0046FF] hover:bg-blue-50" @click.stop />
                    @endif
                    <x-mary-button icon="o-trash" title="Hapus" wire:click="openDeleteModal({{ $notif->id }})"
                        class="btn-ghost btn-sm btn-square text-red-500 hover:bg-red-50" @click.stop />
                </div>
            @endscope
        </x-mary-table>

        @if (method_exists($notifications, 'total') && $notifications->total() > 0)
            <div>{{ $notifications->links('pagination.table') }}</div>
        @endif
    </x-mary-card>

    {{-- Modal Konfirmasi Hapus --}}
    <x-mary-modal wire:model="showDeleteModal" title="Hapus Notifikasi" class="backdrop-blur"
        title-class="text-[#FF8040]">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-[#FF8040]/10 text-[#FF8040] rounded-full shrink-0">
                <x-mary-icon name="o-trash" class="w-7 h-7" />
            </div>
            <div>
                <p class="font-semibold text-black">Hapus notifikasi ini?</p>
                <p class="text-sm text-gray-500 mt-1 leading-relaxed">Apakah Anda yakin ingin menghapus notifikasi ini?</p>
            </div>
        </div>
        <x-slot:actions>
            <x-mary-button label="Hapus" class="bg-[#FF8040] text-white border-none" wire:click="confirmDelete"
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
