<?php

use App\Livewire\Admin\AdminCreate;
use App\Livewire\Admin\AdminIndex;
use App\Livewire\Master\ItemUnitIndex;
use App\Livewire\School\SchoolForm;
use App\Livewire\School\SchoolIndex;
use App\Livewire\Subsidiary\SubsidiaryForm;
use App\Livewire\Subsidiary\SubsidiaryIndex;
use App\Models\ItemUnit;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestHistory;
use App\Models\ProcurementRequestItem;
use App\Models\School;
use App\Models\Subsidiary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->superAdmin = User::factory()->superAdmin()->create();
    actingAs($this->superAdmin);
});

test('school index: name click opens detail modal and actions show edit/delete', function () {
    $school = School::factory()->create(['name' => 'SMAN 1 Test']);

    Livewire::test(SchoolIndex::class)
        ->call('show', $school->id)
        ->assertSet('detailModal', true)
        ->assertSeeHtml('confirmDestroy('.$school->id)
        ->assertSee('Edit Data');
});

test('subsidiary index: name click opens detail modal and actions show delete', function () {
    $subsidiary = Subsidiary::factory()->create(['name' => 'PT Test Subsidiary']);

    Livewire::test(SubsidiaryIndex::class)
        ->call('show', $subsidiary->id)
        ->assertSet('detailModal', true)
        ->assertSeeHtml('confirmDestroy('.$subsidiary->id);
});

test('admin index: can_delete visibility based on transactional history', function () {
    $adminNoHistory = User::factory()->admin()->create(['name' => 'Admin Tanpa Riwayat']);
    $adminWithHistory = User::factory()->admin()->create(['name' => 'Admin Dengan Riwayat']);
    $request = ProcurementRequest::factory()->create();

    ProcurementRequestHistory::create([
        'procurement_request_id' => $request->id,
        'user_id' => $adminWithHistory->id,
        'status' => 'submitted',
    ]);

    Livewire::test(AdminIndex::class)
        ->assertSeeHtml('confirmDestroy('.$adminNoHistory->id)
        ->assertDontSeeHtml('confirmDestroy('.$adminWithHistory->id);

    // Clicking name opens detail modal
    Livewire::test(AdminIndex::class)
        ->call('show', $adminNoHistory->id)
        ->assertSet('isDetailModalOpen', true);
});

test('master data item unit index: openModal, toggleActive, delete actions', function () {
    $unit = ItemUnit::factory()->create(['name' => 'Pcs', 'is_active' => true]);

    // openModal
    Livewire::test(ItemUnitIndex::class)
        ->call('openModal', $unit->id)
        ->assertSet('modal', true);

    // toggleActive
    Livewire::test(ItemUnitIndex::class)
        ->call('toggleActive', $unit->id);
    expect($unit->fresh()->is_active)->toBeFalse();

    // delete - unused unit should be deleted
    $unusedUnit = ItemUnit::factory()->create(['name' => 'Box']);
    Livewire::test(ItemUnitIndex::class)
        ->call('delete', $unusedUnit->id)
        ->assertHasNoErrors();
    $this->assertDatabaseMissing('item_units', ['id' => $unusedUnit->id]);

    // delete - used unit should be preserved
    $usedUnit = ItemUnit::factory()->create(['name' => 'Kg']);
    $usedRequest = ProcurementRequest::factory()->create();
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $usedRequest->id,
        'unit_id' => $usedUnit->id,
    ]);

    Livewire::test(ItemUnitIndex::class)
        ->call('delete', $usedUnit->id)
        ->assertHasNoErrors();
    $this->assertDatabaseHas('item_units', ['id' => $usedUnit->id]);
});

test('school form live kop preview updates on input', function () {
    Livewire::test(SchoolForm::class)
        ->set('kop_pusat', 'PEMERINTAH KABUPATEN TEST')
        ->assertSee('PEMERINTAH KABUPATEN TEST');
});

test('subsidiary form live preview updates on name input', function () {
    Livewire::test(SubsidiaryForm::class)
        ->set('name', 'PT Anak Perusahaan Live')
        ->assertSee('PT Anak Perusahaan Live');
});

test('admin create live avatar preview shows on photo upload', function () {
    Storage::fake('public');

    Livewire::actingAs($this->superAdmin)
        ->test(AdminCreate::class)
        ->assertDontSeeHtml('<img')
        ->set('photo', UploadedFile::fake()->image('avatar.jpg'))
        ->assertSeeHtml('<img');
});
