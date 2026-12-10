<?php

use App\Models\User;
use App\Notifications\ConfirmEmailChangeIndonesian;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public ?string $phone = null;

    public string $username = '';

    public string $role = '';

    public ?string $status = null;

    public ?int $school_id = null;

    public $avatar = null;

    public string $current_password = '';

    public ?string $syncedEmail = null;

    public bool $syncedEmailVerified = false;

    public ?string $syncedPendingEmail = null;

    public bool $emailResetByAdminNotice = false;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $user = Auth::user();

        $this->name = $user->name;
        $this->email = $user->email ?? '';
        $this->phone = $user->phone;

        $this->syncedEmail = $user->email;
        $this->syncedEmailVerified = $user->hasVerifiedEmail();
        $this->syncedPendingEmail = $user->pending_email;
    }

    /**
     * URL avatar yang tersimpan di disk publik, atau null bila kosong.
     */
    protected function avatarUrl(): ?string
    {
        $user = Auth::user();

        return $user->avatar_path ? asset('storage/'.ltrim($user->avatar_path, '/')) : null;
    }

    /**
     * Inisial 2 huruf dari nama pengguna, konsisten dengan header/navbar.
     */
    protected function initials(): string
    {
        $user = Auth::user();

        return collect(explode(' ', trim($user->name ?? '')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->join('');
    }

    public function canEditPhone(): bool
    {
        $user = Auth::user();

        if ($user->isSchool() && filled($user->school?->phone_number)) {
            return false;
        }

        return true;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        $user->refresh();

        $normalizedCurrentEmail = mb_strtolower(trim((string) ($user->email ?? '')));
        $normalizedInputEmail = mb_strtolower(trim((string) $this->email));
        $isEmailDirty = $normalizedInputEmail !== $normalizedCurrentEmail;
        $requiresPasswordForEmail = $user->hasVerifiedEmail() && $isEmailDirty;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($this->canEditPhone()) {
            $rules['phone'] = ['nullable', 'string', 'max:20', 'regex:/^(?=.*[0-9])[0-9+\-\s()]+$/'];
        }

        if ($requiresPasswordForEmail) {
            $rules['current_password'] = ['required', 'string', 'current_password'];
            $rules['email'][] = Rule::unique('users', 'pending_email')->ignore($user->id);
        }

        $validated = $this->validate($rules, [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap tidak boleh lebih dari 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email tidak boleh lebih dari 255 karakter.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
            'current_password.required' => 'Kata sandi saat ini wajib diisi saat mengubah alamat email.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'phone.max' => 'Nomor HP tidak boleh lebih dari 20 karakter.',
            'phone.regex' => 'Format nomor HP tidak valid.',
            'avatar.image' => 'File yang diunggah harus berupa gambar.',
            'avatar.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $this->email = $validated['email'];

        if ($this->avatar) {
            $path = $this->avatar->store('avatars', 'public');
            $oldPath = $user->avatar_path;
            if ($oldPath && str_starts_with($oldPath, 'avatars/') && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            $user->avatar_path = $path;
            $this->avatar = null;
            unset($validated['avatar']);
        }

        if ($this->canEditPhone()) {
            $validated['phone'] = $validated['phone'] === '' ? null : $validated['phone'];
        }

        if ($isEmailDirty) {
            if ($requiresPasswordForEmail) {
                $user->name = $validated['name'];
                if ($this->canEditPhone()) {
                    $user->phone = $validated['phone'];
                }
                $user->requestEmailChange($validated['email']);

                $this->email = $user->email;
                $this->current_password = '';

                session()->flash('email-change-requested', 'Tautan konfirmasi perubahan email telah dikirim ke alamat email lama yang terverifikasi ('.$user->email.'). Silakan cek inbox email Anda untuk menyelesaikan perubahan.');

                $this->dispatch('profile-updated', name: $user->name, avatarUrl: $this->avatarUrl(), initials: $this->initials());

                $this->syncedEmail = $user->email;
                $this->syncedEmailVerified = $user->hasVerifiedEmail();
                $this->syncedPendingEmail = $user->pending_email;
                $this->emailResetByAdminNotice = false;

                return;
            }

            $user->email = $validated['email'];
            $user->pending_email = null;
            $user->email_verified_at = null;
            $user->save();

            $user->sendEmailVerificationNotification();
        }

        $user->name = $validated['name'];
        if ($this->canEditPhone()) {
            $user->phone = $validated['phone'];
        }

        $user->save();

        $this->syncedEmail = $user->email;
        $this->syncedEmailVerified = $user->hasVerifiedEmail();
        $this->syncedPendingEmail = $user->pending_email;
        $this->emailResetByAdminNotice = false;

        if (! $requiresPasswordForEmail) {
            $this->current_password = '';
        }

        $this->dispatch('profile-updated', name: $user->name, avatarUrl: $this->avatarUrl(), initials: $this->initials());
    }

    public function resendPendingEmailChange(): void
    {
        $user = Auth::user();

        if (! $user->hasPendingEmail()) {
            return;
        }

        $key = 'resend-email-change:'.$user->id;

        if (! RateLimiter::attempt($key, 2, function () {
            return null;
        })) {
            session()->flash('verification-error', 'Terlalu banyak permintaan. Coba lagi dalam beberapa menit.');
            $this->dispatch('verification-rate-limited');

            return;
        }

        try {
            $user->notify(new ConfirmEmailChangeIndonesian);
            session()->flash('verification-success', 'Tautan konfirmasi perubahan email telah dikirim ulang ke email terverifikasi Anda.');
            $this->dispatch('verification-sent');
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim ulang konfirmasi perubahan email: '.$e->getMessage());
            session()->flash('verification-error', 'Gagal mengirim ulang konfirmasi perubahan email. Pastikan konfigurasi SMTP telah diaktifkan.');
            $this->dispatch('verification-failed');
        }
    }

    public function cancelPendingEmailChange(): void
    {
        $user = Auth::user();

        $user->cancelPendingEmail();

        $this->email = $user->email;
        $this->current_password = '';

        session()->flash('email-change-cancelled', 'Permintaan perubahan email telah dibatalkan.');
        $this->dispatch('email-change-cancelled');
    }

    public function sendVerification(): void
    {
        $user = Auth::user();

        if (blank($user?->email)) {
            session()->flash('verification-error', 'Alamat email belum diisi. Silakan isi dan simpan alamat email terlebih dahulu.');

            return;
        }

        if ($user->hasVerifiedEmail()) {
            return;
        }

        $key = 'send-verification:'.$user->id;

        if (
            ! RateLimiter::attempt($key, 2, function () {
                return null;
            })
        ) {
            session()->flash('verification-error', 'Terlalu banyak permintaan. Coba lagi dalam beberapa menit.');
            $this->dispatch('verification-rate-limited');

            return;
        }

        try {
            $user->sendEmailVerificationNotification();
            session()->flash('verification-success', 'Email verifikasi telah dikirim ke alamat email Anda.');
            $this->dispatch('verification-sent');
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email verifikasi: '.$e->getMessage());
            session()->flash('verification-error', 'Gagal mengirim email verifikasi. Pastikan konfigurasi SMTP telah diaktifkan.');
            $this->dispatch('verification-failed');
        }
    }

    public function syncEmailState(): void
    {
        $user = Auth::user()?->fresh();

        if (is_null($user)) {
            return;
        }

        $hasServerChange = $user->email !== $this->syncedEmail
            || $user->hasVerifiedEmail() !== $this->syncedEmailVerified
            || $user->pending_email !== $this->syncedPendingEmail;

        if (! $hasServerChange) {
            return;
        }

        if ($this->email === (string) ($this->syncedEmail ?? '')) {
            $this->email = (string) ($user->email ?? '');
        }

        if ($this->syncedEmail !== null && $user->email === null) {
            $this->emailResetByAdminNotice = true;
            $this->current_password = '';
        }

        if ($user->email !== null) {
            $this->emailResetByAdminNotice = false;
        }

        $this->syncedEmail = $user->email;
        $this->syncedEmailVerified = $user->hasVerifiedEmail();
        $this->syncedPendingEmail = $user->pending_email;
    }

    public function updatedEmail(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $user->refresh();
        $normalizedCurrentEmail = mb_strtolower(trim((string) ($user->email ?? '')));
        $normalizedInputEmail = mb_strtolower(trim((string) $this->email));
        $isEmailDirty = $normalizedInputEmail !== $normalizedCurrentEmail;
        $requiresPasswordForEmail = $user->hasVerifiedEmail() && $isEmailDirty;

        if (! $requiresPasswordForEmail) {
            $this->current_password = '';
            $this->resetErrorBag('current_password');
        }
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();

        $oldPath = $user->avatar_path;
        if ($oldPath && str_starts_with($oldPath, 'avatars/') && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $user->update(['avatar_path' => null]);

        $this->dispatch('profile-updated', name: $user->name, avatarUrl: $this->avatarUrl(), initials: $this->initials());
    }
}; ?>

<section class="space-y-6">
    <header class="flex items-start gap-3">
        <div class="w-9 h-9 rounded-lg bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center shrink-0">
            <x-mary-icon name="o-user" class="w-5 h-5" />
        </div>
        <div class="min-w-0">
            <h3 class="text-lg font-bold text-black leading-tight">{{ __('Informasi Pribadi') }}</h3>
            <p class="mt-1 text-sm text-gray-500 leading-relaxed">
                {{ __('Perbarui nama lengkap, alamat email, dan nomor HP ponsel pribadi akun Anda.') }}</p>
        </div>
    </header>

    <x-mary-form wire:submit="updateProfileInformation" class="space-y-5">
        @if (session('verification-success'))
            <div class="p-3 rounded-lg bg-green-50 border border-green-200">
                <p class="text-sm text-green-800">{{ session('verification-success') }}</p>
            </div>
        @endif
        @if (session('verification-error'))
            <div class="p-3 rounded-lg bg-red-50 border border-red-200">
                <p class="text-sm text-red-800">{{ session('verification-error') }}</p>
            </div>
        @endif
        @if (session('email-change-requested'))
            <div class="p-3 rounded-lg bg-blue-50 border border-blue-200">
                <p class="text-sm text-blue-800">{{ session('email-change-requested') }}</p>
            </div>
        @endif
        @if (session('email-change-cancelled'))
            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200">
                <p class="text-sm text-amber-800">{{ session('email-change-cancelled') }}</p>
            </div>
        @endif
        @if (session('status') === 'email-change-confirmed')
            <div class="p-3 rounded-lg bg-green-50 border border-green-200">
                <p class="text-sm text-green-800">
                    Perubahan email telah dikonfirmasi. Tautan verifikasi telah dikirim ke alamat email baru Anda.
                    Silakan verifikasi email baru melalui inbox email Anda.
                </p>
            </div>
        @endif

        @php
            $currentUser = auth()->user();
            $avatarUrl = $currentUser->avatar_path ? asset('storage/' . ltrim($currentUser->avatar_path, '/')) : null;
            $hasAvatar =
                $avatarUrl && \Illuminate\Support\Facades\Storage::disk('public')->exists($currentUser->avatar_path);
            $initials = collect(explode(' ', trim($currentUser->name ?? '')))
                ->filter()
                ->take(2)
                ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->join('');
            $isEmailVerified = $currentUser->email_verified_at !== null;
            $hasPendingEmail = $currentUser->hasPendingEmail();

            $normalizedCurrentEmail = mb_strtolower(trim((string) ($currentUser->email ?? '')));
            $normalizedInputEmail = mb_strtolower(trim((string) ($this->email ?? '')));
            $requiresPasswordForEmail = $isEmailVerified && $normalizedInputEmail !== $normalizedCurrentEmail;
        @endphp

        {{-- Foto Profil --}}
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 pb-5 border-b border-gray-100">
            <div class="shrink-0">
                @if ($this->avatar && $this->avatar->isValid() && str_starts_with($this->avatar->getMimeType(), 'image/'))
                    <img src="{{ $this->avatar->temporaryUrl() }}" alt="Pratinjau avatar"
                        class="w-20 h-20 rounded-full object-cover border border-gray-200">
                @elseif ($hasAvatar)
                    <img src="{{ $avatarUrl }}" alt="{{ $currentUser->name }}"
                        class="w-20 h-20 rounded-full object-cover border border-gray-200">
                @else
                    <div
                        class="w-20 h-20 rounded-full bg-[#0046FF]/10 text-[#0046FF] text-xl font-bold flex items-center justify-center border border-gray-200">
                        {{ $initials ?: '?' }}
                    </div>
                @endif
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-3 mb-1.5">
                    <label class="block text-sm font-semibold text-black">Foto Profil</label>
                    @if ($hasAvatar)
                        <button wire:click="removeAvatar" type="button"
                            class="text-xs font-semibold text-red-600 hover:underline shrink-0"
                            title="Hapus foto profil">
                            Hapus Foto
                        </button>
                    @endif
                </div>
                <input type="file" wire:model="avatar" accept="image/jpeg,image/png,image/webp"
                    class="block w-full text-sm text-gray-500 file:btn file:btn-sm file:btn-outline file:mr-2 file:text-sm file:font-semibold" />
                <p class="mt-1.5 text-xs text-gray-500">JPG, PNG, atau WEBP, maksimal 2 MB</p>
                <p wire:loading wire:target="avatar" class="mt-1 text-xs font-medium text-[#0046FF]">Mengunggah foto...
                </p>
            </div>
        </div>

        {{-- Data Diri --}}
        <div>
            <label class="block text-sm font-semibold text-black mb-1.5">Nama Lengkap</label>
            <x-mary-input wire:model="name" icon="o-identification" placeholder="Masukkan nama lengkap..." required
                autofocus autocomplete="name"
                class="input-md bg-gray-50/50 border-gray-200 text-black placeholder-gray-400 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />
        </div>

        <div wire:poll.visible.10s="syncEmailState" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                <label class="block text-sm font-semibold text-black">Alamat Email</label>
                @if ($hasPendingEmail)
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                        <x-mary-icon name="o-clock" class="w-3 h-3" />
                        Menunggu Konfirmasi
                    </span>
                @elseif (filled($currentUser->email) && $isEmailVerified)
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800 border border-green-200">
                        <x-mary-icon name="o-check-circle" class="w-3 h-3" />
                        Terverifikasi
                    </span>
                @elseif (filled($currentUser->email) && ! $isEmailVerified)
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                        <x-mary-icon name="o-exclamation-circle" class="w-3 h-3" />
                        Belum Terverifikasi
                    </span>
                @endif
            </div>

            @if ($emailResetByAdminNotice && blank($currentUser->email))
                <div class="p-3 rounded-lg bg-red-50 border border-red-200 mb-3">
                    <p class="text-sm text-red-800 leading-relaxed">
                        Alamat email akun Anda telah direset menjadi kosong oleh Superadmin. Akun tetap dapat login
                        menggunakan Username/NPSN dan kata sandi. Anda dapat mengisi alamat email baru pada kolom di bawah
                        jika diperlukan.
                    </p>
                </div>
            @elseif ($hasPendingEmail)
                <div class="p-3 rounded-lg bg-blue-50 border border-blue-200 mb-3">
                    <p class="text-xs text-blue-800 leading-relaxed mb-2">
                        Permintaan perubahan email ke <strong>{{ e($currentUser->pending_email) }}</strong> sedang menunggu konfirmasi.
                        Silakan cek inbox email terverifikasi saat ini ({{ e($currentUser->email) }}) dan klik tautan konfirmasi yang telah dikirim.
                    </p>
                    <div class="flex items-center gap-2">
                        <button wire:click="resendPendingEmailChange" type="button"
                            class="mt-1.5 text-xs font-semibold text-[#0046FF] underline underline-offset-2 hover:text-[#0038cc]">
                            Kirim Ulang Konfirmasi
                        </button>
                        <button wire:click="cancelPendingEmailChange" type="button"
                            class="mt-1.5 text-xs font-semibold text-red-600 underline underline-offset-2 hover:text-[#b91c1c]">
                            Batalkan
                        </button>
                    </div>
                </div>
            @elseif (filled($currentUser->email) && ! $isEmailVerified)
                <div class="p-3 rounded-lg bg-blue-50 border border-blue-200 mb-3">
                    <p class="text-xs text-blue-800 leading-relaxed mb-2.5">
                        Alamat email Anda belum terverifikasi. Silakan periksa kotak masuk email atau kirim ulang tautan verifikasi.
                    </p>
                    <button wire:click="sendVerification" type="button"
                        class="mt-2.5 text-xs font-semibold text-[#0046FF] underline underline-offset-2 hover:text-[#0038cc]">
                        Kirim Ulang Email Verifikasi
                    </button>
                </div>
            @endif

            <x-mary-input wire:model.live.debounce.250ms="email" type="email" icon="o-envelope" placeholder="nama@email.com"
                autocomplete="email"
                class="input-md bg-gray-50/50 border-gray-200 text-black placeholder-gray-400 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />

            @if ($requiresPasswordForEmail)
                <div class="mt-2">
                    <label class="block text-sm font-semibold text-black mb-1.5">Kata Sandi Saat Ini</label>
                    <p class="text-xs text-gray-500 mb-1">
                        Kata sandi wajib diisi saat mengubah alamat email.
                    </p>
                    <x-mary-input wire:model="current_password" type="password" icon="o-lock-closed" placeholder="••••••••"
                        autocomplete="current-password"
                        class="input-md bg-gray-50/50 border-gray-200 text-black placeholder-gray-400 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />
                </div>
            @endif
        </div>

        @if ($this->canEditPhone())
            <div>
                @if ($currentUser->isSchool())
                    <label class="block text-sm font-semibold text-black mb-1.5">Nomor WhatsApp Cadangan</label>
                    <x-mary-input wire:model="phone" icon="o-phone" placeholder="081234567890" autocomplete="tel"
                        class="input-md bg-gray-50/50 border-gray-200 text-black placeholder-gray-400 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />
                    <p class="mt-1.5 text-xs text-gray-500">
                        {{ __('Nomor WhatsApp resmi sekolah belum terdaftar. Isi nomor WA aktif di sini sebagai penerima cadangan notifikasi pengadaan.') }}
                    </p>
                @else
                    <label class="block text-sm font-semibold text-black mb-1.5">Nomor HP Pribadi</label>
                    <x-mary-input wire:model="phone" icon="o-phone" placeholder="081234567890" autocomplete="tel"
                        class="input-md bg-gray-50/50 border-gray-200 text-black placeholder-gray-400 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />
                    <p class="mt-1.5 text-xs text-gray-500">
                        {{ __('Nomor telepon ponsel pribadi Anda. Kosongkan untuk menghapus.') }}
                    </p>
                @endif
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-3 pt-5 border-t border-gray-100">
            <x-mary-button label="Simpan Perubahan" type="submit" icon="o-check"
                class="bg-[#0046FF] hover:bg-[#0038cc] text-white border-none rounded-xl font-bold px-6 shadow-sm"
                spinner="updateProfileInformation" />
            <x-action-message
                class="text-sm font-semibold text-[#0046FF] flex items-center gap-1 bg-[#0046FF]/10 px-3 py-1.5 rounded-lg border border-[#0046FF]/20"
                on="profile-updated">
                <x-mary-icon name="o-check-circle" class="w-4 h-4" />
                {{ __('Data profil tersimpan.') }}
            </x-action-message>
        </div>
    </x-mary-form>
</section>
