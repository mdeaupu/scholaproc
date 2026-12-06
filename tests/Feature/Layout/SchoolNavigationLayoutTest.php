<?php

use App\Models\Notification;
use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Volt\Volt;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function createNavSchoolUser(): User
{
    $school = School::factory()->create();

    return User::factory()->create([
        'role' => 'school',
        'school_id' => $school->id,
    ]);
}

function createNavSchoolNotification(User $school, string $event = 'verified', array $overrides = []): Notification
{
    $pr = ProcurementRequest::factory()->create([
        'school_id' => $school->school_id,
    ]);

    return Notification::withoutEvents(fn () => Notification::factory()->create(array_merge([
        'procurement_request_id' => $pr->id,
        'event_type' => $event,
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
    ], $overrides)));
}

test('school user renders top-bar navigation menu and no admin sidebar items', function () {
    $user = User::factory()->school()->create();

    actingAs($user);

    $response = $this->followingRedirects()->get('/dashboard');

    $response
        ->assertOk()
        ->assertSeeVolt('layout.navigation')
        ->assertSee('Dashboard')
        ->assertSee('Pengadaan')
        ->assertSee('Notifikasi')
        ->assertDontSee('Anak Perusahaan')
        ->assertDontSee('MANAJEMEN')
        ->assertDontSee('MASTER DATA');
});

test('school user renders navigation menu on procurement requests page', function () {
    $user = User::factory()->school()->create();

    actingAs($user);

    $response = $this->followingRedirects()->get('/procurement-requests');

    $response
        ->assertOk()
        ->assertSeeVolt('layout.navigation')
        ->assertSee('Dashboard')
        ->assertSee('Pengadaan')
        ->assertSee('Notifikasi');
});

test('admin user renders full internal sidebar menu on dashboard', function () {
    $user = User::factory()->admin()->create();

    actingAs($user);

    $response = $this->followingRedirects()->get('/dashboard');

    $response
        ->assertOk()
        ->assertSeeVolt('layout.navigation')
        ->assertSee('Dashboard')
        ->assertSee('Pengadaan')
        ->assertSee('Laporan')
        ->assertSee('Notifikasi')
        ->assertDontSee('Anak Perusahaan')
        ->assertDontSee('Kategori Paket')
        ->assertDontSee('Aturan Pajak');
});

test('superadmin user renders full internal sidebar menu on dashboard', function () {
    $user = User::factory()->superAdmin()->create();

    actingAs($user);

    $response = $this->followingRedirects()->get('/dashboard');

    $response
        ->assertOk()
        ->assertSeeVolt('layout.navigation')
        ->assertSee('MANAJEMEN')
        ->assertSee('Sekolah')
        ->assertSee('Anak Perusahaan')
        ->assertSee('Admin')
        ->assertSee('Kategori Paket')
        ->assertSee('Aturan Pajak');
});

test('school navigation bell only shows unread notifications', function () {
    $school = createNavSchoolUser();
    actingAs($school);

    $unread = createNavSchoolNotification($school, 'verified', ['read_at' => null]);
    $read = createNavSchoolNotification($school, 'rejected', ['read_at' => now()]);

    $component = Volt::test('layout.navigation');

    $component->assertSee(Str::limit($unread->message_content, 50));
    $component->assertDontSee(Str::limit($read->message_content, 50));
});

test('school navigation bell shows empty state when zero unread notifications', function () {
    $school = createNavSchoolUser();
    actingAs($school);

    $component = Volt::test('layout.navigation');

    $component->assertSee('Tidak ada notifikasi terbaru');
    $component->assertSee('Lihat Semua Notifikasi');
    $component->assertDontSee('Tandai semua dibaca');
});

test('openNotification marks notification as read and redirects to procurement detail', function () {
    $school = createNavSchoolUser();
    actingAs($school);

    $notification = createNavSchoolNotification($school, 'verified', ['read_at' => null]);
    $prId = $notification->procurement_request_id;

    $component = Volt::test('layout.navigation');
    $component->call('openNotification', $notification->id);

    $component->assertRedirect(route('procurement.show', ['procurementRequest' => $prId]));
    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('markAllNotificationsAsRead marks all unread notifications as read', function () {
    $school = createNavSchoolUser();
    actingAs($school);

    createNavSchoolNotification($school, 'verified', ['read_at' => null]);
    createNavSchoolNotification($school, 'rejected', ['read_at' => null]);

    $component = Volt::test('layout.navigation');
    $component->call('markAllNotificationsAsRead');

    $component->assertDontSee('Tandai semua dibaca');
    expect(Notification::whereNull('read_at')->count())->toBe(0);
});

test('badge shows actual unread count beyond 15 item limit, dropdown list capped at 15', function () {
    $school = createNavSchoolUser();
    actingAs($school);

    for ($i = 0; $i < 17; $i++) {
        createNavSchoolNotification($school, 'verified', ['read_at' => null]);
    }

    $component = Volt::test('layout.navigation');

    // Badge should show actual count (17), not capped at 15
    $component->assertSee('17 Baru');

    // Mark first unread notification as read directly, then refresh to verify badge decreases
    $unread = Notification::unread()->whereIn('event_type', Notification::SCHOOL_EVENTS)
        ->whereHas('procurementRequest', fn ($q) => $q->where('school_id', $school->school_id))
        ->latest()->first();
    $unread->markAsRead();
    $component->call('refreshNotifications');

    $component->assertSee('16 Baru');
});

function createNavInternalNotification(User $user, string $event = 'submitted', array $overrides = []): Notification
{
    $pr = ProcurementRequest::factory()->create([
        'school_id' => $user->school_id ?? School::factory()->create()->id,
    ]);

    return Notification::withoutEvents(fn () => Notification::factory()->create(array_merge([
        'procurement_request_id' => $pr->id,
        'event_type' => $event,
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_INTERNAL,
    ], $overrides)));
}

test('internal navigation bell badge and item render for admin', function () {
    $user = User::factory()->admin()->create();
    actingAs($user);

    $unread = createNavInternalNotification($user, 'submitted', ['read_at' => null]);
    $read = createNavInternalNotification($user, 'receipt_recorded', ['read_at' => now()]);

    $component = Volt::test('layout.navigation');

    $component->assertSee(Str::limit($unread->message_content, 50));
    $component->assertDontSee(Str::limit($read->message_content, 50));
    $component->assertSee('1 Baru');
});

test('internal navigation bell badge and item render for superadmin', function () {
    $user = User::factory()->superAdmin()->create();
    actingAs($user);

    $unread = createNavInternalNotification($user, 'submitted', ['read_at' => null]);

    $component = Volt::test('layout.navigation');

    $component->assertSee(Str::limit($unread->message_content, 50));
    $component->assertSee('1 Baru');
});

test('internal navigation bell shows empty state when zero unread notifications', function () {
    $user = User::factory()->admin()->create();
    actingAs($user);

    $component = Volt::test('layout.navigation');

    $component->assertSee('Tidak ada notifikasi terbaru');
    $component->assertSee('Lihat Semua Notifikasi');
    $component->assertDontSee('Tandai semua dibaca');
});

test('internal openNotification marks notification as read and redirects to procurement detail', function () {
    $user = User::factory()->admin()->create();
    actingAs($user);

    $notification = createNavInternalNotification($user, 'submitted', ['read_at' => null]);
    $prId = $notification->procurement_request_id;

    $component = Volt::test('layout.navigation');
    $component->call('openNotification', $notification->id);

    $component->assertRedirect(route('procurement.show', ['procurementRequest' => $prId]));
    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('internal markAllNotificationsAsRead marks all unread notifications as read', function () {
    $user = User::factory()->superAdmin()->create();
    actingAs($user);

    createNavInternalNotification($user, 'submitted', ['read_at' => null]);
    createNavInternalNotification($user, 'receipt_recorded', ['read_at' => null]);

    $component = Volt::test('layout.navigation');
    $component->call('markAllNotificationsAsRead');

    $component->assertDontSee('Tandai semua dibaca');
    expect(Notification::inApp()->forInternal()->unread()->count())->toBe(0);
});

test('refreshNotifications via Reverb event updates unread badge and list for school', function () {
    $school = createNavSchoolUser();
    actingAs($school);

    $existing = createNavSchoolNotification($school, 'verified', ['read_at' => null]);

    $component = Volt::test('layout.navigation');
    $component->assertSee(Str::limit($existing->message_content, 50));

    $newNotification = createNavSchoolNotification($school, 'rejected', ['read_at' => null]);

    $component->call('refreshNotifications');

    $component->assertSee(Str::limit($newNotification->message_content, 50));
    $component->assertSee(Str::limit($existing->message_content, 50));
});
