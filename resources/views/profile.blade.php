<x-app-layout>

    @php
        $user = auth()->user();
        $roleLabel = match (true) {
            $user->isSuperAdmin() => 'Superadmin',
            $user->isAdmin() => 'Admin Pusat',
            $user->isSchool() => 'Sekolah',
            default => ucfirst((string) $user->role),
        };
        $isActive = $user->isActive();
        $statusLabel = $isActive ? 'Aktif' : 'Nonaktif';

        $initials = collect(explode(' ', trim($user->name ?? '')))
            ->filter()
            ->take(2)
            ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->join('');

        $avatarPath = ltrim((string) ($user->avatar_path ?? ''), '/');
        $headerAvatarUrl = ($avatarPath !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($avatarPath))
            ? asset('storage/' . $avatarPath)
            : null;

        $lastActivity = null;
        if (config('session.driver') === 'database') {
            $lastActivity = \Illuminate\Support\Facades\DB::table('sessions')
                ->where('user_id', $user->id)
                ->max('last_activity');
        }

        if ($lastActivity) {
            $lastActivityCarbon = \Carbon\Carbon::createFromTimestamp((int) $lastActivity)->locale('id');
            $lastActivityLabel =
                $lastActivityCarbon->diffForHumans() . ', ' . $lastActivityCarbon->translatedFormat('d M Y, H:i');
        } else {
            $lastActivityLabel = __('Belum tercatat');
        }

        $accountRows = [
            __('Username') => $user->username,
            __('Role Akun') => $roleLabel,
            __('Status Akun') => $isActive ? __('Aktif') : __('Nonaktif'),
            __('Tanggal Pembuatan Akun') => $user->created_at?->locale('id')->translatedFormat('d M Y, H:i'),
            __('Aktivitas Terakhir') => $lastActivityLabel,
        ];

        $card = 'bg-white border border-gray-100 shadow-sm sm:rounded-xl p-5 sm:p-6';
    @endphp

    <div class="w-full space-y-4">
    @if (session('status') === 'email-verified')
        <x-mary-alert icon="o-check-circle"
            class="bg-green-50 border border-green-200 text-sm"
            title="Alamat email akun Anda berhasil diverifikasi." />
    @elseif (session('status') === 'email-already-verified')
        <x-mary-alert icon="o-information-circle"
            class="bg-blue-50 border border-blue-200 text-sm"
            title="Alamat email akun Anda sudah terverifikasi sebelumnya." />
    @endif

    <!-- Header Profil Ringkas -->
    <div class="{{ $card }}" x-data="{
        name: @js($user->name),
        avatarUrl: @js($headerAvatarUrl),
        initials: @js($initials),
    }" x-on:profile-updated.window="
        name = $event.detail.name ?? name;
        avatarUrl = $event.detail.avatarUrl !== undefined ? $event.detail.avatarUrl : avatarUrl;
        initials = $event.detail.initials ?? initials;
    ">
        <div class="flex items-center gap-4">
            <template x-if="avatarUrl">
                <img :src="avatarUrl" :alt="name" class="shrink-0 w-16 h-16 rounded-full object-cover border border-gray-200">
            </template>
            <template x-if="!avatarUrl">
                <div class="shrink-0 inline-flex w-16 h-16 items-center justify-center rounded-full bg-[#0046FF] text-white text-xl font-bold shadow-sm" x-text="initials"></div>
            </template>
            <div class="min-w-0">
                <h2 class="text-xl font-bold text-black truncate" x-text="name"></h2>
                    <p class="text-sm text-gray-500 truncate">{{ $user->username }}</p>
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-[#0046FF]/10 text-[#0046FF] border-[#0046FF]/20">
                            {{ $roleLabel }}
                        </span>
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border
                            {{ $isActive ? 'bg-green-50 text-green-700 border-green-100' : 'bg-gray-50 text-gray-700 border-gray-100' }}">
                            {{ $statusLabel }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grid Utama 2 Kolom -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Kolom Kiri -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Kartu 1 — Informasi Pribadi -->
                <div class="{{ $card }}">
                    <livewire:profile.update-profile-information-form />
                </div>

                <!-- Kartu 2 — Keamanan Akun -->
                <div class="{{ $card }}">
                    <livewire:profile.update-password-form />

                    <div class="mt-6 pt-6 border-t border-gray-100">
                        <x-mary-alert icon="o-information-circle"
                            class="p-4 rounded-lg bg-yellow-50 border border-yellow-200 text-sm"
                            title="Penghapusan akun mandiri dinonaktifkan"
                            description="Demi menjaga jejak audit transaksi pengadaan, akun tidak dapat dihapus sendiri melalui halaman ini. Penonaktifan akun hanya dapat dilakukan melalui Superadmin." />
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Kartu 3 — Informasi Akun (Read-only, semua role) -->
                <div class="{{ $card }}">
                    <header class="flex items-start gap-3">
                        <div
                            class="w-9 h-9 rounded-lg bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center shrink-0">
                            <x-mary-icon name="o-identification" class="w-5 h-5" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-lg font-bold text-black leading-tight">{{ __('Informasi Akun') }}</h3>
                            <p class="mt-1 text-sm text-gray-500 leading-relaxed">
                                {{ __('Data akun yang tidak dapat diubah melalui halaman ini.') }}</p>
                        </div>
                    </header>
                    <dl class="mt-5 divide-y divide-gray-100">
                        @foreach ($accountRows as $label => $value)
                            <div
                                class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-0.5 sm:gap-4 py-3 first:pt-0 last:pb-0">
                                <dt class="text-sm font-semibold text-gray-600 shrink-0">{{ $label }}</dt>
                                <dd class="text-sm text-black sm:text-right break-words min-w-0">{{ $value }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                @if ($user->isSchool() && $user->school)
                    <!-- Kartu 4 — Informasi Sekolah (Read-only, hanya role school) -->
                    @php
                        $school = $user->school;
                        $schoolRows = [
                            __('Nama Sekolah') => $school->name,
                            __('NPSN') => $school->npsn,
                            __('Alamat') =>
                                $school->address . ($school->postal_code ? ', ' . $school->postal_code : ''),
                            __('Nomor Telepon Sekolah') => $school->phone_number,
                            __('Email Sekolah') => $school->email ?? '-',
                            __('Status Sekolah') => match (strtolower((string) ($school->status ?? ''))) {
                                'active' => 'Aktif',
                                'inactive', 'suspended' => 'Nonaktif',
                                default => ucfirst((string) ($school->status ?? '-')),
                            },
                        ];
                    @endphp
                    <div class="{{ $card }}">
                        <header class="flex items-start gap-3">
                            <div
                                class="w-9 h-9 rounded-lg bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center shrink-0">
                                <x-mary-icon name="o-building-office" class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-lg font-bold text-black leading-tight">{{ __('Informasi Sekolah') }}
                                </h3>
                                <p class="mt-1 text-sm text-gray-500 leading-relaxed">
                                    {{ __('Data sekolah terkait akun Anda.') }}</p>
                            </div>
                        </header>
                        <dl class="mt-5 divide-y divide-gray-100">
                            @foreach ($schoolRows as $label => $value)
                                <div
                                    class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-0.5 sm:gap-4 py-3 first:pt-0 last:pb-0">
                                    <dt class="text-sm font-semibold text-gray-600 shrink-0">{{ $label }}</dt>
                                    <dd class="text-sm text-black sm:text-right break-words min-w-0">
                                        {{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif
            </div>
        </div>
    </div>

@if (in_array(session('status'), ['email-verified', 'email-already-verified'], true))
    <script>
        (function () {
            var channel = new BroadcastChannel('scholaproc-profile-sync');
            channel.postMessage({ type: 'email-verified' });
            try {
                localStorage.setItem('scholaproc:email-verified', String(Date.now()));
            } catch (e) {}
        })();
    </script>
@endif

<script>
    (function () {
        var isReloading = false;
        var channel = new BroadcastChannel('scholaproc-profile-sync');

        channel.onmessage = function () {
            if (!isReloading) {
                isReloading = true;
                window.location.reload();
            }
        };

        window.addEventListener('storage', function (event) {
            if (event.key === 'scholaproc:email-verified' && !isReloading) {
                isReloading = true;
                window.location.reload();
            }
        });
    })();
</script>
</x-app-layout>
