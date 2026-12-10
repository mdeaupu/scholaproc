<?php

use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::middleware('guest')->group(function () {
    Volt::route('login', 'pages.auth.login')
        ->name('login');

    Volt::route('forgot-password', 'pages.auth.forgot-password')
        ->name('password.request');

    Volt::route('reset-password/{token}', 'pages.auth.reset-password')
        ->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Volt::route('confirm-password', 'pages.auth.confirm-password')
        ->name('password.confirm');

    Route::get('verify-email/{id}/{hash}', function (EmailVerificationRequest $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('profile')->with('status', 'email-already-verified');
        }

        $request->fulfill();

        return redirect()->route('profile')->with('status', 'email-verified');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

    Route::get('verify-email-change/{id}/{hash}', function (string $id, string $hash) {
        /** @var User $user */
        $user = auth()->user();

        if ((string) $user->getKey() !== (string) $id) {
            abort(403);
        }

        if (! $user->hasPendingEmail()) {
            abort(403);
        }

        if (! hash_equals(sha1((string) $user->pending_email), (string) $hash)) {
            abort(403);
        }

        if (User::where('email', $user->pending_email)->whereKeyNot($user->id)->exists()) {
            abort(403);
        }

        $user->confirmPendingEmail();

        return redirect()->route('profile')->with('status', 'email-change-confirmed');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.email-change');
});
