<?php

use App\Livewire\Notification\NotificationInbox;
use App\Models\Notification;
use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\User;
use Livewire\Livewire;

test('school notification inbox renders with clean card and pill UI', function () {
    $school = School::factory()->create();
    $user = User::factory()->create([
        'role' => 'school',
        'school_id' => $school->id,
    ]);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'verified',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'status' => 'sent',
        'read_at' => null,
    ]));
    Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'verified',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'status' => 'failed',
        'read_at' => now(),
    ]));

    Livewire::actingAs($user)
        ->test(NotificationInbox::class)
        ->assertOk()
        ->assertSee('rounded-2xl')
        ->assertSee('bg-[#F4F7FE]')
        ->assertSee('rounded-full')
        ->assertSee('dropdown')
        ->assertSee('bg-blue-50/30');
});

test('school inbox filter and search work after UI update', function () {
    $school = School::factory()->create();
    $user = User::factory()->create([
        'role' => 'school',
        'school_id' => $school->id,
    ]);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'verified',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'status' => 'sent',
        'message_content' => 'Unique searchable content',
    ]));

    Livewire::actingAs($user)
        ->test(NotificationInbox::class)
        ->set('search', 'Unique searchable')
        ->assertSee('Unique searchable content')
        ->set('channelFilter', 'email')
        ->assertDontSee('Unique searchable content');
});

test('toggleRead action works from school inbox dropdown', function () {
    $school = School::factory()->create();
    $user = User::factory()->create([
        'role' => 'school',
        'school_id' => $school->id,
    ]);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $notification = Notification::withoutEvents(fn () => Notification::factory()->create([
        'procurement_request_id' => $pr->id,
        'event_type' => 'verified',
        'channel' => Notification::CHANNEL_IN_APP,
        'recipient' => Notification::AUDIENCE_SCHOOL,
        'status' => 'sent',
        'read_at' => null,
    ]));

    Livewire::actingAs($user)
        ->test(NotificationInbox::class)
        ->call('toggleRead', $notification->id)
        ->assertSee('Tandai Belum Dibaca');

    expect($notification->fresh()->read_at)->not->toBeNull();
});
