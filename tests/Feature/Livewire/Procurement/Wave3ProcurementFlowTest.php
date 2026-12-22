<?php

use App\Livewire\Procurement\ProcurementRequestDetail;
use App\Livewire\Procurement\ProcurementRequestForm;
use App\Livewire\Procurement\ProcurementRequestList;
use App\Livewire\Procurement\ProcurementReviewPanel;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\School;
use App\Models\Subsidiary;
use App\Models\TaxRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('school list links number to detail and shows inline edit and delete for draft', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $draft = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_DRAFT,
    ]);
    $submitted = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_SUBMITTED,
    ]);

    Livewire::actingAs($user)
        ->test(ProcurementRequestList::class)
        ->assertSee('Edit Pengajuan')
        ->assertSee('Hapus Pengajuan')
        ->assertSeeHtml('wire:click="confirmDeleteDraft('.$draft->id.')"')
        ->assertDontSeeHtml('wire:click="confirmDeleteDraft('.$submitted->id.')"')
        ->assertSee(route('procurement.show', $draft->id), false);
});

test('admin list hides the action column and links number to detail', function () {
    $admin = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_SUBMITTED,
    ]);

    Livewire::actingAs($admin)
        ->test(ProcurementRequestList::class)
        ->assertDontSee('Aksi')
        ->assertDontSee('Edit Pengajuan')
        ->assertDontSee('Hapus Pengajuan')
        ->assertSee(route('procurement.show', $request->id), false);
});

test('school form saves a draft and redirects to the index with a success toast', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);

    Livewire::actingAs($user)
        ->test(ProcurementRequestForm::class)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSessionHas('toast_success')
        ->assertRedirect(route('procurement.index'));
});

test('school form hides the delete button when only one item remains', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);

    Livewire::actingAs($user)
        ->test(ProcurementRequestForm::class)
        ->assertDontSeeHtml('removeItem(0)')
        ->call('addItem')
        ->assertSeeHtml('removeItem(1)');
});

test('detail stage-gating disables the advanced tabs on a draft request', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_DRAFT,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);

    Livewire::actingAs($user)
        ->test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->assertSee('Ruang Negosiasi')
        ->assertSee('Penerimaan')
        ->assertDontSee('Pengiriman & Penerimaan')
        ->assertSee('Dokumen')
        ->assertSeeHtml('cursor-not-allowed')
        ->assertSeeHtml('disabled')
        ->assertSee('Prasyarat: Harga negosiasi harus disepakati terlebih dahulu');

    $component = Livewire::actingAs($user)
        ->test(ProcurementRequestDetail::class, ['procurementRequest' => $request]);

    expect($component->instance()->isTabLocked('negosiasi'))->toBeTrue()
        ->and($component->instance()->isTabLocked('pengiriman'))->toBeTrue()
        ->and($component->instance()->isTabLocked('dokumen'))->toBeTrue()
        ->and($component->instance()->isTabLocked('informasi'))->toBeFalse()
        ->and($component->instance()->isTabLocked('riwayat'))->toBeFalse();
});

test('detail tab label is Penerimaan for school and Pengiriman for admin/superadmin', function () {
    $school = School::factory()->create();
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $admin = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_PRICE_AGREED,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);

    Livewire::actingAs($schoolUser)
        ->test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->assertSee('Penerimaan')
        ->assertDontSee('Pengiriman & Penerimaan');

    Livewire::actingAs($admin)
        ->test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->assertSee('Pengiriman')
        ->assertDontSee('Pengiriman & Penerimaan');
});

test('whatsapp guard blocks admin verify when the session is not connected', function () {
    config(['services.waha.enforce_for_procurement' => true]);
    Http::fake([
        '*/api/sessions/*' => Http::response(['status' => 'SCAN_QR_CODE']),
    ]);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_SUBMITTED,
    ]);

    $component = Livewire::test(ProcurementReviewPanel::class, ['procurementRequest' => $request]);
    $component->call('verify');

    expect($request->fresh()->status)->toBe(ProcurementRequest::STATUS_SUBMITTED);
});

test('whatsapp guard allows admin verify when the session is connected', function () {
    config(['services.waha.enforce_for_procurement' => true]);
    Http::fake([
        '*/api/sessions/*' => Http::response(['status' => 'WORKING']),
        '*/api/sendText' => Http::response(['id' => 'msg-1']),
    ]);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_SUBMITTED,
    ]);

    Livewire::test(ProcurementReviewPanel::class, ['procurementRequest' => $request])
        ->call('verify')
        ->assertHasNoErrors();

    expect($request->fresh()->status)->toBe(ProcurementRequest::STATUS_VERIFIED);
});

test('whatsapp guard blocks openVerifyModal when WAHA is not connected', function () {
    config(['services.waha.enforce_for_procurement' => true]);
    Http::fake([
        '*/api/sessions/*' => Http::response(['status' => 'SCAN_QR_CODE']),
    ]);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_SUBMITTED,
    ]);

    $component = Livewire::actingAs($admin)
        ->test(ProcurementReviewPanel::class, ['procurementRequest' => $request]);

    $component->call('openVerifyModal');

    expect($component->get('verifyModal'))->toBeFalse();
});

test('whatsapp guard blocks openRevisionModal when WAHA is not connected', function () {
    config(['services.waha.enforce_for_procurement' => true]);
    Http::fake([
        '*/api/sessions/*' => Http::response(['status' => 'SCAN_QR_CODE']),
    ]);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_SUBMITTED,
    ]);

    $component = Livewire::actingAs($admin)
        ->test(ProcurementReviewPanel::class, ['procurementRequest' => $request]);

    $component->call('openRevisionModal');

    expect($component->get('revisionModal'))->toBeFalse();
});

test('whatsapp guard blocks openRejectModal when WAHA is not connected', function () {
    config(['services.waha.enforce_for_procurement' => true]);
    Http::fake([
        '*/api/sessions/*' => Http::response(['status' => 'SCAN_QR_CODE']),
    ]);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_SUBMITTED,
    ]);

    $component = Livewire::actingAs($admin)
        ->test(ProcurementReviewPanel::class, ['procurementRequest' => $request]);

    $component->call('openRejectModal');

    expect($component->get('rejectModal'))->toBeFalse();
});

test('assign subsidiary succeeds when WAHA is connected', function () {
    config(['services.waha.enforce_for_procurement' => true]);
    Http::fake([
        '*/api/sessions/*' => Http::response(['status' => 'WORKING']),
    ]);

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $subsidiary = Subsidiary::factory()->create();
    TaxRule::create([
        'tax_type' => TaxRule::TAX_PPN,
        'name' => 'PPN Aktif',
        'status' => TaxRule::STATUS_ACTIVE,
        'rate' => 11,
        'calculation_method' => 'percentage',
        'legal_basis' => 'Dasar hukum untuk pengujian.',
        'approved_by' => $admin->id,
        'approved_at' => now(),
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);
    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);

    $component = Livewire::actingAs($admin)
        ->test(ProcurementReviewPanel::class, ['procurementRequest' => $request]);

    $component->set('subsidiaryId', $subsidiary->id);
    $component->call('assignSubsidiary');

    $component->assertHasNoErrors();
    expect($request->fresh()->subsidiary_id)->toBe($subsidiary->id);
});
