<div>
    <x-mary-form wire:submit="save">
        <a href="{{ route('schools.index') }}" wire:navigate
            class="inline-flex items-center gap-1.5 text-sm font-medium text-[#0046FF] hover:underline mb-2">
            <x-mary-icon name="o-arrow-left" class="w-4 h-4" />
            Kembali ke Daftar Sekolah
        </a>
        <x-mary-header :title="$isEdit ? 'Edit Data Sekolah' : 'Tambah Sekolah'" :subtitle="$isEdit
            ? 'Perbarui informasi sekolah sesuai dengan data terbaru.'
            : 'Daftarkan sekolah baru beserta konfigurasi kop surat dan akun admin.'">
            <x-slot:actions>
                <div class="flex items-center gap-2">
                    <x-mary-button label="{{ $isEdit ? 'Simpan Perubahan' : 'Daftarkan Sekolah' }}" type="submit"
                        icon="o-check" class="btn-sm bg-[#0046FF] hover:bg-[#0046FF]/90 text-white border-none"
                        wire:loading.attr="disabled" />
                </div>
            </x-slot:actions>
        </x-mary-header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-2">
            <div class="lg:col-span-2 space-y-6">
                <x-mary-card shadow class="border-t-4 border-[#0046FF]">
                    <div class="flex items-center gap-2.5 mb-5">
                        <span
                            class="w-9 h-9 rounded-xl bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                            <x-mary-icon name="o-building-library" class="w-5 h-5" />
                        </span>
                        <h3 class="font-bold text-[#0046FF]">Informasi Dasar Sekolah</h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-mary-input label="Nama Sekolah" wire:model.live.debounce.250ms="name"
                            placeholder="Contoh: SMAN 1 Cianjur" :required="true" />
                        <x-mary-input label="NPSN" wire:model="npsn" placeholder="Contoh: 10203040" :required="true"
                            :disabled="$isEdit" hint="8 digit nomor pokok sekolah nasional" />
                    </div>
                    @unless ($isEdit)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                            <x-mary-select label="Status Sekolah dan Akses Login" wire:model="status" :required="true"
                                :options="[
                                    ['id' => 'active', 'name' => 'Aktif'],
                                    ['id' => 'suspended', 'name' => 'Nonaktif'],
                                ]"
                                hint="Nonaktif: sekolah tidak dapat mengajukan pengadaan dan akun admin sekolah tidak bisa login."
                                class="text-slate-900 [color-scheme:light] [&>option]:bg-white [&>option]:text-slate-900" />
                            <x-mary-input label="Email Sekolah" wire:model.live.debounce.250ms="email" type="email"
                                placeholder="info@sekolah.sch.id" />
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                            <x-mary-input label="Email Sekolah" wire:model.live.debounce.250ms="email" type="email"
                                placeholder="info@sekolah.sch.id" />
                        </div>
                    @endunless
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                        <x-mary-input label="Telepon Sekolah" wire:model.live.debounce.250ms="phone_number"
                            placeholder="(0263) xxxxxxx" :required="true" />
                        <x-mary-input label="Kode Pos" wire:model="postal_code" placeholder="432xx" />
                    </div>
                    <div class="mt-4">
                        <x-mary-textarea label="Alamat Sekolah" wire:model.live.debounce.250ms="address"
                            placeholder="Jalan, RT/RW, Kecamatan, Kota/Kabupaten..." rows="3" :required="true" />
                    </div>
                </x-mary-card>

                <x-mary-card shadow class="border-t-4 border-[#0046FF]">
                    <div class="flex items-center gap-2.5 mb-5">
                        <span
                            class="w-9 h-9 rounded-xl bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                            <x-mary-icon name="o-user" class="w-5 h-5" />
                        </span>
                        <h3 class="font-bold text-[#0046FF]">Data Kepala Sekolah</h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-mary-input label="Nama Kepala Sekolah" wire:model="principal_name"
                            placeholder="Contoh: Dr. Budi Santoso, M.Pd" icon="o-user"
                            hint="Untuk blok tanda tangan dokumen resmi" />
                        <x-mary-input label="NIP" wire:model="principal_nip" placeholder="Contoh: 196807201998031002"
                            icon="o-identification" hint="Kosongkan jika tidak ada" />
                    </div>
                </x-mary-card>

                <x-mary-card shadow class="border-t-4 border-[#0046FF]">
                    <div class="flex items-center gap-2.5 mb-5">
                        <span
                            class="w-9 h-9 rounded-xl bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                            <x-mary-icon name="o-users" class="w-5 h-5" />
                        </span>
                        <h3 class="font-bold text-[#0046FF]">Akun Admin Sekolah (Reset Password)</h3>
                    </div>
                    @if ($isEdit && $school?->account)
                        <div
                            class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm mb-4 pb-4 border-b border-gray-100">
                            <div class="flex items-center gap-2">
                                <span class="text-gray-500">Username</span>
                                <span class="font-mono font-bold text-gray-900">{{ $school->account->username }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-gray-500">Email Operator</span>
                                <span class="font-mono text-gray-900">{{ $school->account->email ?? '-' }}</span>
                                @if ($school->account->email)
                                    <x-mary-badge value="{{ $school->account->email_verified_at !== null ? 'Terverifikasi' : 'Belum Verifikasi' }}"
                                        class="{{ $school->account->email_verified_at !== null ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }} border-none badge-sm font-semibold" />
                                @endif
                                @if ($school->account->pending_email)
                                    <x-mary-badge value="Menunggu Konfirmasi"
                                        class="bg-blue-100 text-blue-700 border-none badge-sm font-semibold" />
                                @endif
                                @if ($school->account->email || $school->account->pending_email)
                                    <x-mary-button label="Reset Email" icon="o-trash" wire:click="confirmResetAccountEmail"
                                        class="btn-xs bg-[#FF8040] hover:bg-[#FF8040]/90 text-white border-none shrink-0" />
                                @endif
                            </div>
                        </div>
                    @endif
                    <x-mary-input label="Nama Pengguna / Operator Sekolah" wire:model="account_name"
                        placeholder="Contoh: Budi Santoso" :required="true"
                        hint="Nama akun login operator sekolah. Mengubah nama ini tidak akan mengubah Nama Sekolah, dan sebaliknya." />
                    <x-mary-input label="Password Admin" wire:model="password" type="password" icon="o-key"
                        :required="!$isEdit" :hint="$isEdit
                            ? 'Kosongkan jika tidak ingin mengubah/reset password akun admin sekolah. Username mengikuti NPSN.'
                            : 'Minimal 8 karakter. Username admin otomatis menggunakan NPSN.'" />
                </x-mary-card>

                @if ($isEdit && $school)
                    <x-mary-card shadow class="border-t-4 border-[#0046FF]">
                        <div class="flex items-center gap-2.5 mb-4">
                            <span
                                class="w-9 h-9 rounded-xl bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                                <x-mary-icon name="o-shield-check" class="w-5 h-5" />
                            </span>
                            <h3 class="font-bold text-[#0046FF]">Status Akun</h3>
                        </div>

                        <div class="flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-semibold text-slate-800">Status Saat Ini</span>
                                @if ($status === 'active')
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </div>

                            <input type="checkbox" @checked($status === 'active')
                                @change="$wire.set('status', $event.target.checked ? 'active' : 'suspended')"
                                class="toggle toggle-success toggle-lg focus-visible:ring-2 focus-visible:ring-[#0046FF] focus-visible:ring-offset-2"
                                role="switch" aria-checked="{{ $status === 'active' ? 'true' : 'false' }}"
                                aria-label="Aktifkan atau nonaktifkan akun sekolah">
                        </div>

                        <p class="mt-3 text-xs text-slate-500">
                            Jika dinonaktifkan, sekolah tidak dapat mengajukan pengadaan dan akun admin tidak dapat
                            digunakan.
                        </p>

                        @if ($status !== 'active')
                            <div
                                class="mt-3 p-3 bg-[#FF8040]/10 border border-[#FF8040]/30 rounded-lg text-xs text-gray-700 flex gap-2">
                                <x-mary-icon name="o-exclamation-triangle"
                                    class="w-4 h-4 text-[#FF8040] shrink-0 mt-0.5" />
                                <span><strong>Nonaktif:</strong> sekolah tidak dapat mengajukan pengadaan dan
                                    akun admin sekolah tidak dapat digunakan untuk login sampai status diaktifkan
                                    kembali.</span>
                            </div>
                        @endif
                    </x-mary-card>
                @endif
            </div>

            <div class="lg:col-span-1 space-y-6">
                <x-mary-card shadow class="border-t-4 border-[#0046FF]">
                    <div class="flex items-center gap-2.5 mb-1">
                        <span
                            class="w-9 h-9 rounded-xl bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                            <x-mary-icon name="o-document-text" class="w-5 h-5" />
                        </span>
                        <h3 class="font-bold text-[#0046FF]">Kop Surat Dokumen</h3>
                    </div>
                    <p class="text-xs text-gray-500 mb-4">Digunakan otomatis pada dokumen PDF (Cover, PO, BAST).</p>
                    <div
                        class="border-2 border-dashed border-gray-300 p-3 bg-white text-black font-serif text-center rounded-xl mb-4">
                        <p class="text-[10px] font-bold leading-tight">{{ $kop_pusat ?: 'Baris 1 — Pusat' }}</p>
                        <p class="text-[10px] font-bold leading-tight">{{ $kop_provinsi ?: 'Baris 2 — Dinas' }}</p>
                        @if ($kop_sub_wilayah)
                            <p class="text-[10px] font-bold leading-tight">{{ $kop_sub_wilayah }}</p>
                        @endif
                        <p class="text-sm font-black tracking-wide my-1">{{ $name ?: 'NAMA SEKOLAH' }}</p>
                        <div class="border-t border-black pt-1 text-[8px] font-sans leading-snug">
                            {{ $address ?: 'Alamat sekolah' }}<br>
                            {{ $phone_number }}{{ $email ? ' | ' . $email : '' }}
                        </div>
                        <div class="border-b-4 border-double border-black mt-1"></div>
                    </div>
                    <div class="space-y-4">
                        <x-mary-input label="Baris 1 — Pusat / Kementerian" wire:model.live.debounce.250ms="kop_pusat"
                            placeholder="Pemerintah Provinsi Jawa Barat" :required="true" />
                        <x-mary-input label="Baris 2 — Dinas / Instansi" wire:model.live.debounce.250ms="kop_provinsi"
                            placeholder="Dinas Pendidikan" :required="true" />
                        <x-mary-input label="Baris 3 — Sub Wilayah" wire:model.live.debounce.250ms="kop_sub_wilayah"
                            placeholder="Cabang Dinas ..." hint="Kosongkan jika tidak ada" />
                    </div>
                </x-mary-card>

                <x-mary-card shadow class="border-t-4 border-[#0046FF]">
                    <div class="flex items-center gap-2.5 mb-1">
                        <span
                            class="w-9 h-9 rounded-xl bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                            <x-mary-icon name="o-cog-6-tooth" class="w-5 h-5" />
                        </span>
                        <h3 class="font-bold text-[#0046FF]">Konfigurasi Sekolah</h3>
                    </div>
                    <p class="text-xs text-gray-500 mb-4">Batasi sumber dana yang dapat dipakai sekolah saat mengajukan
                        pengadaan.</p>

                    <p class="text-sm font-semibold text-slate-800 mb-2">
                        Sumber Dana Pengadaan <span class="text-red-500">*</span>
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($fundingSources as $fs)
                            @php
                                $upper = strtoupper($fs->name);
                                $icon = 'o-banknotes';
                                $desc = $fs->description ?? null;
                                if (str_contains($upper, 'BOS')) {
                                    $icon = 'o-building-library';
                                    $desc = $desc ?: 'Bantuan Operasional Sekolah';
                                } elseif (str_contains($upper, 'MBG')) {
                                    $icon = 'o-cake';
                                    $desc = $desc ?: 'Makan Bergizi Gratis';
                                }
                            @endphp
                            <label for="fs-{{ $fs->id }}" class="relative block cursor-pointer">
                                <input type="checkbox" id="fs-{{ $fs->id }}"
                                    wire:model.live="funding_source_ids" value="{{ $fs->id }}"
                                    class="peer sr-only">

                                <div
                                    class="flex h-full items-center gap-3 rounded-xl border-2 border-slate-200 bg-white p-3 pr-9 transition
                                            hover:border-[#0046FF]/50
                                            peer-checked:border-[#0046FF] peer-checked:bg-[#EEF3FF]
                                            peer-focus-visible:ring-2 peer-focus-visible:ring-[#0046FF] peer-focus-visible:ring-offset-2">
                                    <span
                                        class="w-10 h-10 shrink-0 rounded-xl bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                                        <x-mary-icon :name="$icon" class="w-5 h-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-[#0B1F6B]">{{ $fs->name }}</div>
                                        @if ($desc)
                                            <div class="text-xs leading-snug text-slate-500">{{ $desc }}</div>
                                        @endif
                                    </div>
                                </div>

                                {{-- indikator centang: dua sibling agar bisa dikontrol lewat peer-checked --}}
                                <span
                                    class="pointer-events-none absolute right-2 top-2 h-5 w-5 rounded border-2 border-slate-300 bg-white peer-checked:hidden"></span>
                                <span
                                    class="pointer-events-none absolute right-2 top-2 hidden h-5 w-5 items-center justify-center rounded bg-[#0046FF] text-white peer-checked:flex">
                                    <x-mary-icon name="s-check" class="w-3.5 h-3.5" />
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div
                        class="mt-4 flex items-center justify-between gap-2 rounded-lg bg-[#EEF3FF] px-3 py-2 text-xs text-slate-600">
                        <span class="flex items-center gap-2">
                            <x-mary-icon name="o-information-circle" class="w-4 h-4 text-[#0046FF] shrink-0" />
                            Sekolah dapat memilih satu atau lebih sumber dana.
                        </span>
                        <span class="font-semibold text-[#0046FF] whitespace-nowrap">
                            Terpilih: {{ count($funding_source_ids ?? []) }}
                        </span>
                    </div>

                    @error('funding_source_ids')
                        <p class="mt-2 text-xs text-error">{{ $message }}</p>
                    @enderror
                </x-mary-card>
            </div>
        </div>
    </x-mary-form>

    <x-mary-modal wire:model="confirmingStatusSuspend" title="Nonaktifkan Sekolah" class="backdrop-blur"
        title-class="text-[#FF8040]">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-[#FF8040]/10 text-[#FF8040] rounded-full shrink-0">
                <x-mary-icon name="o-lock-closed" class="w-7 h-7" />
            </div>
            <div>
                <p class="font-semibold text-black">Nonaktifkan <span
                        class="text-[#FF8040]">"{{ $name }}"</span>?</p>
                <p class="text-sm text-gray-500 mt-1 leading-relaxed">
                    Sekolah berstatus nonaktif tidak dapat mengajukan pengadaan, dan akun admin sekolah
                    ini tidak dapat digunakan untuk login sampai status diaktifkan kembali.
                </p>
            </div>
        </div>
        <x-slot:actions>
            <x-mary-button label="Ya, Nonaktifkan" type="button" wire:click="suspend"
                class="bg-[#FF8040] text-white border-none" />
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
                        class="text-[#FF8040]">"{{ $school->account->name ?? $account_name }}"</span>?</p>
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
