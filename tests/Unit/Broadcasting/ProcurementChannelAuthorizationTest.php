<?php

use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admin and superadmin can subscribe to procurement and admin list channels', function () {
    $admin = User::factory()->admin()->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $school = School::factory()->create();
    $request = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $adminChannels = [
        'private-procurement.'.$request->id,
        'private-procurement-list.admin',
    ];

    foreach ($adminChannels as $channel) {
        $response = $this->actingAs($admin)->post('/broadcasting/auth', ['channel_name' => $channel, 'socket_id' => '123.456']);
        $response->assertStatus(200);
    }

    foreach ($adminChannels as $channel) {
        $response = $this->actingAs($superAdmin)->post('/broadcasting/auth', ['channel_name' => $channel, 'socket_id' => '123.456']);
        $response->assertStatus(200);
    }

    $response = $this->actingAs($admin)->post('/broadcasting/auth', [
        'channel_name' => 'private-procurement-list.school.'.$school->id,
        'socket_id' => '123.456',
    ]);
    $response->assertStatus(403);

    $response = $this->actingAs($superAdmin)->post('/broadcasting/auth', [
        'channel_name' => 'private-procurement-list.school.'.$school->id,
        'socket_id' => '123.456',
    ]);
    $response->assertStatus(403);
});

test('school owner can subscribe to own procurement and school list channels', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id, 'status' => 'active']);
    $request = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $response = $this->actingAs($user)->post('/broadcasting/auth', [
        'channel_name' => 'private-procurement.'.$request->id,
        'socket_id' => '123.456',
    ]);
    $response->assertStatus(200);

    $response = $this->actingAs($user)->post('/broadcasting/auth', [
        'channel_name' => 'private-procurement-list.school.'.$school->id,
        'socket_id' => '123.456',
    ]);
    $response->assertStatus(200);

    $response = $this->actingAs($user)->post('/broadcasting/auth', [
        'channel_name' => 'private-procurement-list.admin',
        'socket_id' => '123.456',
    ]);
    $response->assertStatus(403);
});

test('school cannot subscribe to another school list channel', function () {
    $school = School::factory()->create();
    $otherSchool = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id, 'status' => 'active']);
    $request = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $response = $this->actingAs($user)->post('/broadcasting/auth', [
        'channel_name' => 'private-procurement-list.school.'.$otherSchool->id,
        'socket_id' => '123.456',
    ]);
    $response->assertStatus(403);
});

test('school cannot subscribe to procurement owned by another school', function () {
    $school = School::factory()->create();
    $otherSchool = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id, 'status' => 'active']);
    $otherRequest = ProcurementRequest::factory()->create(['school_id' => $otherSchool->id]);

    $response = $this->actingAs($user)->post('/broadcasting/auth', [
        'channel_name' => 'private-procurement.'.$otherRequest->id,
        'socket_id' => '123.456',
    ]);
    $response->assertStatus(403);
});

test('unauthenticated user cannot subscribe to any broadcast channel', function () {
    $school = School::factory()->create();
    $request = ProcurementRequest::factory()->create(['school_id' => $school->id]);

    $response = $this->post('/broadcasting/auth', [
        'channel_name' => 'private-procurement.'.$request->id,
        'socket_id' => '123.456',
    ]);
    $response->assertStatus(302);
});
