<div class="space-y-6">
    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Notifikasi Saya</h1>
            <p class="text-sm text-slate-500 mt-1">Notifikasi terkait pengadaan sekolah Anda.</p>
        </div>

        @if ($unreadCount > 0)
            <div class="flex items-center gap-2">
                <span
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#0046FF]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#0046FF]"></span>
                    {{ $unreadCount }} Belum Dibaca
                </span>
            </div>
        @endif
    </div>

    {{-- Bar Pencarian, Filter Channel, serta Tombol Refresh --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            <div class="flex-1 min-w-0">
                <x-mary-input placeholder="Cari notifikasi..." wire:model.live="search" icon="o-magnifying-glass"
                    class="input-sm bg-white text-slate-900 w-full" />
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                <select
                    class="select select-bordered select-sm bg-white text-slate-900 [color-scheme:light] [&>option]:bg-white [&>option]:text-slate-900 w-full sm:w-44"
                    wire:model.live="channelFilter">
                    <option value="all">Semua Channel</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="email">Email</option>
                </select>

                <button type="button" wire:click="$refresh"
                    class="btn btn-sm h-9 px-4 bg-[#0046FF] hover:bg-[#0036CC] border-0 text-white font-semibold rounded-xl shadow-sm inline-flex items-center justify-center gap-2">
                    <x-mary-icon name="o-arrow-path" class="w-4 h-4" wire:loading.class="animate-spin"
                        wire:target="$refresh" />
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
                        <th>Pesan</th>
                        <th>Channel</th>
                        <th>Status</th>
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

                            <td class="whitespace-nowrap text-sm text-slate-600">
                                {{ $notif->created_at->translatedFormat('d M Y') }}
                                <span class="text-slate-400">· {{ $notif->created_at->format('H:i') }}</span>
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
                                </x-mary-dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-slate-400 py-8">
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