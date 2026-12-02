<?php

use App\Events\ProcurementUpdated;
use App\Models\ProcurementNegotiation;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\School;
use App\Models\Subsidiary;
use App\Models\User;
use App\Services\ProcurementProcessingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('school submit dispatches status_changed broadcast', function () {
    Event::fake([ProcurementUpdated::class]);

    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id, 'status' => 'active']);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_DRAFT,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);

    $request->submit($user);

    Event::assertDispatched(ProcurementUpdated::class, function ($event) use ($request, $school) {
        return $event->procurementId === $request->id
            && $event->schoolId === $school->id
            && $event->status === ProcurementRequest::STATUS_SUBMITTED
            && $event->eventAction === 'status_changed';
    });
});

test('admin verify dispatches status_changed broadcast', function () {
    Event::fake([ProcurementUpdated::class]);

    $school = School::factory()->create();
    $admin = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_SUBMITTED,
    ]);

    $request->verify($admin);

    Event::assertDispatched(ProcurementUpdated::class, function ($event) use ($request) {
        return $event->procurementId === $request->id
            && $event->status === ProcurementRequest::STATUS_VERIFIED
            && $event->eventAction === 'status_changed';
    });
});

test('new negotiation offer dispatches negotiation_offer broadcast', function () {
    Event::fake([ProcurementUpdated::class]);

    $school = School::factory()->create();
    $subsidiary = Subsidiary::factory()->create();
    $admin = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_NEGOTIATION,
        'subsidiary_id' => $subsidiary->id,
    ]);
    $item = ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);

    ProcurementNegotiation::offer(
        $item,
        $admin,
        ProcurementNegotiation::OFFERED_BY_ADMIN,
        100000,
        'Penawaran awal dari admin.'
    );

    Event::assertDispatched(ProcurementUpdated::class, function ($event) use ($request) {
        return $event->procurementId === $request->id
            && $event->status === ProcurementRequest::STATUS_NEGOTIATION
            && $event->eventAction === 'negotiation_offer';
    });
});

test('record delivery dispatches delivery_recorded broadcast', function () {
    Event::fake([ProcurementUpdated::class]);

    $admin = User::factory()->admin()->create();
    $subsidiary = Subsidiary::factory()->create([
        'letterhead_path' => 'letterheads/test.png',
    ]);
    Storage::disk('public')->put('letterheads/test.png', "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00\x90wS\xde\x00\x00\x00\tpHYs\x00\x00\x0b\x13\x00\x00\x0b\x13\x01\x00\x9a\x9c\x18\x00\x00\x00\x0cIDATx\x9cc\xf8\x00\x00\x00\x01\x00\x01\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00IEND\xaeB`\x82");
    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_PROCESSING,
        'subsidiary_id' => $subsidiary->id,
        'subsidiary_assigned_by' => $admin->id,
        'subsidiary_assigned_at' => now(),
    ]);
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'quantity' => 10,
    ]);

    app(ProcurementProcessingService::class)->recordDelivery(
        $request,
        $admin,
        now()->toDateString(),
        [$item->id => 5]
    );

    Event::assertDispatched(ProcurementUpdated::class, function ($event) use ($request) {
        return $event->procurementId === $request->id
            && $event->status === ProcurementRequest::STATUS_PROCESSING
            && $event->eventAction === 'delivery_recorded';
    });
});

test('non-status update does not dispatch broadcast', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id, 'status' => 'active']);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_DRAFT,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);

    Event::fake([ProcurementUpdated::class]);

    $request->update(['cv_notes' => 'Catatan internal saja.']);

    Event::assertNotDispatched(ProcurementUpdated::class);
});
