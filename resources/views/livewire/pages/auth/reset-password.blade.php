<?php

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    #[Locked]
    public string $token = '';

    #[Locked]
    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(string $token, ?string $email = null): void
    {
        $this->token = $token;

        $this->email = $email ?? request()->string('email') ?? '';
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::where('email', $this->email)->first();

        if (! $user) {
            $this->addError('email', 'Akun dengan alamat email ini tidak ditemukan.');

            return;
        }

        if (! $user->isActive()) {
            $this->addError('email', 'Akun atau sekolah Anda berstatus tidak aktif. Silakan hubungi administrator.');

            return;
        }

        if (! $user->hasVerifiedEmail()) {
            $this->addError('email', 'Alamat email akun Anda belum terverifikasi. Silakan verifikasi email terlebih dahulu atau hubungi administrator.');

            return;
        }

        if ($user->isSchool() && (! $user->school || ! $user->school->isActive())) {
            $this->addError('email', 'Akun atau sekolah Anda berstatus tidak aktif. Silakan hubungi administrator.');

            return;
        }

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                $user->terminateSessions();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        if ($status === Password::INVALID_TOKEN) {
            $this->addError('email', 'Tautan atur ulang kata sandi tidak valid atau telah kedaluwarsa.');

            return;
        }

        if ($status === Password::INVALID_USER) {
            $this->addError('email', 'Akun dengan alamat email ini tidak ditemukan.');

            return;
        }

        if ($status === Password::RESET_THROTTLED) {
            $this->addError('email', 'Terlalu banyak percobaan. Silakan tunggu beberapa saat sebelum mencoba lagi.');

            return;
        }

        if ($status != Password::PASSWORD_RESET) {
            $this->addError('email', 'Gagal mengatur ulang kata sandi. Silakan coba lagi nanti.');

            return;
        }

        Session::flash('status', 'Kata sandi Anda berhasil diperbarui. Silakan masuk menggunakan kata sandi baru.');

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div class="w-full max-w-md mx-auto">
    <div class="text-center mb-8 flex flex-col items-center">
        <h2 class="text-2xl font-black tracking-tight text-black">
            {{ __('Atur Ulang Kata Sandi') }}
        </h2>
        <p class="text-sm text-gray-500 mt-1.5">
            {{ __('Masukkan kata sandi baru untuk akun Anda.') }}
        </p>
    </div>

    @if (session('status'))
        <x-mary-alert title="{{ session('status') }}" icon="o-information-circle"
            class="alert-info bg-white text-[#0046FF] border-[#0046FF]/30 mb-6 text-sm rounded-xl border" />
    @endif

    <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-gray-100 p-6 sm:p-8 relative">
        <div class="absolute top-0 left-0 w-full h-1 bg-[#0046FF]"></div>
        <x-mary-form wire:submit="resetPassword" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold text-black mb-1.5">
                    Alamat Email <span class="text-red-500 font-bold">*</span>
                </label>
                <x-mary-input wire:model="email" icon="o-envelope" placeholder="Masukkan alamat email..." type="email" required readonly
                    autofocus autocomplete="username"
                    class="input-md bg-gray-50 text-gray-600 cursor-not-allowed border-gray-200 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />
            </div>
            <div class="mt-4">
                <label class="block text-sm font-semibold text-black mb-1.5">
                    Kata Sandi Baru <span class="text-red-500 font-bold">*</span>
                </label>
                <x-mary-input wire:model="password" icon="o-lock-closed" placeholder="Masukkan kata sandi baru..." type="password" required
                    autocomplete="new-password"
                    class="input-md bg-gray-50/50 border-gray-200 text-black placeholder-gray-400 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />
            </div>
            <div class="mt-4">
                <label class="block text-sm font-semibold text-black mb-1.5">
                    Konfirmasi Kata Sandi Baru <span class="text-red-500 font-bold">*</span>
                </label>
                <x-mary-input wire:model="password_confirmation" icon="o-lock-closed" placeholder="Konfirmasi kata sandi baru..." type="password" required
                    autocomplete="new-password"
                    class="input-md bg-gray-50/50 border-gray-200 text-black placeholder-gray-400 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />
            </div>
            <div class="pt-4 mt-2 border-t border-gray-100">
                <x-mary-button label="Simpan Kata Sandi Baru" type="submit" icon-right="o-arrow-right"
                    class="btn w-full bg-[#0046FF] hover:opacity-90 text-white border-[#0046FF] rounded-xl font-bold tracking-wide shadow-sm transition-all duration-200"
                    spinner="resetPassword" />
            </div>
        </x-mary-form>
    </div>

    <div class="mt-8 text-center">
        <a href="{{ route('login') }}" wire:navigate
            class="text-xs font-semibold text-[#FF8040] hover:text-[#0046FF] hover:underline transition-colors duration-200">
            {{ __('Kembali ke Halaman Login') }}
        </a>
    </div>
</div>
