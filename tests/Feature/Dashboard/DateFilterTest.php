<?php

use App\Livewire\Dashboard\SchoolDashboard;
use App\Livewire\Dashboard\SuperAdminDashboard;
use App\Models\BudgetYear;
use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\User;
use Livewire\Livewire;

test('superadmin dashboard date filter works without ambiguous column error', function () {
    $user = User::factory()->create(['role' => 'superadmin']);
    $school = School::factory()->create();
    $budgetYear = BudgetYear::factory()->create();

    ProcurementRequest::factory()->count(3)->create([
        'school_id' => $school->id,
        'budget_year_id' => $budgetYear->id,
        'created_at' => now()->subDays(5),
    ]);

    Livewire::actingAs($user)
        ->test(SuperAdminDashboard::class)
        ->set('dateFrom', now()->subDays(10)->format('Y-m-d'))
        ->set('dateTo', now()->format('Y-m-d'))
        ->assertOk();
});

test('school dashboard date filter works with joined queries', function () {
    $school = School::factory()->create();
    $user = User::factory()->create([
        'role' => 'school',
        'school_id' => $school->id,
    ]);

    ProcurementRequest::factory()->count(2)->create([
        'school_id' => $school->id,
        'created_at' => now()->subDays(3),
    ]);

    Livewire::actingAs($user)
        ->test(SchoolDashboard::class)
        ->set('dateFrom', now()->subDays(5)->format('Y-m-d'))
        ->set('dateTo', now()->format('Y-m-d'))
        ->assertOk();
});
