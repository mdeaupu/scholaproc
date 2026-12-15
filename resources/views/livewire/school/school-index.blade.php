<div>
    <x-mary-header title="Sekolah" subtitle="Kelola data sekolah, status keaktifan, dan konfigurasi sekolah." />

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span
                class="shrink-0 w-12 h-12 rounded-full bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                <x-mary-icon name="o-building-library" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Total Sekolah</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">{{ $totalSchools }}</p>
                <p class="text-xs text-gray-400 mt-1">
                    Sekolah aktif: {{ $activeSchools }} | Nonaktif: {{ $suspendedSchools }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
                <x-mary-icon name="o-check-circle" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Sekolah Aktif</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">{{ $activeSchools }}
                </p>
                <p class="text-xs text-gray-400 mt-1">{{ number_format($percentActive, 1, ',', '.') }}% dari total</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-red-100 text-red-500 flex items-center justify-center">
                <x-mary-icon name="o-x-circle" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Sekolah Nonaktif</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                    {{ $suspendedSchools }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ number_format($percentSuspended, 1, ',', '.') }}% dari total
                </p>
            </div>
        </div>
    </div>

    <x-mary-card shadow class="mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <x-mary-input placeholder="Cari nama, NPSN, atau alamat..." wire:model.live.debounce.300ms="search"
                icon="o-magnifying-glass" class="w-full sm:w-72 lg:w-80" />
            <x-mary-select wire:model.live="filterStatus" :options="[
                ['id' => '', 'name' => 'Semua'],
                ['id' => 'active', 'name' => 'Aktif'],
                ['id' => 'suspended', 'name' => 'Nonaktif'],
            ]" class="w-full sm:w-40" />
            <x-mary-button label="Tambah Sekolah" link="{{ route('schools.create') }}" icon="o-plus"
                class="bg-[#0046FF] hover:bg-[#0046FF]/90 text-white border-none ml-auto" wire:navigate />
        </div>
    </x-mary-card>
    <x-mary-card title="Daftar Sekolah" separator shadow>
<x-mary-table :headers="$headers" :rows="$schools" :sort-by="$sortBy" container-class="overflow-x-auto"
    class="w-full min-w-[820px] lg:table-fixed" :no-hover="true" :row-decoration="['hover:bg-slate-50' => fn() => true]" @row-click
    x-data="{ rowDownX: 0, rowDownY: 0 }"
    @mousedown="rowDownX = $event.clientX; rowDownY = $event.clientY">
            @scope('cell_no', $school)
                <span class="text-sm text-gray-400 select-text">{{ $school->row_no }}</span>
            @endscope
            @scope('cell_name', $school)
                <button type="button" title="Lihat Detail"
                    class="flex items-center gap-2.5 min-w-0 text-left hover:text-[#0046FF] transition-colors">
                    <span
                        class="shrink-0 w-7 h-7 rounded-lg bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                        <x-mary-icon name="o-building-library" class="w-4 h-4" />
                    </span>
                    <span class="font-semibold text-gray-900 truncate select-text"
                        title="{{ $school->name }}">{{ $school->name }}</span>
                </button>
            @endscope
            @scope('cell_account_name', $school)
                <span class="text-sm text-gray-600 truncate select-text"
                    title="{{ optional($school->account)->name ?? '-' }}">{{ optional($school->account)->name ?? '-' }}</span>
            @endscope
            @scope('cell_npsn', $school)
                <span class="font-mono text-sm font-semibold text-gray-700 select-text">{{ $school->npsn }}</span>
            @endscope
            @scope('cell_address', $school)
                <span class="block truncate text-sm text-gray-600 select-text"
                    title="{{ $school->address }}">{{ $school->address }}</span>
            @endscope
            @scope('cell_status', $school)
                <span>
                    @if ($school->isActive())
                        <x-mary-badge value="Aktif"
                            class="bg-green-100 text-green-700 border-none badge-sm font-semibold" />
                    @else
                        <x-mary-badge value="Nonaktif" class="bg-red-100 text-red-600 border-none badge-sm font-semibold" />
                    @endif
                </span>
            @endscope
            @scope('cell_created_at', $school)
                <span class="text-sm text-gray-600 select-text">
                    {{ optional($school->created_at)->format('d M Y') }}
                </span>
            @endscope
            @scope('cell_actions', $school)
                <div class="flex items-center justify-end gap-1.5">
                    <x-mary-button icon="o-pencil-square" title="Edit Data" link="{{ route('schools.edit', $school->id) }}"
                        wire:navigate class="btn-ghost btn-sm btn-square text-gray-400 hover:text-[#0046FF]" @click.stop />
                    <x-mary-button icon="o-trash" title="Hapus (Soft Delete)"
                        wire:click="confirmDestroy({{ $school->id }}, '{{ addslashes($school->name) }}')"
                        class="btn-ghost btn-sm btn-square text-red-500 hover:bg-red-50" @click.stop />
                </div>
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
                    @this.call('show', row.id);
                });
            })();
        </script>

        @if ($schools->total() > 0)
            <div>{{ $schools->links('pagination.table') }}</div>
        @endif
    </x-mary-card>
    <x-mary-modal wire:model="detailModal" title="Detail Sekolah"
        subtitle="Informasi lengkap sekolah, akun, dan konfigurasi." class="backdrop-blur text-black"
        box-class="max-w-4xl" title-class="text-[#0046FF]">
        @if ($selectedSchool)
            <div class="space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="bg-gray-50 border border-gray-100 rounded-xl p-4">
                        <div class="flex items-center gap-1.5 text-gray-500 mb-3">
                            <x-mary-icon name="o-building-library" class="w-4 h-4" />
                            <p class="text-xs uppercase font-semibold">Informasi Sekolah</p>
                        </div>
                        <div class="flex items-start gap-3 mb-3">
                            <span
                                class="shrink-0 w-14 h-14 rounded-2xl bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                                <x-mary-icon name="o-building-library" class="w-7 h-7" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-bold text-base text-gray-900 leading-snug">{{ $selectedSchool->name }}
                                </p>
                                @if ($selectedSchool->isActive())
                                    <x-mary-badge value="Aktif"
                                        class="bg-green-100 text-green-700 border-none badge-sm font-semibold mt-1" />
                                @else
                                    <x-mary-badge value="Nonaktif"
                                        class="bg-red-100 text-red-600 border-none badge-sm font-semibold mt-1" />
                                @endif
                            </div>
                        </div>
                        <div class="space-y-2 text-sm">
                            <div class="flex items-start gap-2">
                                <span class="text-gray-500 shrink-0 w-28">NPSN</span>
                                <span class="text-gray-400">:</span>
                                <span
                                    class="font-mono font-semibold text-gray-800 break-words">{{ $selectedSchool->npsn }}</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="text-gray-500 shrink-0 w-28">Alamat</span>
                                <span class="text-gray-400">:</span>
                                <span class="text-gray-800 break-words">{{ $selectedSchool->address }}</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="text-gray-500 shrink-0 w-28">Email</span>
                                <span class="text-gray-400">:</span>
                                <span class="text-gray-800 break-words">{{ $selectedSchool->email ?? '-' }}</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="text-gray-500 shrink-0 w-28">Telepon</span>
                                <span class="text-gray-400">:</span>
                                <span
                                    class="text-gray-800 break-words">{{ $selectedSchool->phone_number ?: '-' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="bg-gray-50 border border-gray-100 rounded-xl p-4">
                            <div class="flex items-center gap-1.5 text-gray-500 mb-3">
                                <x-mary-icon name="o-user" class="w-4 h-4" />
                                <p class="text-xs uppercase font-semibold">Kepala Sekolah</p>
                            </div>
                            <div class="space-y-2 text-sm">
                                <div class="flex items-start gap-2">
                                    <span class="text-gray-500 shrink-0 w-28">Nama</span>
                                    <span class="text-gray-400">:</span>
                                    <span
                                        class="text-gray-800 break-words">{{ $selectedSchool->principal_name ?? '-' }}</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <span class="text-gray-500 shrink-0 w-28">NIP</span>
                                    <span class="text-gray-400">:</span>
                                    <span
                                        class="font-mono text-gray-800 break-words">{{ $selectedSchool->principal_nip ?? '-' }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 border border-gray-100 rounded-xl p-4">
                            <div class="flex items-center gap-1.5 text-gray-500 mb-3">
                                <x-mary-icon name="o-calendar" class="w-4 h-4" />
                                <p class="text-xs uppercase font-semibold">Status &amp; Tanggal</p>
                            </div>
                            <div class="space-y-2 text-sm">
                                <div class="flex items-start gap-2">
                                    <span class="text-gray-500 shrink-0 w-28">Terdaftar</span>
                                    <span class="text-gray-400">:</span>
                                    <span
                                        class="text-gray-800">{{ optional($selectedSchool->created_at)->format('d M Y') }}</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <span class="text-gray-500 shrink-0 w-28">Total Pengajuan</span>
                                    <span class="text-gray-400">:</span>
                                    <span class="text-gray-800 font-semibold">{{ $selectedSchool->totalRequests() }}
                                        kali</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <span class="text-gray-500 shrink-0 w-28">Nilai Pengadaan</span>
                                    <span class="text-gray-400">:</span>
                                    <span class="font-mono text-gray-800 break-words">Rp
                                        {{ number_format($selectedSchool->totalProcurementValue(), 2, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-50 border border-gray-100 rounded-xl p-4">
                    <div class="flex items-center gap-1.5 text-gray-500 mb-3">
                        <x-mary-icon name="o-users" class="w-4 h-4" />
                        <p class="text-xs uppercase font-semibold">Akun Admin Sekolah</p>
                    </div>
                    @if ($selectedSchool->account)
                        <div class="space-y-2.5 text-sm">
                            <div class="flex items-start justify-between gap-4">
                                <span class="text-gray-500 font-medium shrink-0">Username</span>
                                <span
                                    class="font-mono font-bold text-right break-words">{{ $selectedSchool->account->username }}</span>
                            </div>
                            <div class="flex items-start justify-between gap-4">
                                <span class="text-gray-500 font-medium shrink-0">Nama Pengguna</span>
                                <span class="text-right break-words">{{ $selectedSchool->account->name ?? '-' }}</span>
                            </div>
                            <div class="flex items-start justify-between gap-4">
                                <span class="text-gray-500 font-medium shrink-0">Email</span>
                                <span class="text-right break-words flex items-center gap-2 justify-end">
                                    {{ $selectedSchool->account->email ?? '-' }}
                                    @if ($selectedSchool->account?->email)
                                        <x-mary-badge value="{{ $selectedSchool->account->email_verified_at !== null ? 'Terverifikasi' : 'Belum Verifikasi' }}"
                                            class="{{ $selectedSchool->account->email_verified_at !== null ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }} border-none badge-sm font-semibold" />
                                    @endif
                                    @if ($selectedSchool->account->pending_email)
                                        <x-mary-badge value="Menunggu Konfirmasi"
                                            class="bg-blue-100 text-blue-700 border-none badge-sm font-semibold" />
                                    @endif
                                </span>
                            </div>
                            <div class="flex items-start justify-between gap-4">
                                <span class="text-gray-500 font-medium shrink-0">Role</span>
                                <x-mary-badge value="School"
                                    class="bg-blue-100 text-blue-700 border-none badge-sm font-semibold" />
                            </div>
                            <div class="flex items-start justify-between gap-4">
                                <span class="text-gray-500 font-medium shrink-0">Status Akun</span>
                                @if ($selectedSchool->account->status === 'active')
                                    <x-mary-badge value="Aktif"
                                        class="bg-green-100 text-green-700 border-none badge-sm font-semibold" />
                                @else
                                    <x-mary-badge value="Nonaktif"
                                        class="bg-red-100 text-red-600 border-none badge-sm font-semibold" />
                                @endif
                            </div>
                        </div>
                    @else
                        <p class="text-xs text-gray-400">
                            Belum ada akun admin untuk sekolah ini. Isi password saat edit sekolah untuk membuatnya.
                        </p>
                    @endif
                </div>

                <div class="bg-gray-50 border border-gray-100 rounded-xl p-4">
                    <div class="flex items-center gap-1.5 text-gray-500 mb-3">
                        <x-mary-icon name="o-cog-6-tooth" class="w-4 h-4" />
                        <p class="text-xs uppercase font-semibold">Sumber Dana Boleh</p>
                    </div>
                    @if ($selectedSchool->fundingSources->isEmpty())
                        <p class="text-sm text-gray-500">Semua sumber dana aktif — sekolah dapat memilih sumber
                            dana apa saja.</p>
                    @else
                        <div class="flex flex-wrap gap-2">
                            @foreach ($selectedSchool->fundingSources as $source)
                                <x-mary-badge :value="$source->name"
                                    class="bg-[#0046FF]/10 text-[#0046FF] border-none badge-sm font-semibold" />
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="bg-gray-50 border border-gray-100 rounded-xl p-4">
                    <div class="flex items-center gap-1.5 text-gray-500 mb-3">
                        <x-mary-icon name="o-document-text" class="w-4 h-4" />
                        <p class="text-xs uppercase font-semibold">Kop Surat</p>
                    </div>
                    @if ($selectedSchool->setting)
                        <div
                            class="border-2 border-dashed border-gray-300 p-4 bg-white text-black font-serif text-center rounded-xl max-w-lg mx-auto">
                            <p class="text-xs font-bold leading-tight">
                                {{ $selectedSchool->setting->getLetterHead()['pusat'] }}</p>
                            <p class="text-xs font-bold leading-tight">
                                {{ $selectedSchool->setting->getLetterHead()['provinsi'] }}</p>
                            @if ($selectedSchool->setting->getLetterHead()['sub_wilayah'])
                                <p class="text-xs font-bold leading-tight">
                                    {{ $selectedSchool->setting->getLetterHead()['sub_wilayah'] }}</p>
                            @endif
                            <p class="text-base font-black tracking-wide my-1">
                                {{ $selectedSchool->setting->getLetterHead()['sekolah'] }}</p>
                            <div class="border-t border-black pt-1 text-[9px] font-sans leading-snug">
                                {{ $selectedSchool->setting->getLetterHead()['alamat_lengkap'] }}<br>
                                {{ $selectedSchool->setting->getLetterHead()['kontak'] }}
                            </div>
                            <div class="border-b-4 border-double border-black mt-1"></div>
                        </div>
                        <p class="text-center text-[11px] text-gray-400 italic mt-1.5">Simulasi tampilan kop surat
                            pada dokumen PDF.</p>
                    @else
                        <p class="text-sm text-gray-500">Kop surat belum dikonfigurasi.</p>
                    @endif
                </div>
            </div>
        @endif
    </x-mary-modal>
    <x-mary-modal wire:model="confirmingDestroy" title="Hapus Instansi Sekolah" class="backdrop-blur"
        title-class="text-[#FF8040]">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-[#FF8040]/10 text-[#FF8040] rounded-full shrink-0">
                <x-mary-icon name="o-trash" class="w-7 h-7" />
            </div>
            <div>
                <p class="font-semibold text-black">Hapus <span
                        class="text-[#FF8040]">"{{ $targetSchoolName }}"</span>?</p>
                <p class="text-sm text-gray-500 mt-1 leading-relaxed">
                    Seluruh data, riwayat audit, dan dokumen pengadaan terkait akan dihapus (Soft Delete) dari sistem.
                    Akun admin sekolah juga akan dinonaktifkan sehingga tidak dapat login.
                </p>
            </div>
        </div>
        <x-slot:actions>
            <x-mary-button label="Ya, Hapus" wire:click="destroy" class="bg-[#FF8040] text-white border-none" />
        </x-slot:actions>
    </x-mary-modal>

    <x-mary-modal wire:model="confirmingResetAccountEmail" title="Reset Email Akun Operator Sekolah" class="backdrop-blur"
        title-class="text-[#FF8040]">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-[#FF8040]/10 text-[#FF8040] rounded-full shrink-0">
                <x-mary-icon name="o-trash" class="w-7 h-7" />
            </div>
            <div>
                <p class="font-semibold text-black">Reset Email <span
                        class="text-[#FF8040]">"{{ $selectedSchool->account->name ?? '' }}"</span>?</p>
                <p class="text-sm text-gray-500 mt-1 leading-relaxed">
                    Alamat email akun operator sekolah akan dikosongkan, status verifikasi email akan dihapus, dan
                    permintaan perubahan email yang menunggu akan dibatalkan. Email kop surat sekolah tidak ikut
                    terhapus. Operator masih dapat login menggunakan NPSN dan kata sandi.
                </p>
            </div>
        </div>
        <x-slot:actions>
            <x-mary-button label="Batal" type="button" wire:click="$set('confirmingResetAccountEmail', false)"
                class="btn-ghost text-gray-600 rounded-xl font-semibold" />
            <x-mary-button label="Ya, Reset Email" wire:click="resetAccountEmail"
                class="bg-[#FF8040] text-white border-none" />
        </x-slot:actions>
    </x-mary-modal>
</div>
