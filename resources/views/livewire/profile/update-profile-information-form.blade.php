<?php

use App\Models\User;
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

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $user = Auth::user();

        $this->name = $user->name;
        $this->email = $user->email ?? '';
        $this->phone = $user->phone;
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

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($this->canEditPhone()) {
            $rules['phone'] = ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'];
        }

        $validated = $this->validate($rules);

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

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name, avatarUrl: $this->avatarUrl(), initials: $this->initials());
    }

    public function sendVerification(): void
    {
        $user = Auth::user();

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
                @error('avatar')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Data Diri --}}
        <div>
            <label class="block text-sm font-semibold text-black mb-1.5">Nama Lengkap</label>
            <x-mary-input wire:model="name" icon="o-identification" placeholder="Masukkan nama lengkap..." required
                autofocus autocomplete="name"
                class="input-md bg-gray-50/50 border-gray-200 text-black placeholder-gray-400 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />
        </div>

        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                <label class="block text-sm font-semibold text-black">Alamat Email</label>
                @if ($isEmailVerified)
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800 border border-green-200">
                        <x-mary-icon name="o-check-circle" class="w-3 h-3" />
                        Terverifikasi
                    </span>
                @else
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                        <x-mary-icon name="o-exclamation-circle" class="w-3 h-3" />
                        Belum Terverifikasi
                    </span>
                @endif
            </div>
            <x-mary-input wire:model="email" type="email" icon="o-envelope" placeholder="nama@email.com"
                autocomplete="email"
                class="input-md bg-gray-50/50 border-gray-200 text-black placeholder-gray-400 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />
            @if (!$isEmailVerified)
                <div class="mt-2 p-3 rounded-lg bg-blue-50 border border-blue-200">
                    <p class="text-xs text-blue-800 leading-relaxed">
                        Alamat email baru belum terverifikasi. Harap verifikasi alamat email Anda sebelum melanjutkan.
                    </p>
                    <button wire:click="sendVerification" type="button"
                        class="mt-1.5 text-xs font-semibold text-[#0046FF] underline underline-offset-2 hover:text-[#0038cc]">
                        Kirim Ulang Email Verifikasi
                    </button>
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
