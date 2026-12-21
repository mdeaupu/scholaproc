<?php

use App\Livewire\Notification\NotificationInbox;
use App\Livewire\Notification\NotificationManager;
use App\Livewire\Procurement\ProcurementRequestDetail;
use App\Models\Notification;
use App\Models\ProcurementNegotiation;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\School;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function createSchoolUser(): User
{
    $school = School::factory()->create();

    return User::factory()->create([
        'role' => 'school',
        'school_id' => $school->id,
    ]);
}

function createSchoolNotification(User $school, string $event = 'verified', array $overrides = []): Notification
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

test('school user can access notification inbox page', function () {
    $school = createSchoolUser();
    actingAs($school);

    Livewire::test(NotificationInbox::class)
        ->assertStatus(200)
        ->assertViewHas('notifications');
});

test('admin can access notification inbox page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    actingAs($admin);

    Livewire::test(NotificationInbox::class)
        ->assertStatus(200)
        ->assertViewHas('notifications');
});

test('superadmin can access notification inbox page', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    actingAs($superadmin);

    Livewire::test(NotificationInbox::class)
        ->assertStatus(200)
        ->assertViewHas('notifications');
});

test('notification inbox only shows school-related notifications', function () {
    $school = createSchoolUser();
    actingAs($school);

    $schoolNotification = createSchoolNotification($school, 'verified');
    $otherSchoolNotification = createSchoolNotification($school, 'rejected');

    $otherSchool = createSchoolUser();
    $adminNotification = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => ProcurementRequest::factory()->create(['school_id' => $otherSchool->school_id])->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_INTERNAL,
    ]));

    Livewire::test(NotificationInbox::class)
        ->assertViewHas('notifications', function ($notifications) use ($schoolNotification, $otherSchoolNotification, $adminNotification) {
            $ids = $notifications->pluck('id')->toArray();

            return in_array($schoolNotification->id, $ids)
                && in_array($otherSchoolNotification->id, $ids)
                && ! in_array($adminNotification->id, $ids);
        });
});

test('notification inbox only shows school-allowed event types', function () {
    $school = createSchoolUser();
    actingAs($school);

    $verified = createSchoolNotification($school, 'verified');
    $rejected = createSchoolNotification($school, 'rejected');
    $completed = createSchoolNotification($school, 'completed');
    $submitted = createSchoolNotification($school, 'submitted');

    Livewire::test(NotificationInbox::class)
        ->assertViewHas('notifications', function ($notifications) use ($verified, $rejected, $completed, $submitted) {
            $ids = $notifications->pluck('id')->toArray();

            return in_array($verified->id, $ids)
                && in_array($rejected->id, $ids)
                && in_array($completed->id, $ids)
                && ! in_array($submitted->id, $ids);
        });
});

test('notification inbox shows unread count', function () {
    $school = createSchoolUser();
    actingAs($school);

    createSchoolNotification($school, 'verified');
    createSchoolNotification($school, 'rejected');
    createSchoolNotification($school, 'completed', ['read_at' => now()]);

    Livewire::test(NotificationInbox::class)
        ->assertViewHas('unreadCount', 2);
});

test('toggleRead marks unread notification as read', function () {
    $school = createSchoolUser();
    actingAs($school);

    $notification = createSchoolNotification($school, 'verified');

    Livewire::test(NotificationInbox::class)
        ->call('toggleRead', $notification->id)
        ->assertHasNoErrors();

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('toggleRead marks read notification as unread', function () {
    $school = createSchoolUser();
    actingAs($school);

    $notification = createSchoolNotification($school, 'verified', ['read_at' => now()]);

    Livewire::test(NotificationInbox::class)
        ->call('toggleRead', $notification->id)
        ->assertHasNoErrors();

    expect($notification->fresh()->read_at)->toBeNull();
});

test('showDetail opens modal and marks notification as read', function () {
    $school = createSchoolUser();
    actingAs($school);

    $notification = createSchoolNotification($school, 'verified');

    Livewire::test(NotificationInbox::class)
        ->call('showDetail', $notification->id)
        ->assertSet('showDetailModal', true)
        ->assertSet('detailNotification.id', $notification->id);

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('school user cannot toggle read on other school notification', function () {
    $school = createSchoolUser();
    $otherSchool = createSchoolUser();

    actingAs($school);

    $otherNotification = createSchoolNotification($otherSchool, 'verified');

    Livewire::test(NotificationInbox::class)
        ->call('toggleRead', $otherNotification->id)
        ->assertStatus(403);
});

test('school user cannot view detail of other school notification', function () {
    $school = createSchoolUser();
    $otherSchool = createSchoolUser();

    actingAs($school);

    $otherNotification = createSchoolNotification($otherSchool, 'verified');

    Livewire::test(NotificationInbox::class)
        ->call('showDetail', $otherNotification->id)
        ->assertStatus(403);
});

test('notification inbox hanya menampilkan notifikasi in_app untuk school', function () {
    $school = createSchoolUser();
    actingAs($school);

    $inApp = createSchoolNotification($school, 'verified', ['channel' => Notification::CHANNEL_IN_APP]);
    $whatsapp = createSchoolNotification($school, 'rejected', ['channel' => Notification::CHANNEL_WHATSAPP]);

    Livewire::test(NotificationInbox::class)
        ->assertViewHas('notifications', function ($notifications) use ($inApp, $whatsapp) {
            $ids = $notifications->pluck('id')->toArray();

            return in_array($inApp->id, $ids) && ! in_array($whatsapp->id, $ids);
        });
});

test('school inbox tidak merender dropdown filter channel dan tombol Refresh', function () {
    $school = createSchoolUser();
    actingAs($school);

    Livewire::test(NotificationInbox::class)
        ->assertDontSee('Semua Channel')
        ->assertDontSee('In-App')
        ->assertDontSee('WhatsApp')
        ->assertDontSee('Email')
        ->assertSee('Cari notifikasi...')
        ->assertDontSee('Refresh');
});

test('school inbox tidak pernah menampilkan notifikasi whatsapp atau email', function () {
    $school = createSchoolUser();
    actingAs($school);

    $inApp = createSchoolNotification($school, 'verified', ['channel' => Notification::CHANNEL_IN_APP]);
    $whatsapp = createSchoolNotification($school, 'rejected', ['channel' => Notification::CHANNEL_WHATSAPP]);

    Livewire::test(NotificationInbox::class)
        ->assertViewHas('notifications', function ($notifications) use ($inApp, $whatsapp) {
            $ids = $notifications->pluck('id')->toArray();

            return in_array($inApp->id, $ids) && ! in_array($whatsapp->id, $ids);
        });
});

test('admin inbox tidak merender dropdown filter kanal dan tombol Refresh', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    actingAs($admin);

    Livewire::test(NotificationInbox::class)
        ->assertDontSee('Semua Channel')
        ->assertDontSee('In-App')
        ->assertDontSee('WhatsApp')
        ->assertDontSee('Email')
        ->assertDontSee('Refresh');
});

test('superadmin inbox tidak merender dropdown filter kanal dan tombol Refresh', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    actingAs($superadmin);

    Livewire::test(NotificationInbox::class)
        ->assertDontSee('Semua Channel')
        ->assertDontSee('In-App')
        ->assertDontSee('WhatsApp')
        ->assertDontSee('Email')
        ->assertDontSee('Refresh');
});

test('admin inbox hanya menampilkan notifikasi in_app internal, tidak whatsapp atau email', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    actingAs($admin);

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $inAppInternal = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'verified',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_INTERNAL,
    ]));
    $whatsapp = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'delivery_recorded',
        'channel' => Notification::CHANNEL_WHATSAPP,
        'recipient' => $school->phone_number,
    ]));
    $email = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'verified',
        'channel' => Notification::CHANNEL_EMAIL,
        'recipient' => 'test@school.com',
    ]));

    Livewire::test(NotificationInbox::class)
        ->assertViewHas('notifications', function ($notifications) use ($inAppInternal, $whatsapp, $email) {
            $ids = $notifications->pluck('id')->toArray();

            return in_array($inAppInternal->id, $ids)
                && ! in_array($whatsapp->id, $ids)
                && ! in_array($email->id, $ids);
        });
});

test('superadmin inbox hanya menampilkan notifikasi in_app internal, tidak whatsapp atau email', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    actingAs($superadmin);

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $inAppInternal = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'verified',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_INTERNAL,
    ]));
    $whatsapp = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'delivery_recorded',
        'channel' => Notification::CHANNEL_WHATSAPP,
        'recipient' => $school->phone_number,
    ]));

    Livewire::test(NotificationInbox::class)
        ->assertViewHas('notifications', function ($notifications) use ($inAppInternal, $whatsapp) {
            $ids = $notifications->pluck('id')->toArray();

            return in_array($inAppInternal->id, $ids)
                && ! in_array($whatsapp->id, $ids);
        });
});

test('notification inbox can search by message content', function () {
    $school = createSchoolUser();
    actingAs($school);

    $notification = createSchoolNotification($school, 'verified', [
        'message_content' => 'Pengadaan ABC telah diverifikasi',
    ]);

    Livewire::test(NotificationInbox::class)
        ->set('search', 'ABC')
        ->assertViewHas('notifications', function ($notifications) use ($notification) {
            return $notifications->pluck('id')->contains($notification->id);
        });
});

test('submitted creates in_app internal notification only, no WhatsApp or email for admin', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    app(NotificationService::class)->notify($pr, 'submitted', [], $admin);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_INTERNAL)
        ->where('event_type', 'submitted')
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)->exists())->toBeFalse();
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('receipt_recorded creates in_app internal notification only, no WhatsApp or email for admin', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    app(NotificationService::class)->notify($pr, 'receipt_recorded', [], $admin);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_INTERNAL)
        ->where('event_type', 'receipt_recorded')
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)->exists())->toBeFalse();
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('invoiced creates in_app school only, no WhatsApp or email', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    app(NotificationService::class)->notify($pr, 'invoiced', [], $admin);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->where('event_type', 'invoiced')
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)->exists())->toBeFalse();
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('delivery_recorded creates in_app school + WhatsApp school with data-lengkap, no email', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $pr = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_PARTIALLY_RECEIVED,
    ]);

    app(NotificationService::class)->notify($pr, 'delivery_recorded', [
        'delivered_at' => now()->toDateTimeString(),
        'delivery_id' => 'DLV-001',
    ], $admin);

    $wa = Notification::where('channel', Notification::CHANNEL_WHATSAPP)
        ->where('recipient', $school->phone_number)
        ->where('event_type', 'delivery_recorded')
        ->where('procurement_request_id', $pr->id)
        ->first();

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->where('event_type', 'delivery_recorded')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect($wa)->not->toBeNull();
    expect($wa->message_content)->toContain('PEMBERITAHUAN PENGIRIMAN BARANG');
    expect($wa->message_content)->toContain($pr->packageCategory->name ?? '-');
    expect($wa->message_content)->toContain(route('procurement.show', ['procurementRequest' => $pr->id]));
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('completed creates in_app school + WhatsApp school with data-lengkap, no email', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_COMPLETED]);

    app(NotificationService::class)->notify($pr, 'completed', [], $admin);

    $wa = Notification::where('channel', Notification::CHANNEL_WHATSAPP)
        ->where('recipient', $school->phone_number)
        ->where('event_type', 'completed')
        ->where('procurement_request_id', $pr->id)
        ->first();

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->where('event_type', 'completed')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect($wa)->not->toBeNull();
    expect($wa->message_content)->toContain('PENGADAAN SELESAI');
    expect($wa->message_content)->toContain($pr->packageCategory->name ?? '-');
    expect($wa->message_content)->toContain(route('procurement.show', ['procurementRequest' => $pr->id]));
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('reminder command sends 1 WA digest for unread > 24h waiting-action notifications, marks reminded_at', function () {
    config(['services.waha.enabled' => true]);

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_PRICE_AGREED]);

    Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'price_agreed',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'status' => Notification::STATUS_SENT,
        'read_at' => null,
        'created_at' => now()->subHours(25),
    ]));

    $exitCode = Artisan::call('notifications:send-school-reminders');

    expect($exitCode)->toBe(0);

    $wa = Notification::where('channel', Notification::CHANNEL_WHATSAPP)
        ->where('event_type', 'school_reminder_digest')
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->first();

    expect($wa)->not->toBeNull();
    expect($wa->message_content)->toContain('#'.$pr->id);
    expect($wa->message_content)->toContain($pr->packageCategory->name ?? '-');

    // reminded_at should be set on the in_app notification
    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('procurement_request_id', $pr->id)
        ->whereNotNull('reminded_at')
        ->exists())->toBeTrue();
});

test('reminder command does not re-send when reminded_at already set', function () {
    config(['services.waha.enabled' => true]);

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_PRICE_AGREED]);

    $inApp = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'price_agreed',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'status' => Notification::STATUS_SENT,
        'read_at' => null,
        'reminded_at' => now(),
        'created_at' => now()->subHours(25),
    ]));

    Artisan::call('notifications:send-school-reminders');

    $waCount = Notification::where('channel', Notification::CHANNEL_WHATSAPP)
        ->where('event_type', 'school_reminder_digest')
        ->count();

    expect($waCount)->toBe(0);
});

test('reminder command does not send when notification already read', function () {
    config(['services.waha.enabled' => true]);

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_PRICE_AGREED]);

    Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'price_agreed',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'status' => Notification::STATUS_SENT,
        'read_at' => now(),
        'created_at' => now()->subHours(25),
    ]));

    Artisan::call('notifications:send-school-reminders');

    $waCount = Notification::where('channel', Notification::CHANNEL_WHATSAPP)
        ->where('event_type', 'school_reminder_digest')
        ->count();

    expect($waCount)->toBe(0);
});

test('reminder command does not send when notification is less than 24h old', function () {
    config(['services.waha.enabled' => true]);

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_PRICE_AGREED]);

    Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'price_agreed',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'status' => Notification::STATUS_SENT,
        'read_at' => null,
        'created_at' => now()->subHours(2),
    ]));

    Artisan::call('notifications:send-school-reminders');

    $waCount = Notification::where('channel', Notification::CHANNEL_WHATSAPP)
        ->where('event_type', 'school_reminder_digest')
        ->count();

    expect($waCount)->toBe(0);
});

test('reminder command does not send when waha.enabled is false', function () {
    config(['services.waha.enabled' => false]);

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_PRICE_AGREED]);

    Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'price_agreed',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'status' => Notification::STATUS_SENT,
        'read_at' => null,
        'created_at' => now()->subHours(25),
    ]));

    $exitCode = Artisan::call('notifications:send-school-reminders');

    expect($exitCode)->toBe(0);
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)->count())->toBe(0);
});

test('negotiation_offer from school goes to internal, from admin goes to school', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $schoolUser = User::factory()->create(['role' => 'school', 'school_id' => $school->id]);

    $prFromSchool = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $itemFromSchool = ProcurementRequestItem::factory()->create(['procurement_request_id' => $prFromSchool->id]);
    $negotiationFromSchool = ProcurementNegotiation::factory()->fromSchool()->create([
        'procurement_request_item_id' => $itemFromSchool->id,
    ]);

    $prFromAdmin = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $itemFromAdmin = ProcurementRequestItem::factory()->create(['procurement_request_id' => $prFromAdmin->id]);
    $negotiationFromAdmin = ProcurementNegotiation::factory()->fromAdmin()->create([
        'procurement_request_item_id' => $itemFromAdmin->id,
    ]);

    app(NotificationService::class)->notify($prFromSchool, 'negotiation_offer', [
        'item' => $itemFromSchool,
        'negotiation' => $negotiationFromSchool,
        'offered_by' => ProcurementNegotiation::OFFERED_BY_SCHOOL,
    ], $schoolUser);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_INTERNAL)
        ->where('event_type', 'negotiation_offer')
        ->where('procurement_request_id', $prFromSchool->id)
        ->exists())->toBeTrue();

    app(NotificationService::class)->notify($prFromAdmin, 'negotiation_offer', [
        'item' => $itemFromAdmin,
        'negotiation' => $negotiationFromAdmin,
    ], $admin);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->where('event_type', 'negotiation_offer')
        ->where('procurement_request_id', $prFromAdmin->id)
        ->exists())->toBeTrue();

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_INTERNAL)
        ->where('procurement_request_id', $prFromAdmin->id)
        ->exists())->toBeFalse();
    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->where('procurement_request_id', $prFromSchool->id)
        ->exists())->toBeFalse();
});

test('shared read status: admin marks internal notification read, unread count drops for other admin and superadmin', function () {
    $school = School::factory()->create();
    $adminA = User::factory()->create(['role' => 'admin']);
    $adminB = User::factory()->create(['role' => 'admin']);
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $notif = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_INTERNAL,
        'read_at' => null,
    ]));

    actingAs($adminA);
    Livewire::test(NotificationInbox::class)
        ->call('toggleRead', $notif->id)
        ->assertHasNoErrors();

    expect($notif->fresh()->read_at)->not->toBeNull();

    actingAs($adminB);
    expect(Notification::inApp()->forInternal()->unread()->count())->toBe(0);

    actingAs($superadmin);
    expect(Notification::inApp()->forInternal()->unread()->count())->toBe(0);
    Livewire::test(NotificationInbox::class)->assertStatus(200);
});

test('admin can access whatsapp notification manager route', function () {
    Role::create(['name' => 'admin', 'guard' => 'web']);
    $admin = User::factory()->create(['role' => 'admin'])->assignRole('admin');
    actingAs($admin);

    $this->get(route('notifications.whatsapp'))->assertStatus(200);
});

test('superadmin can access whatsapp notification manager route', function () {
    Role::create(['name' => 'superadmin', 'guard' => 'web']);
    $superadmin = User::factory()->create(['role' => 'superadmin'])->assignRole('superadmin');
    actingAs($superadmin);

    $this->get(route('notifications.whatsapp'))->assertStatus(200);
});

test('school cannot access whatsapp notification manager route', function () {
    $school = createSchoolUser();
    actingAs($school);

    $this->get(route('notifications.whatsapp'))->assertStatus(403);
});

test('admin active menu: only Notifikasi is active on /notifications', function () {
    Role::create(['name' => 'admin', 'guard' => 'web']);
    $admin = User::factory()->create(['role' => 'admin'])->assignRole('admin');
    actingAs($admin);

    $response = $this->get(route('notifications.inbox'));
    $content = $response->getContent();

    $response->assertStatus(200);

    // Search for mary-active-menu followed by space (actual applied class),
    // not the CSS selector [&.mary-active-menu] present in every item's class attr.
    $notifActive = false;
    $waActive = false;
    $offset = 0;
    while (($pos = strpos($content, 'mary-active-menu ', $offset)) !== false) {
        $endPos = strpos($content, '</a>', $pos);
        if ($endPos !== false) {
            $section = substr($content, $pos, $endPos - $pos);
            if (str_contains($section, 'Notifikasi')) {
                $notifActive = true;
            }
            if (str_contains($section, 'Log WhatsApp')) {
                $waActive = true;
            }
        }
        $offset = $pos + 1;
    }

    $this->assertTrue($notifActive, 'Notifikasi menu should be active on /notifications');
    $this->assertFalse($waActive, 'Log WhatsApp menu should not be active on /notifications');
});

test('admin active menu: only Log WhatsApp is active on /notifications/whatsapp', function () {
    Role::create(['name' => 'admin', 'guard' => 'web']);
    $admin = User::factory()->create(['role' => 'admin'])->assignRole('admin');
    actingAs($admin);

    $response = $this->get(route('notifications.whatsapp'));
    $content = $response->getContent();

    $response->assertStatus(200);

    $notifActive = false;
    $waActive = false;
    $offset = 0;
    while (($pos = strpos($content, 'mary-active-menu ', $offset)) !== false) {
        $endPos = strpos($content, '</a>', $pos);
        if ($endPos !== false) {
            $section = substr($content, $pos, $endPos - $pos);
            if (str_contains($section, 'Notifikasi')) {
                $notifActive = true;
            }
            if (str_contains($section, 'Log WhatsApp')) {
                $waActive = true;
            }
        }
        $offset = $pos + 1;
    }

    $this->assertFalse($notifActive, 'Notifikasi menu should not be active on /notifications/whatsapp');
    $this->assertTrue($waActive, 'Log WhatsApp menu should be active on /notifications/whatsapp');
});

test('resend action on notification manager resends failed whatsapp notification', function () {
    config(['waha.sync' => false]);

    $admin = User::factory()->create(['role' => 'admin']);
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $failed = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_WHATSAPP,
        'recipient' => $school->phone_number,
        'status' => Notification::STATUS_FAILED,
        'error_message' => 'WA gagal terkirim',
    ]));

    actingAs($admin);
    Livewire::test(NotificationManager::class)
        ->call('resend', $failed->id)
        ->assertHasNoErrors();

    expect($failed->fresh()->status)->toBe(Notification::STATUS_PENDING);
});

test('retryLastWhatsappNotification action on procurement detail resends failed WA', function () {
    config(['waha.sync' => false]);

    $admin = User::factory()->create(['role' => 'admin']);
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $failed = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'invoiced',
        'channel' => Notification::CHANNEL_WHATSAPP,
        'recipient' => $school->phone_number,
        'status' => Notification::STATUS_FAILED,
        'error_message' => 'WA gagal terkirim',
    ]));

    actingAs($admin);
    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $pr])
        ->call('retryLastWhatsappNotification')
        ->assertHasNoErrors();

    expect($failed->fresh()->status)->toBe(Notification::STATUS_PENDING);
});

test('school submit from draft creates in_app internal notification, no WA or email', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $schoolUser = User::factory()->create(['role' => 'school', 'school_id' => $school->id]);
    $pr = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_DRAFT,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $pr->id]);

    $pr->submit($schoolUser);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_INTERNAL)
        ->where('event_type', 'submitted')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)->exists())->toBeFalse();
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('school submit after needs_revision creates in_app internal notification, no WA or email', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $schoolUser = User::factory()->create(['role' => 'school', 'school_id' => $school->id]);
    $pr = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_NEEDS_REVISION,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $pr->id]);

    $pr->submit($schoolUser);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_INTERNAL)
        ->where('event_type', 'submitted')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)->exists())->toBeFalse();
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('opening procurement detail marks its in_app notifications as read for school', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $schoolUser = User::factory()->create(['role' => 'school', 'school_id' => $school->id]);
    $prA = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $prB = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $notifA = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $prA->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'read_at' => null,
    ]));
    $notifB = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $prB->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'read_at' => null,
    ]));

    actingAs($schoolUser);
    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $prA])
        ->assertHasNoErrors();

    expect($notifA->fresh()->read_at)->not->toBeNull();
    expect($notifB->fresh()->read_at)->toBeNull();
});

test('opening procurement detail marks its in_app notifications as read for admin', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $prA = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $prB = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $notifA = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $prA->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_INTERNAL,
        'read_at' => null,
    ]));
    $notifB = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $prB->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_INTERNAL,
        'read_at' => null,
    ]));

    actingAs($admin);
    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $prA])
        ->assertHasNoErrors();

    expect($notifA->fresh()->read_at)->not->toBeNull();
    expect($notifB->fresh()->read_at)->toBeNull();
});

test('refreshDetails auto-reads notifications for active procurement', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $schoolUser = User::factory()->create(['role' => 'school', 'school_id' => $school->id]);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $notif = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'read_at' => null,
    ]));

    actingAs($schoolUser);
    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $pr])
        ->call('refreshDetails')
        ->assertHasNoErrors();

    expect($notif->fresh()->read_at)->not->toBeNull();
});

test('negotiation offer from school creates in_app internal notification, from admin creates school + WA', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $schoolUser = User::factory()->create(['role' => 'school', 'school_id' => $school->id]);

    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_NEGOTIATION]);

    // Different items for school and admin offers to avoid unique constraint
    $itemSchool = ProcurementRequestItem::factory()->create(['procurement_request_id' => $pr->id]);
    $itemAdmin = ProcurementRequestItem::factory()->create(['procurement_request_id' => $pr->id]);

    // School offers → internal
    $negFromSchool = ProcurementNegotiation::factory()->fromSchool()->create([
        'procurement_request_item_id' => $itemSchool->id,
        'offered_by' => ProcurementNegotiation::OFFERED_BY_SCHOOL,
    ]);

    $pr->notifyNegotiationOffer($itemSchool, $negFromSchool);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_INTERNAL)
        ->where('event_type', 'negotiation_offer')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)->exists())->toBeFalse();

    // Admin offers → school + WA (only if event is delivery_recorded or completed)
    $negFromAdmin = ProcurementNegotiation::factory()->fromAdmin()->create([
        'procurement_request_item_id' => $itemAdmin->id,
        'offered_by' => ProcurementNegotiation::OFFERED_BY_ADMIN,
    ]);

    $pr->notifyNegotiationOffer($itemAdmin, $negFromAdmin);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->where('event_type', 'negotiation_offer')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)
        ->where('event_type', 'negotiation_offer')
        ->exists())->toBeFalse();
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('negotiation accept/reject creates in_app for decided-by audience', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $schoolUser = User::factory()->create(['role' => 'school', 'school_id' => $school->id]);

    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_NEGOTIATION]);

    // Different items for accept and reject to avoid unique constraint
    $itemAccept = ProcurementRequestItem::factory()->create(['procurement_request_id' => $pr->id]);
    $itemReject = ProcurementRequestItem::factory()->create(['procurement_request_id' => $pr->id]);

    // School decides accept → internal
    $negAccept = ProcurementNegotiation::factory()->fromSchool()->create([
        'procurement_request_item_id' => $itemAccept->id,
    ]);

    $pr->notifyNegotiationDecided($itemAccept, $negAccept, 'accepted', ['decided_by' => 'school']);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_INTERNAL)
        ->where('event_type', 'negotiation_accepted')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)->exists())->toBeFalse();

    // Admin decides reject → school (no WA since negotiation_rejected is not in real-time WA whitelist)
    $negReject = ProcurementNegotiation::factory()->fromAdmin()->create([
        'procurement_request_item_id' => $itemReject->id,
    ]);

    $pr->notifyNegotiationDecided($itemReject, $negReject, 'rejected', ['decided_by' => 'admin']);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->where('event_type', 'negotiation_rejected')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)
        ->where('event_type', 'negotiation_rejected')
        ->exists())->toBeFalse();
});

test('school PO issuance creates in_app internal notification, no WA', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_PRICE_AGREED]);

    $pr->notifyDocumentGenerated(['document_type' => 'purchase_order']);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_INTERNAL)
        ->where('event_type', 'document_generated')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)->exists())->toBeFalse();
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('admin document generation (invoice) creates in_app school + WA, no email', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_INVOICED]);

    $pr->notifyDocumentGenerated(['document_type' => 'invoice']);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->where('event_type', 'document_generated')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)
        ->where('event_type', 'document_generated')
        ->exists())->toBeFalse();
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('process panel submit/verify/reject creates exactly 1 in_app record each, no duplicates', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $schoolUser = User::factory()->create(['role' => 'school', 'school_id' => $school->id]);

    // Submit
    $pr1 = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_DRAFT]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $pr1->id]);
    $pr1->submit($schoolUser);
    $count1 = Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('event_type', 'submitted')
        ->where('procurement_request_id', $pr1->id)
        ->count();
    expect($count1)->toBe(1);

    // Verify
    $pr2 = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_SUBMITTED]);
    $pr2->verify($admin);
    $count2 = Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('event_type', 'verified')
        ->where('procurement_request_id', $pr2->id)
        ->count();
    expect($count2)->toBe(1);

    // Reject
    $pr3 = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_SUBMITTED]);
    $pr3->reject($admin, 'Alasan penolakan yang cukup detail untuk revisi.');
    $count3 = Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('event_type', 'rejected')
        ->where('procurement_request_id', $pr3->id)
        ->count();
    expect($count3)->toBe(1);
});

test('notifyCompleted creates exactly 1 completed in_app record for school', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $pr->notifyCompleted();

    $count = Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->where('event_type', 'completed')
        ->where('procurement_request_id', $pr->id)
        ->count();
    expect($count)->toBe(1);
    expect(Notification::where('channel', Notification::CHANNEL_WHATSAPP)->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('markItemsPrepared creates items_prepared notification for school without exception', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id, 'status' => ProcurementRequest::STATUS_PROCESSING]);

    $pr->markItemsPrepared($admin);

    expect(Notification::where('channel', Notification::CHANNEL_IN_APP)
        ->where('recipient', Notification::AUDIENCE_SCHOOL)
        ->where('event_type', 'items_prepared')
        ->where('procurement_request_id', $pr->id)
        ->exists())->toBeTrue();
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->exists())->toBeFalse();
});

test('notifications:recover dispatches WA school delivery_recorded when waha.enabled', function () {
    config(['services.waha.enabled' => true]);
    Queue::fake();

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $stuck = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'delivery_recorded',
        'channel' => Notification::CHANNEL_WHATSAPP,
        'recipient' => $school->phone_number,
        'status' => Notification::STATUS_PENDING,
        'created_at' => now()->subMinutes(20),
    ]));

    Artisan::call('notifications:recover');

    expect($stuck->fresh()->status)->toBe(Notification::STATUS_PENDING);
    expect($stuck->fresh()->meta['retry_count'] ?? 0)->toBe(1);
});

test('notifications:recover force-fails WA internal audience notification', function () {
    config(['services.waha.enabled' => true]);

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $admin = User::factory()->create(['role' => 'admin']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $stuck = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_WHATSAPP,
        'recipient' => Notification::AUDIENCE_INTERNAL,
        'status' => Notification::STATUS_PENDING,
        'created_at' => now()->subMinutes(20),
    ]));

    Artisan::call('notifications:recover');

    expect($stuck->fresh()->status)->toBe(Notification::STATUS_FAILED);
    expect($stuck->fresh()->error_message)->toBe('Dibatalkan otomatis: tidak memenuhi kebijakan pengiriman WhatsApp sekolah.');
});

test('notifications:recover force-fails WA notification on non-whitelist event', function () {
    config(['services.waha.enabled' => true]);

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $stuck = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'negotiation_offer',
        'channel' => Notification::CHANNEL_WHATSAPP,
        'recipient' => $school->phone_number,
        'status' => Notification::STATUS_PENDING,
        'created_at' => now()->subMinutes(20),
    ]));

    Artisan::call('notifications:recover');

    expect($stuck->fresh()->status)->toBe(Notification::STATUS_FAILED);
    expect($stuck->fresh()->error_message)->toBe('Dibatalkan otomatis: tidak memenuhi kebijakan pengiriman WhatsApp sekolah.');
});

test('notifications:recover does not dispatch email when mail.email_notifications_enabled is false', function () {
    config(['mail.email_notifications_enabled' => false]);

    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $stuck = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_EMAIL,
        'recipient' => 'test@school.com',
        'status' => Notification::STATUS_PENDING,
        'created_at' => now()->subMinutes(20),
    ]));

    Artisan::call('notifications:recover');

    expect($stuck->fresh()->status)->toBe(Notification::STATUS_PENDING);
    expect(Notification::where('channel', Notification::CHANNEL_EMAIL)->where('status', Notification::STATUS_SENT)->count())->toBe(0);
});

test('notifications:recover does not touch in_app notifications', function () {
    $school = School::factory()->create(['phone_number' => '628123456789']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $stuck = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_INTERNAL,
        'status' => Notification::STATUS_PENDING,
        'created_at' => now()->subMinutes(20),
    ]));

    Artisan::call('notifications:recover');

    expect($stuck->fresh()->status)->toBe(Notification::STATUS_PENDING);
    expect($stuck->fresh()->meta['retry_count'] ?? 0)->toBe(0);
});
