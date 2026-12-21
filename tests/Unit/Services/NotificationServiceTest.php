<?php

use App\Models\Notification;
use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\User;
use App\Services\NotificationContentBuilder;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config(['waha.admin_cv_phone' => '08111222333']);
    config(['waha.admin_cv_email' => 'admin@cv.com']);
});

function createServicePrWithSchool(array $schoolOverrides = [], array $prOverrides = []): ProcurementRequest
{
    $school = School::factory()->create(array_merge([
        'phone_number' => '081234567890',
        'email' => 'sekolah@test.com',
    ], $schoolOverrides));

    return ProcurementRequest::factory()->create(array_merge([
        'school_id' => $school->id,
    ], $prOverrides));
}

test('notify creates whatsapp and email notifications for submitted event', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'submitted');

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $email = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_EMAIL)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // submitted adalah event internal (AUDIENCE_INTERNAL), bukan whitelist WhatsApp; email default dimatikan
    expect($whatsapp)->toBeNull();
    expect($email)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_INTERNAL);
    expect($inApp->event_type)->toBe('submitted');
});

test('notify sends to school for document_generated event', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'document_generated');

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $email = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_EMAIL)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // document_generated bukan whitelist WhatsApp; email default dimatikan
    expect($whatsapp)->toBeNull();
    expect($email)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_SCHOOL);
    expect($inApp->event_type)->toBe('document_generated');
});

test('notify sends to school for verified event', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'verified');

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // verified bukan whitelist WhatsApp
    expect($whatsapp)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_SCHOOL);
    expect($inApp->event_type)->toBe('verified');
});

test('notify sends to school for rejected event', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'rejected', ['reason' => 'Dokumen tidak lengkap']);

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // rejected bukan whitelist WhatsApp
    expect($whatsapp)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_SCHOOL);
    expect($inApp->event_type)->toBe('rejected');
});

test('notify sends to school for subsidiary_assigned event', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'subsidiary_assigned');

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // subsidiary_assigned bukan whitelist WhatsApp
    expect($whatsapp)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_SCHOOL);
    expect($inApp->event_type)->toBe('subsidiary_assigned');
});

test('notify sends to school for items_prepared event', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'items_prepared');

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // items_prepared bukan whitelist WhatsApp
    expect($whatsapp)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_SCHOOL);
    expect($inApp->event_type)->toBe('items_prepared');
});

test('notify cancelled by school routes to admin pusat', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;
    $schoolUser = User::factory()->school()->create(['school_id' => $pr->school_id]);

    $service->notify($pr, 'cancelled', ['reason' => 'Anggaran dialihkan'], $schoolUser);

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // cancelled oleh sekolah → AUDIENCE_INTERNAL, bukan whitelist WhatsApp
    expect($whatsapp)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_INTERNAL);
    expect($inApp->event_type)->toBe('cancelled');
});

test('notify cancelled by admin routes to school', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;
    $admin = User::factory()->admin()->create();

    $service->notify($pr, 'cancelled', ['reason' => 'Kesalahan data'], $admin);

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // cancelled bukan whitelist WhatsApp meski audience SCHOOL
    expect($whatsapp)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_SCHOOL);
    expect($inApp->event_type)->toBe('cancelled');
});

test('notify sends to school for receipt_verified event', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'receipt_verified');

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // receipt_verified bukan whitelist WhatsApp
    expect($whatsapp)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_SCHOOL);
    expect($inApp->event_type)->toBe('receipt_verified');
});

test('notify sends to school for completed event', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'completed');

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());

    expect($whatsapp->recipient)->toBe('081234567890');
    expect($whatsapp->message_content)->toContain('PENGADAAN SELESAI');
});

test('notify does not create notification for unknown event', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'unknown_event');

    expect(Notification::withoutEvents(fn () => Notification::count()))->toBe(0);
});

test('notify does not create whatsapp notification when admin phone is empty', function () {
    config(['waha.admin_cv_phone' => '']);
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'submitted');

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    expect($whatsapp)->toBeNull();
});

test('notify does not create email notification when admin email is empty', function () {
    config(['mail.email_notifications_enabled' => true]);
    config(['waha.admin_cv_email' => '']);
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'submitted');

    $email = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_EMAIL)->first());
    expect($email)->toBeNull();
});

test('createNotification creates notification with correct fields', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $notification = Notification::withoutEvents(fn () => $service->createNotification(
        $pr,
        'submitted',
        Notification::CHANNEL_WHATSAPP,
        '6281234567890',
        'Test message'
    ));

    expect($notification)->toBeInstanceOf(Notification::class);
    expect($notification->procurement_request_id)->toBe($pr->id);
    expect($notification->event_type)->toBe('submitted');
    expect($notification->channel)->toBe(Notification::CHANNEL_WHATSAPP);
    expect($notification->recipient)->toBe('6281234567890');
    expect($notification->message_content)->toBe('Test message');
    expect($notification->status)->toBe(Notification::STATUS_PENDING);
});

test('notify stores event_type on notification', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'verified');

    $notification = Notification::withoutEvents(fn () => Notification::first());

    expect($notification->event_type)->toBe('verified');
});

test('notify stores triggered_by when user provided', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'submitted', [], $user);

    $notification = Notification::withoutEvents(fn () => Notification::first());

    expect($notification->triggered_by)->toBe($user->id);
});

test('notify stores null triggered_by when no user provided', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'submitted');

    $notification = Notification::withoutEvents(fn () => Notification::first());

    expect($notification->triggered_by)->toBeNull();
});

test('createNotification returns null for duplicate within 5 minutes', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    // Create first notification
    $first = Notification::withoutEvents(fn () => $service->createNotification(
        $pr,
        'submitted',
        Notification::CHANNEL_WHATSAPP,
        '6281234567890',
        'Test message'
    ));

    expect($first)->toBeInstanceOf(Notification::class);

    // Try to create duplicate
    $duplicate = Notification::withoutEvents(fn () => $service->createNotification(
        $pr,
        'submitted',
        Notification::CHANNEL_WHATSAPP,
        '6281234567890',
        'Test message'
    ));

    expect($duplicate)->toBeNull();
    expect(Notification::count())->toBe(1);
});

test('createNotification allows duplicate after 5 minutes', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    // Create old notification (10 minutes ago)
    Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'submitted',
        'channel' => Notification::CHANNEL_WHATSAPP,
        'created_at' => now()->subMinutes(10),
    ]));

    // Should allow new notification since old one is > 5 minutes
    $new = Notification::withoutEvents(fn () => $service->createNotification(
        $pr,
        'submitted',
        Notification::CHANNEL_WHATSAPP,
        '6281234567890',
        'Test message'
    ));

    expect($new)->toBeInstanceOf(Notification::class);
});

test('createNotification allows different channel for same event', function () {
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    // Create WhatsApp notification
    Notification::withoutEvents(fn () => $service->createNotification(
        $pr,
        'submitted',
        Notification::CHANNEL_WHATSAPP,
        '6281234567890',
        'Test message'
    ));

    // Should allow email for same event
    $email = Notification::withoutEvents(fn () => $service->createNotification(
        $pr,
        'submitted',
        Notification::CHANNEL_EMAIL,
        'test@test.com',
        'Test message'
    ));

    expect($email)->toBeInstanceOf(Notification::class);
    expect(Notification::count())->toBe(2);
});

test('notify sends to school for needs_revision event with reason', function () {
    config(['waha.admin_cv_phone' => '08111222333']);
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'needs_revision', ['reason' => 'Dokumen tidak lengkap']);

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // needs_revision bukan whitelist WhatsApp
    expect($whatsapp)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_SCHOOL);
    expect($inApp->event_type)->toBe('needs_revision');
});

test('notify sends to school for record_payment event', function () {
    config(['waha.admin_cv_phone' => '08111222333']);
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'record_payment', [
        'amount' => 1500000,
        'method' => 'Transfer Bank',
        'reference' => 'INV-2024-001',
        'paidAt' => '2024-01-15',
    ]);

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // record_payment bukan whitelist WhatsApp
    expect($whatsapp)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_SCHOOL);
    expect($inApp->event_type)->toBe('record_payment');
});

test('notify sends to school for confirm_payment event', function () {
    config(['waha.admin_cv_phone' => '08111222333']);
    $pr = createServicePrWithSchool();
    $service = new NotificationService;

    $service->notify($pr, 'confirm_payment', [
        'amount' => 1500000,
        'receiptNumber' => 'KW/123/2024',
    ]);

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    $inApp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_IN_APP)->first());

    // confirm_payment bukan whitelist WhatsApp
    expect($whatsapp)->toBeNull();
    expect($inApp)->not->toBeNull();
    expect($inApp->recipient)->toBe(Notification::AUDIENCE_SCHOOL);
    expect($inApp->event_type)->toBe('confirm_payment');
});

test('notify does not create whatsapp notification when school phone is empty', function () {
    config(['waha.admin_cv_phone' => '08111222333']);
    $school = School::factory()->create(['phone_number' => '', 'email' => 'sekolah@test.com']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $service = new NotificationService;

    // delivery_recorded ada di whitelist WhatsApp, jadi jika phone kosong maka WA tidak terkirim
    $service->notify($pr, 'delivery_recorded', ['delivery_id' => 1]);

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    expect($whatsapp)->toBeNull();
});

test('notify creates whatsapp notification with school account phone when school phone is empty', function () {
    config(['waha.admin_cv_phone' => '08111222333']);
    $school = School::factory()->create(['phone_number' => '', 'email' => 'sekolah@test.com']);
    User::factory()->school()->create([
        'school_id' => $school->id,
        'phone' => '081299998888',
    ]);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $service = new NotificationService;

    $service->notify($pr, 'delivery_recorded', ['delivery_id' => 1]);

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    expect($whatsapp)->not->toBeNull();
    expect($whatsapp->recipient)->toBe('081299998888');
});

test('notify prioritizes school phone_number over account phone when both are filled', function () {
    config(['waha.admin_cv_phone' => '08111222333']);
    $school = School::factory()->create(['phone_number' => '081234567890', 'email' => 'sekolah@test.com']);
    User::factory()->school()->create([
        'school_id' => $school->id,
        'phone' => '081299998888',
    ]);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $service = new NotificationService;

    $service->notify($pr, 'delivery_recorded', ['delivery_id' => 1]);

    $whatsapp = Notification::withoutEvents(fn () => Notification::byChannel(Notification::CHANNEL_WHATSAPP)->first());
    expect($whatsapp)->not->toBeNull();
    expect($whatsapp->recipient)->toBe('081234567890');
});

test('buildCompleted uses PENGADAAN SELESAI, no PENGADUAN, no raw #id title', function () {
    $school = School::factory()->create(['name' => 'SD Negeri Contoh', 'phone_number' => '081234567890']);
    $subsidiary = \App\Models\Subsidiary::factory()->create(['name' => 'CV Mega Setia Abadi']);
    $pr = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'subsidiary_id' => $subsidiary->id,
        'grand_total' => 482850,
    ]);

    $message = NotificationContentBuilder::buildCompleted($pr);

    expect($message)->toContain('PENGADAAN SELESAI');
    expect($message)->not->toContain('PENGADUAN');
    expect($message)->not->toContain('#'.$pr->id);
    expect($message)->toContain('CV Mega Setia Abadi');
    expect($message)->toContain('SD Negeri Contoh');
    expect($message)->toContain('Rp 482.850');
    expect($message)->toContain(route('procurement.show', ['procurementRequest' => $pr->id]));
});

test('buildDeliveryRecorded uses Indonesian date format and conditional fields', function () {
    $school = School::factory()->create(['name' => 'SD Negeri Contoh']);
    $subsidiary = \App\Models\Subsidiary::factory()->create(['name' => 'CV Mega Setia Abadi']);
    $unit = \App\Models\ItemUnit::factory()->create(['name' => 'pcs']);
    $pr = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'subsidiary_id' => $subsidiary->id,
    ]);
    $pr->items()->create([
        'line_number' => 1,
        'item_name' => 'pulpen',
        'unit_id' => $unit->id,
        'quantity' => 10,
    ]);

    $message = NotificationContentBuilder::buildDeliveryRecorded($pr, [
        'delivery_id' => 5,
        'delivered_at' => '2026-12-09',
        'notes' => 'Harap diterima oleh gudang.',
    ]);

    expect($message)->toContain('PEMBERITAHUAN PENGIRIMAN BARANG');
    expect($message)->toContain('9 Desember 2026');
    expect($message)->not->toContain('2026-12-09');
    expect($message)->toContain('Pulpen — 10');
    expect($message)->toContain('CV Mega Setia Abadi');
    expect($message)->toContain('Harap diterima oleh gudang.');
    expect($message)->not->toContain('Referensi Pengiriman: 5');
    expect($message)->not->toContain("\n\n\n");
});

test('buildDeliveryRecorded omits optional blocks when empty', function () {
    $school = School::factory()->create(['name' => 'SD Negeri Contoh']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $pr->items()->create([
        'line_number' => 1,
        'item_name' => 'ATK',
        'quantity' => 5,
    ]);

    $message = NotificationContentBuilder::buildDeliveryRecorded($pr, [
        'delivery_id' => 1,
        'delivered_at' => '2026-12-09',
    ]);

    expect($message)->not->toContain('*Penyedia:*');
    expect($message)->not->toContain('*Catatan:*');
    expect($message)->toContain('ATK — 5');
    expect($message)->not->toContain("\n\n\n");
});

test('buildSchoolReminderDigest uses PENGINGAT PENGADAAN not PENGINGAT PENGADUAN', function () {
    $school = School::factory()->create(['name' => 'SD Negeri Contoh']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $message = NotificationContentBuilder::buildSchoolReminderDigest([
        [
            'procurementRequest' => $pr,
            'hours_overdue' => 25,
            'event_type' => 'delivery_recorded',
        ],
    ]);

    expect($message)->toContain('PENGINGAT PENGADAAN');
    expect($message)->not->toContain('PENGINGAT PENGADUAN');
});

test('invoice number uses report timezone for timestamp', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 20, 23, 40, 20, 'UTC'));

    $school = School::factory()->create(['name' => 'SD Negeri Contoh']);
    $pr = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'grand_total' => 5000000,
    ]);
    $actor = User::factory()->create();

    \App\Models\ProcurementInvoice::create([
        'procurement_request_id' => $pr->id,
        'invoice_number' => 'INV-'.$pr->id.'-20261221064020',
        'invoice_date' => '2026-12-21',
        'subtotal' => 5000000,
        'tax_amount' => 0,
        'total_amount' => 5000000,
        'tax_snapshot' => [],
        'price_snapshot' => [],
        'subsidiary_snapshot' => [],
        'processed_by' => $actor->id,
        'processed_at' => now(),
    ]);

    $pr->loadMissing(['invoice.payment']);
    $message = NotificationContentBuilder::buildCompleted($pr);

    Carbon::setTestNow(null);

    expect($message)->toContain('INV-'.$pr->id.'-20261221064020');
});
