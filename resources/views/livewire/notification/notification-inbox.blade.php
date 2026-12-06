<div class="space-y-6">
    {{-- Header Halaman --}}
    <x-mary-header title="Notifikasi" subtitle="Notifikasi terkait pengadaan sekolah anda.">
        <x-slot:actions>
            @if ($unreadCount > 0)
                <span
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#0046FF]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#0046FF]"></span>
                    {{ $unreadCount }} Belum Dibaca
                </span>
            @endif
        </x-slot:actions>
    </x-mary-header>

    {{-- Pencarian & Filter --}}
    <x-mary-card shadow>
        <div class="flex flex-wrap items-center gap-3">
            <x-mary-input placeholder="Cari notifikasi..." wire:model.live.debounce.300ms="search"
                icon="o-magnifying-glass" class="w-full sm:w-72 lg:w-80" />
            <x-mary-select wire:model.live="channelFilter" :options="[
                ['id' => 'all', 'name' => 'Semua Channel'],
                ['id' => 'in_app', 'name' => 'In-App'],
                ['id' => 'whatsapp', 'name' => 'WhatsApp'],
                ['id' => 'email', 'name' => 'Email'],
            ]" class="w-40" />
            <x-mary-button label="Refresh" icon="o-arrow-path" wire:click="$refresh" spinner="$refresh"
                class="bg-[#0046FF] hover:bg-[#0046FF]/90 text-white border-none ml-auto" />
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
                @php
                    $channelIcon = $notif->channel === 'whatsapp' ? 'o-chat-bubble-left-right' : ($notif->channel === 'in_app' ? 'o-bell' : 'o-envelope');
                @endphp
                <div class="flex items-start gap-2.5 min-w-0">
                    <span
                        class="shrink-0 w-7 h-7 rounded-lg bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                        <x-mary-icon name="{{ $channelIcon }}"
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
                @elseif ($notif->channel === 'in_app')
                    <x-mary-badge value="In-App" class="bg-blue-100 text-blue-700 border-none badge-sm font-semibold" />
                @else
                    <x-mary-badge value="Email" class="bg-blue-100 text-blue-700 border-none badge-sm font-semibold" />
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
                <span class="text-sm text-gray-600 whitespace-nowrap">
                    {{ $notif->created_at->translatedFormat('d M Y') }} · {{ $notif->created_at->format('H:i') }}
                </span>
            @endscope
        </x-mary-table>

        @if (method_exists($notifications, 'total') && $notifications->total() > 0)
            <div>{{ $notifications->links('pagination.table') }}</div>
        @endif
    </x-mary-card>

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
                    @elseif ($detailNotification->channel === 'in_app')
                        <span class="badge badge-info badge-sm gap-1">
                            <x-mary-icon name="o-bell" class="w-3 h-3" />
                            In-App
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
