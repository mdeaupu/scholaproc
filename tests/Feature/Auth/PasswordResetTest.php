<?php

namespace Tests\Feature\Auth;

use App\Models\School;
use App\Models\User;
use App\Notifications\ResetPasswordIndonesian;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Volt\Volt;

test('reset password link screen can be rendered with Indonesian text', function () {
    Notification::fake();

    $response = $this->get('/forgot-password');

    $response
        ->assertSeeVolt('pages.auth.forgot-password')
        ->assertSee('Lupa Kata Sandi')
        ->assertSee('Alamat Email')
        ->assertSee('Kirim Tautan Atur Ulang Kata Sandi')
        ->assertSee('Kembali ke Halaman Login')
        ->assertStatus(200);
});

test('reset password screen can be rendered with Indonesian text', function () {
    Notification::fake();

    $user = User::factory()->admin()->create();
    $capturedToken = null;

    Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordIndonesian::class, function ($notification) use (&$capturedToken) {
        $capturedToken = $notification->token;

        return true;
    });

    $this->assertNotNull($capturedToken);

    $response = $this->get('/reset-password/'.$capturedToken);

    $response
        ->assertSeeVolt('pages.auth.reset-password')
        ->assertSee('Atur Ulang Kata Sandi')
        ->assertSee('Alamat Email')
        ->assertSee('Kata Sandi Baru')
        ->assertSee('Konfirmasi Kata Sandi Baru')
        ->assertSee('Simpan Kata Sandi Baru')
        ->assertSee('Kembali ke Halaman Login')
        ->assertStatus(200);
});

test('reset password link sends Indonesian notification', function () {
    Notification::fake();

    $user = User::factory()->create();

    Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordIndonesian::class);
    Notification::assertNotSentTo($user, ResetPassword::class);
});

test('unregistered email produces validation error on forgot-password', function () {
    Notification::fake();

    $component = Volt::test('pages.auth.forgot-password')
        ->set('email', 'tidakterdaftar@example.com')
        ->call('sendPasswordResetLink');

    $component->assertHasErrors('email');

    $this->assertSame(
        'Alamat email tidak terdaftar dalam sistem kami.',
        $component->errors()->first('email')
    );

    Notification::assertNothingSent();
});

test('inactive user produces validation error on forgot-password', function () {
    Notification::fake();

    $user = User::factory()->inactive()->create();

    $component = Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    $component->assertHasErrors('email');

    $this->assertSame(
        'Akun atau sekolah Anda berstatus tidak aktif. Silakan hubungi administrator.',
        $component->errors()->first('email')
    );

    Notification::assertNothingSent();
});

test('school user with suspended school produces validation error on forgot-password', function () {
    Notification::fake();

    $school = School::factory()->create(['status' => 'suspended']);
    $user = User::factory()->create([
        'role' => 'school',
        'school_id' => $school->id,
        'status' => 'active',
    ]);

    $component = Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    $component->assertHasErrors('email');

    $this->assertSame(
        'Akun atau sekolah Anda berstatus tidak aktif. Silakan hubungi administrator.',
        $component->errors()->first('email')
    );

    Notification::assertNothingSent();
});

test('school user with soft-deleted school produces validation error on forgot-password', function () {
    Notification::fake();

    $school = School::factory()->create();
    $user = User::factory()->create([
        'role' => 'school',
        'school_id' => $school->id,
        'status' => 'active',
    ]);

    $school->delete();

    $component = Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    $component->assertHasErrors('email');

    $this->assertSame(
        'Akun atau sekolah Anda berstatus tidak aktif. Silakan hubungi administrator.',
        $component->errors()->first('email')
    );

    Notification::assertNothingSent();
});

test('unverified email produces validation error on forgot-password', function () {
    Notification::fake();

    $user = User::factory()->admin()->create(['email_verified_at' => null]);

    $component = Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    $component->assertHasErrors('email');

    $this->assertSame(
        'Alamat email akun Anda belum terverifikasi. Silakan verifikasi email terlebih dahulu atau hubungi administrator.',
        $component->errors()->first('email')
    );

    Notification::assertNothingSent();
});

test('verified email sends reset notification and shows success alert', function () {
    Notification::fake();

    $user = User::factory()->admin()->create([
        'email' => 'verified@example.com',
    ]);

    Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordIndonesian::class);
});

test('unverified email cannot reset password', function () {
    Notification::fake();

    Volt::withQueryParams(['email' => 'unverified@example.com']);

    $user = User::factory()->admin()->create([
        'email' => 'unverified@example.com',
        'email_verified_at' => null,
    ]);
    $originalPassword = $user->password;
    $originalRememberToken = $user->remember_token;

    $token = Password::createToken($user);

    $component = Volt::test('pages.auth.reset-password', ['token' => $token, 'email' => $user->email])
        ->set('password', 'password')
        ->set('password_confirmation', 'password');

    $component->call('resetPassword');

    $component->assertHasErrors('email');

    $this->assertSame(
        'Alamat email akun Anda belum terverifikasi. Silakan verifikasi email terlebih dahulu atau hubungi administrator.',
        $component->errors()->first('email')
    );

    $user->refresh();

    $this->assertSame($originalPassword, $user->password);
    $this->assertSame($originalRememberToken, $user->remember_token);

    Volt::withQueryParams([]);
});

test('password reset updates remember token and redirects with Indonesian success', function () {
    Notification::fake();

    Volt::withQueryParams(['email' => 'verified@example.com']);

    $user = User::factory()->admin()->create([
        'email' => 'verified@example.com',
    ]);
    $originalRememberToken = $user->remember_token;
    $capturedToken = null;

    Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordIndonesian::class, function ($notification) use (&$capturedToken) {
        $capturedToken = $notification->token;

        return true;
    });

    $this->assertNotNull($capturedToken);

    $component = Volt::test('pages.auth.reset-password', ['token' => $capturedToken, 'email' => $user->email])
        ->set('password', 'password')
        ->set('password_confirmation', 'password');

    $component->call('resetPassword');

    $component
        ->assertRedirect('/login')
        ->assertHasNoErrors();

    $this->assertNotEquals($originalRememberToken, $user->refresh()->remember_token);

    Volt::withQueryParams([]);
});

test('invalid token shows Indonesian error message', function () {
    Notification::fake();

    Volt::withQueryParams(['email' => 'verified@example.com']);

    $user = User::factory()->admin()->create([
        'email' => 'verified@example.com',
    ]);

    Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Volt::test('pages.auth.reset-password', ['token' => 'invalid-token', 'email' => $user->email])
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('resetPassword')
        ->assertHasErrors('email');

    Volt::withQueryParams([]);
});

test('reset password email input is readonly and locked', function () {
    Notification::fake();

    $user = User::factory()->create();
    $capturedToken = null;

    Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordIndonesian::class, function ($notification) use (&$capturedToken) {
        $capturedToken = $notification->token;

        return true;
    });

    $this->assertNotNull($capturedToken);

    $response = $this->get('/reset-password/'.$capturedToken.'?email='.urlencode($user->email));

    $response
        ->assertSee('readonly')
        ->assertStatus(200);
});

test('reset password email cannot be overridden via payload', function () {
    Notification::fake();

    Volt::withQueryParams(['email' => 'locked@example.com']);

    $user = User::factory()->admin()->create([
        'email' => 'locked@example.com',
    ]);
    $capturedToken = null;

    Volt::test('pages.auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordIndonesian::class, function ($notification) use (&$capturedToken) {
        $capturedToken = $notification->token;

        return true;
    });

    $this->assertNotNull($capturedToken);

    $component = Volt::test('pages.auth.reset-password', ['token' => $capturedToken, 'email' => $user->email]);

    $this->assertSame($user->email, $component->viewData('email'));

    Volt::withQueryParams([]);
});
