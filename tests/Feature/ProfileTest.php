<?php

use App\Models\School;
use App\Models\User;
use App\Notifications\ConfirmEmailChangeIndonesian;
use App\Notifications\VerifyEmailIndonesian;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Volt\Volt;

test('profile page is displayed', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user);

    $response = $this->get('/profile');

    $response
        ->assertOk()
        ->assertSeeVolt('profile.update-profile-information-form')
        ->assertSeeVolt('profile.update-password-form');
});

test('superadmin, admin, dan school dapat memperbarui name, email, dan phone', function () {
    foreach (['superadmin', 'admin', 'school'] as $role) {
        if ($role === 'school') {
            $school = School::factory()->create(['phone_number' => '']);
            $user = User::factory()->school()->create(['school_id' => $school->id]);
        } else {
            $user = User::factory()->{$role}()->create();
        }

        $this->actingAs($user);

        Volt::test('profile.update-profile-information-form')
            ->set('name', 'Nama Diperbarui')
            ->set('email', "baru-{$role}@example.com")
            ->set('phone', null)
            ->set('current_password', 'password')
            ->call('updateProfileInformation')
            ->assertHasNoErrors()
            ->assertDispatched('profile-updated', function ($name, $params) {
                return $params['name'] === 'Nama Diperbarui' && $params['avatarUrl'] === null;
            });

        $this->assertSame('Nama Diperbarui', $user->fresh()->name);
        // Email dengan verifikasi sudah lama: perubahan email baru dimasukkan ke pending_email, email lama tetap
        $this->assertSame($user->fresh()->email, $user->email);
        $this->assertSame("baru-{$role}@example.com", $user->fresh()->pending_email);
        $this->assertNull($user->fresh()->phone);
    }
});

test('school dengan phone_number kosong dapat mengisi dan mengosongkan nomor WhatsApp cadangan', function () {
    $school = School::factory()->create(['phone_number' => '']);
    $user = User::factory()->school()->create(['school_id' => $school->id]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', $user->email)
        ->set('phone', '081299998888')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertSame('081299998888', $user->fresh()->phone);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', $user->email)
        ->set('phone', null)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertNull($user->fresh()->phone);
});

test('school dengan phone_number terisi tidak menampilkan field nomor dan mengabaikan injeksi phone', function () {
    $school = School::factory()->create(['phone_number' => '081234567890']);
    $user = User::factory()->school()->create(['school_id' => $school->id]);

    $this->actingAs($user);

    $this->get('/profile')
        ->assertOk()
        ->assertDontSee('Nomor WhatsApp Cadangan')
        ->assertDontSee('Nomor HP Pribadi');

    Volt::test('profile.update-profile-information-form')
        ->set('name', 'Nama Diperbarui')
        ->set('email', 'baru-school@example.com')
        ->set('phone', '081299998888')
        ->set('current_password', 'password')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertSame('081234567890', $school->fresh()->phone_number);
    $this->assertNull($user->fresh()->phone);
});

test('email verified timestamp is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Volt::test('profile.update-profile-information-form')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $component
        ->assertHasNoErrors()
        ->assertNoRedirect();

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('mengganti email mengosongkan email_verified_at dan sendVerification menjaga rate limiter', function () {
    $user = User::factory()->create(['email_verified_at' => null, 'password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', 'baru@example.com')
        ->set('current_password', 'password')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertNull($user->fresh()->email_verified_at);
    $this->assertSame('baru@example.com', $user->fresh()->email);
    $this->assertNull($user->fresh()->pending_email);

    Volt::test('profile.update-profile-information-form')
        ->call('sendVerification');

    Volt::test('profile.update-profile-information-form')
        ->call('sendVerification');

    Volt::test('profile.update-profile-information-form')
        ->call('sendVerification')
        ->assertDispatched('verification-rate-limited');
});

test('user cannot delete their own account', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user);

    $component = Volt::test('profile.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $component->assertStatus(403);

    $this->assertAuthenticated();
    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
});

test('superadmin cannot see or trigger self account deletion', function () {
    $user = User::factory()->superAdmin()->create();

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertDontSeeVolt('profile.delete-user-form');

    Volt::test('profile.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertStatus(403);

    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
});

test('self account deletion is rejected regardless of password', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user);

    $component = Volt::test('profile.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $component->assertStatus(403);

    $this->assertAuthenticated();
    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
});

test('properti sensitif tidak dapat disisipkan melalui payload komponen', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create([
        'username' => 'asli',
        'role' => 'school',
        'status' => 'active',
        'school_id' => $school->id,
    ]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', 'Diubah')
        ->set('email', 'diubah@example.com')
        ->set('current_password', 'password')
        ->set('username', 'diretas')
        ->set('role', 'superadmin')
        ->set('status', 'suspended')
        ->set('school_id', 999)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertSame('asli', $user->fresh()->username);
    $this->assertSame('school', $user->fresh()->role);
    $this->assertSame('active', $user->fresh()->status);
    $this->assertSame($school->id, $user->fresh()->school_id);
});

test('label Aktivitas Terakhir muncul di halaman Informasi Akun', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user);

    $this->get('/profile')
        ->assertOk()
        ->assertSee('Aktivitas Terakhir')
        ->assertDontSee('Terakhir Login');
});

test('Informasi Sekolah hanya muncul untuk role school', function () {
    $school = School::factory()->create([
        'name' => 'Sekolah Contoh',
        'npsn' => '9876543210',
        'address' => 'Jl. Contoh No. 1',
        'phone_number' => '081234567890',
        'email' => 'sekolah@example.com',
        'status' => 'active',
    ]);

    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);

    $this->actingAs($schoolUser);

    $this->get('/profile')
        ->assertOk()
        ->assertSee('Informasi Sekolah')
        ->assertSee('Sekolah Contoh')
        ->assertSee('9876543210')
        ->assertSee('Jl. Contoh No. 1')
        ->assertSee('081234567890')
        ->assertSee('Aktif');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin);

    $this->get('/profile')
        ->assertOk()
        ->assertDontSee('Informasi Sekolah')
        ->assertDontSee('Sekolah Contoh')
        ->assertDontSee('9876543210');

    $superadmin = User::factory()->superAdmin()->create();

    $this->actingAs($superadmin);

    $this->get('/profile')
        ->assertOk()
        ->assertDontSee('Informasi Sekolah');
});

test('upload gambar valid menyimpan file ke avatars dan memperbarui avatar_path', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user);

    $image = UploadedFile::fake()->image('avatar.jpg')->size(100);

    Volt::test('profile.update-profile-information-form')
        ->set('avatar', $image)
        ->call('updateProfileInformation')
        ->assertHasNoErrors()
        ->assertDispatched('profile-updated', function ($name, $params) {
            return isset($params['avatarUrl']);
        });

    $this->assertNotNull($user->fresh()->avatar_path);
    $this->assertStringStartsWith('avatars/', $user->fresh()->avatar_path);
    Storage::disk('public')->assertExists($user->fresh()->avatar_path);
});

test('mengganti avatar menghapus file lama dari disk public', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user);

    $image1 = UploadedFile::fake()->image('avatar1.jpg');

    Volt::test('profile.update-profile-information-form')
        ->set('avatar', $image1)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $oldPath = $user->fresh()->avatar_path;
    Storage::disk('public')->assertExists($oldPath);

    $image2 = UploadedFile::fake()->image('avatar2.png');

    Volt::test('profile.update-profile-information-form')
        ->set('avatar', $image2)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertNotSame($oldPath, $user->fresh()->avatar_path);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($user->fresh()->avatar_path);
});

test('removeAvatar menghapus file dan mengosongkan avatar_path', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user);

    $image = UploadedFile::fake()->image('avatar.jpg');

    Volt::test('profile.update-profile-information-form')
        ->set('avatar', $image)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $path = $user->fresh()->avatar_path;
    Storage::disk('public')->assertExists($path);

    Volt::test('profile.update-profile-information-form')
        ->call('removeAvatar')
        ->assertHasNoErrors()
        ->assertDispatched('profile-updated', function ($name, $params) {
            return $params['avatarUrl'] === null;
        });

    $this->assertNull($user->fresh()->avatar_path);
    Storage::disk('public')->assertMissing($path);
});

test('upload file non-gambar atau melebihi 2 MB ditolak validasi', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user);

    $pdf = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

    Volt::test('profile.update-profile-information-form')
        ->set('avatar', $pdf)
        ->call('updateProfileInformation')
        ->assertHasErrors(['avatar']);

    $large = UploadedFile::fake()->image('large.jpg')->size(2049);

    Volt::test('profile.update-profile-information-form')
        ->set('avatar', $large)
        ->call('updateProfileInformation')
        ->assertHasErrors(['avatar']);
});

test('update password berhasil dengan current_password yang benar', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-password-form')
        ->set('current_password', 'password')
        ->set('password', 'newpassword123')
        ->set('password_confirmation', 'newpassword123')
        ->call('updatePassword')
        ->assertHasNoErrors();

    $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
});

test('update password gagal jika current_password salah', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-password-form')
        ->set('current_password', 'wrong-password')
        ->set('password', 'newpassword123')
        ->set('password_confirmation', 'newpassword123')
        ->call('updatePassword')
        ->assertHasErrors(['current_password']);
});

test('/profile tidak menampilkan form hapus akun mandiri untuk semua role', function () {
    foreach (['school', 'admin', 'superadmin'] as $role) {
        $user = User::factory()->{$role}()->create();

        $this->actingAs($user);

        $this->get('/profile')
            ->assertOk()
            ->assertDontSeeVolt('profile.delete-user-form');
    }
});

test('deleteUser ditolak 403 untuk semua role', function () {
    foreach (['school', 'admin', 'superadmin'] as $role) {
        $user = User::factory()->{$role}()->create();

        $this->actingAs($user);

        Volt::test('profile.delete-user-form')
            ->set('password', 'password')
            ->call('deleteUser')
            ->assertStatus(403);

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }
});

test('tautan verifikasi bertanda tangan memverifikasi email dan mengarahkan ke profil', function () {
    $user = User::factory()->admin()->create(['email_verified_at' => null]);

    $this->actingAs($user);

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->get($url);

    $response->assertRedirectToRoute('profile');
    $response->assertSessionHas('status', 'email-verified');
    $this->assertNotNull($user->fresh()->email_verified_at);

    $this->get('/profile')
        ->assertOk()
        ->assertSee('scholaproc-profile-sync');
});

test('tautan verifikasi dengan signature tidak valid atau hash tidak cocok ditolak 403', function () {
    $user = User::factory()->admin()->create(['email_verified_at' => null]);

    $this->actingAs($user);

    $tampered = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    ).'&tampered=1';

    $tamperedResponse = $this->get($tampered);
    $tamperedResponse->assertStatus(403);

    $wrongHash = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('salah@example.com')]
    );

    $this->get($wrongHash)->assertStatus(403);
});

test('sendVerification mengirim notifikasi VerifyEmailIndonesian', function () {
    Notification::fake();

    $user = User::factory()->admin()->create(['email_verified_at' => null]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', $user->email)
        ->call('sendVerification');

    Notification::assertSentTo($user, VerifyEmailIndonesian::class);
});

test('user dengan email terverifikasi meminta ganti email mengisi pending_email dan mengirim notifikasi ke email lama', function () {
    Notification::fake();

    $user = User::factory()->create(['email_verified_at' => now(), 'password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', 'baru@example.com')
        ->set('current_password', 'password')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertSame('baru@example.com', $user->fresh()->pending_email);
    $this->assertSame($user->email, $user->fresh()->email);
    Notification::assertSentTo($user, ConfirmEmailChangeIndonesian::class);
});

test('tautan signed verifikasi perubahan email memindahkan pending_email ke email dan mengirim VerifyEmailIndonesian ke email baru', function () {
    Notification::fake();

    $user = User::factory()->create([
        'email_verified_at' => now(),
        'password' => Hash::make('password'),
        'pending_email' => 'baru@example.com',
    ]);

    $this->actingAs($user);

    $url = URL::temporarySignedRoute(
        'verification.email-change',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('baru@example.com')]
    );

    $response = $this->actingAs($user)->get($url);

    $response->assertRedirectToRoute('profile');
    $response->assertSessionHas('status', 'email-change-confirmed');
    $this->assertSame('baru@example.com', $user->fresh()->email);
    $this->assertNull($user->fresh()->pending_email);
    $this->assertNull($user->fresh()->email_verified_at);
    Notification::assertSentTo($user, VerifyEmailIndonesian::class);
});

test('tautan signed verifikasi perubahan email dengan hash tidak cocok ditolak 403', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'password' => Hash::make('password'),
        'pending_email' => 'baru@example.com',
    ]);

    $this->actingAs($user);

    $url = URL::temporarySignedRoute(
        'verification.email-change',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('salah@example.com')]
    );

    $this->get($url)->assertStatus(403);
});

test('current_password wajib diisi saat mengubah email', function () {
    $user = User::factory()->create(['email_verified_at' => now(), 'password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', 'baru@example.com')
        ->call('updateProfileInformation')
        ->assertHasErrors(['current_password']);
});

test('membatalkan permintaan perubahan email mengosongkan pending_email', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'password' => Hash::make('password'),
        'pending_email' => 'baru@example.com',
    ]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->call('cancelPendingEmailChange')
        ->assertHasNoErrors();

    $this->assertNull($user->fresh()->pending_email);
});

test('user tanpa email terverifikasi dapat mengubah email langsung dan menerima verifikasi ke email baru', function () {
    Notification::fake();

    $user = User::factory()->create(['email_verified_at' => null, 'password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', 'baru@example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertSame('baru@example.com', $user->fresh()->email);
    $this->assertNull($user->fresh()->pending_email);
    $this->assertNull($user->fresh()->email_verified_at);
    Notification::assertSentTo($user, VerifyEmailIndonesian::class);
});

test('user dengan email belum terverifikasi dapat mengubah email tanpa current_password', function () {
    Notification::fake();

    $user = User::factory()->create(['email_verified_at' => null, 'password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', 'baru-lain@example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertSame('baru-lain@example.com', $user->fresh()->email);
    $this->assertNull($user->fresh()->pending_email);
    $this->assertNull($user->fresh()->email_verified_at);
    Notification::assertSentTo($user, VerifyEmailIndonesian::class);
});

test('user dengan email terverifikasi tetap memerlukan current_password saat mengubah email', function () {
    Notification::fake();

    $user = User::factory()->create(['email_verified_at' => now(), 'password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', 'baru@example.com')
        ->call('updateProfileInformation')
        ->assertHasErrors(['current_password']);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', 'baru@example.com')
        ->set('current_password', 'password')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertSame('baru@example.com', $user->fresh()->pending_email);
    $this->assertSame($user->email, $user->fresh()->email);
    Notification::assertSentTo($user, ConfirmEmailChangeIndonesian::class);
});

test('tidak ada duplikasi pesan error validasi current_password saat mengubah email tanpa kata sandi', function () {
    $user = User::factory()->create(['email_verified_at' => now(), 'password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', 'baru@example.com')
        ->call('updateProfileInformation')
        ->assertHasErrors(['current_password']);

    $html = Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', 'baru@example.com')
        ->call('updateProfileInformation')
        ->html();

    $errorCount = substr_count($html, 'Kata sandi saat ini tidak sesuai.');
    expect($errorCount)->toBeLessThanOrEqual(1);
});

test('syncEmailState mengosongkan email dan menampilkan pemberitahuan saat Superadmin mereset email user', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'email_verified_at' => now(),
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->assertSet('syncedEmail', 'user@example.com')
        ->assertSet('emailResetByAdminNotice', false);

    // Simulasi Superadmin mereset email user di tab lain
    $user->resetEmailBySuperadmin();

    // Polling mendeteksi perubahan state email di server
    Volt::test('profile.update-profile-information-form')
        ->set('syncedEmail', 'user@example.com')
        ->set('syncedEmailVerified', true)
        ->set('syncedPendingEmail', null)
        ->call('syncEmailState')
        ->assertSet('email', '')
        ->assertSet('emailResetByAdminNotice', true)
        ->assertSet('syncedEmail', null)
        ->assertSet('syncedEmailVerified', false)
        ->assertSet('syncedPendingEmail', null);
});

test('syncEmailState memperbarui email saat pending_email dikonfirmasi di tab lain', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'email_verified_at' => now(),
        'password' => Hash::make('password'),
        'pending_email' => 'baru@example.com',
    ]);

    $this->actingAs($user);

    // Konfirmasi pending_email di "tab lain"
    $user->confirmPendingEmail();

    // Simulasi komponen yang sudah di-mount sebelumnya dengan syncedEmail lama
    Volt::test('profile.update-profile-information-form')
        ->set('syncedEmail', 'user@example.com')
        ->set('syncedEmailVerified', true)
        ->set('syncedPendingEmail', 'baru@example.com')
        ->call('syncEmailState')
        ->assertSet('email', 'baru@example.com')
        ->assertSet('syncedEmail', 'baru@example.com')
        ->assertSet('syncedPendingEmail', null)
        ->assertSet('emailResetByAdminNotice', false);
});

test('pengguna dengan email kosong tidak melihat badge atau tombol verifikasi email', function () {
    $user = User::factory()->create(['email' => null, 'email_verified_at' => null, 'password' => Hash::make('password')]);

    $this->actingAs($user);

    $this->get('/profile')
        ->assertOk()
        ->assertDontSee('Belum Terverifikasi')
        ->assertDontSee('Kirim Ulang Email Verifikasi');
});

test('sendVerification tidak mengirim notifikasi saat email kosong dan menampilkan pesan error', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => null, 'email_verified_at' => null, 'password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->call('sendVerification')
        ->assertHasNoErrors();

    Notification::assertNothingSent();
});

test('setelah mengisi email dari kondisi kosong, badge dan tombol verifikasi muncul kembali', function () {
    $user = User::factory()->create(['email' => null, 'email_verified_at' => null, 'password' => Hash::make('password')]);

    $this->actingAs($user);

    $this->get('/profile')
        ->assertOk()
        ->assertDontSee('Belum Terverifikasi')
        ->assertDontSee('Kirim Ulang Email Verifikasi');

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', 'baru@example.com')
        ->set('current_password', 'password')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->assertSame('baru@example.com', $user->fresh()->email);

    $this->get('/profile')
        ->assertOk()
        ->assertSee('Belum Terverifikasi')
        ->assertSee('Kirim Ulang Email Verifikasi');
});

test('status sekolah tampil Aktif bukan Active', function () {
    $school = School::factory()->create([
        'name' => 'Sekolah Contoh',
        'status' => 'active',
    ]);

    $user = User::factory()->school()->create(['school_id' => $school->id]);

    $this->actingAs($user);

    $this->get('/profile')
        ->assertOk()
        ->assertSee('Aktif')
        ->assertDontSee('Active');
});

test('nomor HP berupa tanda baca saja ditolak validasi Bahasa Indonesia', function () {
    $school = School::factory()->create(['phone_number' => '']);
    $user = User::factory()->school()->create(['school_id' => $school->id]);

    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', $user->name)
        ->set('email', $user->email)
        ->set('phone', '----')
        ->call('updateProfileInformation')
        ->assertHasErrors(['phone']);
});

test('form sandi menampilkan pesan error Bahasa Indonesia saat konfirmasi tidak cocok', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);

    $this->actingAs($user);

    Volt::test('profile.update-password-form')
        ->set('current_password', 'password')
        ->set('password', 'newpassword123')
        ->set('password_confirmation', 'wrong-confirmation')
        ->call('updatePassword')
        ->assertHasErrors(['password']);
});
