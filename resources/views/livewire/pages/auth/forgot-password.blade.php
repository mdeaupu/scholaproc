<?php

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $user = User::where('email', $this->email)->first();

        if (! $user) {
            $this->addError('email', 'Alamat email tidak terdaftar dalam sistem kami.');

            return;
        }

        if (! $user->isActive()) {
            $this->addError('email', 'Akun atau sekolah Anda berstatus tidak aktif. Silakan hubungi administrator.');

            return;
        }

        if ($user->isSchool() && (! $user->school || ! $user->school->isActive())) {
            $this->addError('email', 'Akun atau sekolah Anda berstatus tidak aktif. Silakan hubungi administrator.');

            return;
        }

        if (! $user->hasVerifiedEmail()) {
            $this->addError('email', 'Alamat email akun Anda belum terverifikasi. Silakan verifikasi email terlebih dahulu atau hubungi administrator.');

            return;
        }

        $status = Password::sendResetLink(
            $this->only('email')
        );

        if ($status === Password::RESET_THROTTLED) {
            $this->addError('email', 'Terlalu banyak percobaan. Silakan tunggu beberapa saat sebelum mencoba lagi.');

            return;
        }

        $this->reset('email');

        session()->flash('status', 'Tautan atur ulang kata sandi telah dikirimkan ke alamat email Anda. Silakan periksa kotak masuk atau folder spam.');
    }
}; ?>

<div class="w-full max-w-md mx-auto">
    <div class="text-center mb-8 flex flex-col items-center">
        <h2 class="text-2xl font-black tracking-tight text-black">
            {{ __('Lupa Kata Sandi') }}
        </h2>
        <p class="text-sm text-gray-500 mt-1.5">
            {{ __('Masukkan alamat email Anda dan kami akan mengirimkan tautan untuk mengatur ulang kata sandi Anda.') }}
        </p>
    </div>

    @if (session('status'))
        <x-mary-alert title="{{ session('status') }}" icon="o-information-circle"
            class="alert-info bg-white text-[#0046FF] border-[#0046FF]/30 mb-6 text-sm rounded-xl border" />
    @endif

    <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-gray-100 p-5 sm:p-8 relative">
        <div class="absolute top-0 left-0 w-full h-1 bg-[#0046FF]"></div>
        <x-mary-form wire:submit="sendPasswordResetLink" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold text-black mb-1.5">
                    Alamat Email <span class="text-red-500 font-bold">*</span>
                </label>
                <x-mary-input wire:model="email" icon="o-envelope" placeholder="Masukkan alamat email..." type="email" required
                    autofocus autocomplete="email"
                    class="input-md bg-gray-50/50 border-gray-200 text-black placeholder-gray-400 focus:bg-white focus:border-[#0046FF] focus:ring-[#0046FF] rounded-xl" />
            </div>
            <div class="pt-4 mt-2 border-t border-gray-100">
                <x-mary-button label="Kirim Tautan Atur Ulang Kata Sandi" type="submit" icon-right="o-arrow-right"
                    class="btn w-full bg-[#0046FF] hover:opacity-90 text-white border-[#0046FF] rounded-xl font-bold tracking-wide shadow-sm transition-all duration-200"
                    spinner="sendPasswordResetLink" />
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
