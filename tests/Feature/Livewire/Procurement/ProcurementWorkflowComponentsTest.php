<?php

use App\Livewire\Procurement\NegotiationPanel;
use App\Livewire\Procurement\ProcurementProcessingPanel;
use App\Livewire\Procurement\ProcurementRequestDetail;
use App\Livewire\Procurement\ProcurementReviewPanel;
use App\Models\BudgetYear;
use App\Models\FundingSource;
use App\Models\ItemUnit;
use App\Models\PackageCategory;
use App\Models\ProcurementDocument;
use App\Models\ProcurementNegotiation;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\School;
use App\Models\Subsidiary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

test('school can view own request details with item and actual status history', function () {
    $school = School::factory()->create([
        'name' => 'SMP Negeri Contoh',
        'npsn' => '12345678',
    ]);
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $this->actingAs($user);

    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_DRAFT,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 3,
        'estimated_price' => 25000,
    ]);
    $request->recordHistory($user, ProcurementRequest::STATUS_DRAFT, 'Draf pengajuan dibuat.');

    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->assertStatus(200)
        ->assertSee('Detail Pengajuan Pengadaan Barang')
        ->assertSee('PGN-'.$request->created_at->format('Y').'-'.str_pad((string) $request->id, 4, '0', STR_PAD_LEFT))
        ->assertSee('SMP Negeri Contoh')
        ->assertSee('Kertas HVS')
        ->assertSee('Rp 75.000')
        ->call('setActiveTab', 'riwayat')
        ->assertSee('Draf pengajuan dibuat.')
        ->assertSee('Kirim Pengajuan')
        ->assertSee('Hapus Pengajuan')
        ->assertDontSee('Review Pengajuan')
        ->assertDontSee('Selesaikan Pengadaan');
});

test('school cannot view another school request', function () {
    $school = School::factory()->create();
    $anotherSchool = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $request = ProcurementRequest::factory()->create(['school_id' => $anotherSchool->id]);

    $this->actingAs($user);

    expect(fn () => app(ProcurementRequestDetail::class)->mount($request))
        ->toThrow(HttpException::class);
});

test('procurement detail tabs switch visible content and default to negotiation when active', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_DRAFT,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);
    $this->actingAs($user);

    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->assertSet('activeTab', 'informasi')
        ->assertSee('Informasi & Barang')
        ->assertSee('Detail Barang');

    // Setelah verifikasi, tab Dokumen & Ruang Negosiasi terbuka (stage-gating).
    $admin = User::factory()->admin()->create();
    $verified = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $verified->id]);

    Livewire::actingAs($admin)
        ->test(ProcurementRequestDetail::class, ['procurementRequest' => $verified])
        ->assertSet('activeTab', 'informasi')
        ->call('setActiveTab', 'dokumen')
        ->assertSet('activeTab', 'dokumen')
        ->assertSee('Dokumen Terkait')
        ->assertSee('Ringkasan pengajuan')
        ->call('setActiveTab', 'negosiasi')
        ->assertSet('activeTab', 'negosiasi')
        ->assertSee('Ruang Negosiasi')
        ->assertDontSee('Detail Barang');

    $negotiatingRequest = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $negotiatingRequest->id]);
    $negotiatingRequest->assignSubsidiary(Subsidiary::factory()->create(), $admin);
    $negotiatingRequest->startNegotiation($admin);

    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $negotiatingRequest])
        ->assertSet('activeTab', 'negosiasi')
        ->assertSee('Negosiasi Harga Per Item');
});

test('pengiriman tab shows goods list and verification evidence panel', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_PROCESSING,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 10,
    ]);
    $this->actingAs($user);

    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->call('setActiveTab', 'pengiriman')
        ->assertSet('activeTab', 'pengiriman')
        ->assertSee('Daftar Barang yang Diterima')
        ->assertSee('Kertas HVS')
        ->assertSee('Form Penerimaan');
});

test('admin pengiriman tab shows shipment cards and hides school receipt form', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_PROCESSING,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Proyektor',
        'quantity' => 5,
    ]);

    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->call('setActiveTab', 'pengiriman')
        ->assertSet('activeTab', 'pengiriman')
        ->assertSee('Pengiriman Barang')
        ->assertSee('Informasi Pengiriman')
        ->assertSee('Daftar Barang Pengadaan')
        ->assertSee('Status Pengiriman')
        ->assertSee('Persiapan Pengiriman')
        ->assertSee('Total')
        ->assertSee('Pengajuan Disetujui')
        ->assertSee('Dalam Pengiriman')
        ->assertSee('rounded-lg border border-gray-200 bg-white shadow-sm', false)
        ->assertSee('Buat Pengiriman', false)
        ->assertDontSee('Form Penerimaan');
});

test('processing panel shows ordered shipped and remaining shipping quantities', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_PROCESSING,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Proyektor',
        'quantity' => 5,
    ]);

    Livewire::test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->assertSee('dipesan 5')
        ->assertSee('terkirim 0')
        ->assertSee('sisa kirim 5')
        ->assertDontSee('Simpan Penerimaan (Draf)')
        ->assertDontSee('Penerimaan Barang');
});

test('admin panel shows school draft receipts awaiting verification without receipt input form', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_PROCESSING,
    ]);
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Proyektor',
        'quantity' => 5,
    ]);

    $receipt = $request->receipts()->create([
        'received_at' => now()->toDateString(),
        'recorded_by' => $admin->id,
        'notes' => 'Draf dari sekolah',
    ]);
    $receipt->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 3,
        'condition' => 'good',
        'follow_up_status' => 'none',
    ]);

    Livewire::test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->assertSee('Daftar Penerimaan Menunggu Verifikasi')
        ->assertSee('Verifikasi Penerimaan')
        ->assertSee('Draf Sekolah')
        ->assertSee('Proyektor: 3')
        ->assertDontSee('Simpan Penerimaan')
        ->assertDontSee('Jumlah diterima');
});

test('processing panel disables invoice button and lists unmet invoice guards', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_RECEIVED,
        'totals_locked_at' => now(),
        'tax_configuration_validated' => true,
        'tax_configuration_basis' => 'uji tampilan invoice',
        'tax_configuration_validated_by' => $admin->id,
        'tax_configuration_validated_at' => now(),
        'is_taxable' => true,
        'ppn_rate' => 11,
    ]);
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Proyektor',
        'quantity' => 5,
    ]);
    $receipt = $request->receipts()->create([
        'received_at' => now()->toDateString(),
        'recorded_by' => $admin->id,
        'verified_at' => now(),
        'verified_by' => $admin->id,
    ]);
    $receipt->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
        'condition' => 'good',
        'follow_up_status' => 'none',
    ]);
    $bast = new ProcurementDocument([
        'procurement_request_id' => $request->id,
        'document_type' => 'bast',
        'document_number' => 'BAST/UJI/'.now()->format('Y'),
        'document_date' => now()->toDateString(),
        'issued_by' => $admin->id,
    ]);
    $bast->issued_at = now();
    $bast->save();

    Livewire::test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->assertSee('Invoice dan Pembayaran')
        ->assertSee('Proses Invoice')
        ->assertDontSee('Syarat invoice belum lengkap');

    $request->forceFill(['tax_configuration_validated' => false])->save();

    Livewire::test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->assertSee('Syarat invoice belum lengkap: Konfigurasi pajak belum tervalidasi')
        ->assertDontSee('Status penerimaan belum Received')
        ->assertDontSee('BAST belum diterbitkan');
});

test('negotiation panel only renders rounds belonging to its request', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
    ]);
    $request->assignSubsidiary(Subsidiary::factory()->create(), $admin);
    $request->startNegotiation($admin);

    $otherRequest = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    $otherItem = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $otherRequest->id,
    ]);
    $otherRequest->assignSubsidiary(Subsidiary::factory()->create(), $admin);
    $otherRequest->startNegotiation($admin);
    ProcurementNegotiation::offer(
        $otherItem,
        $admin,
        ProcurementNegotiation::OFFERED_BY_ADMIN,
        123456,
        'Catatan transaksi lain'
    );

    Livewire::test(NegotiationPanel::class, ['procurementRequest' => $request])
        ->set('selectedItemId', $otherItem->id)
        ->assertDontSee('Catatan transaksi lain')
        ->assertDontSee('123.456');
});

test('internal staff sees the review panel embedded in request details', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    $subsidiary = Subsidiary::factory()->create([
        'name' => 'Entitas Aktif untuk Review',
        'npwp' => '12345678901',
    ]);
    Subsidiary::factory()->create([
        'name' => 'Entitas Nonaktif untuk Review',
        'status' => Subsidiary::STATUS_INACTIVE,
    ]);
    $request->assignSubsidiary($subsidiary, $admin);

    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->assertSee('Review & Penetapan Pengajuan')
        ->assertSee('Teruskan ke Negosiasi');

    Livewire::test(ProcurementReviewPanel::class, ['procurementRequest' => $request])
        ->assertSee('Entitas Aktif untuk Review · NPWP 12345678901')
        ->assertDontSee('Entitas Nonaktif untuk Review');
});

test('school can submit its own draft from the detail page', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $this->actingAs($user);

    $category = PackageCategory::factory()->create(['is_active' => true]);
    $year = BudgetYear::factory()->create(['is_active' => true]);
    $source = FundingSource::factory()->create(['is_active' => true]);
    $school->fundingSources()->attach($source);
    $unit = ItemUnit::factory()->create(['is_active' => true]);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $user->school_id,
        'package_category_id' => $category->id,
        'budget_year_id' => $year->id,
        'funding_source_id' => $source->id,
        'status' => ProcurementRequest::STATUS_DRAFT,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'unit_id' => $unit->id,
    ]);

    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->call('submitRequest')
        ->assertHasNoErrors()
        ->assertSee('Menunggu Verifikasi');

    expect($request->refresh()->status)->toBe(ProcurementRequest::STATUS_SUBMITTED);

    $this->assertDatabaseHas('procurement_request_histories', [
        'procurement_request_id' => $request->id,
        'user_id' => $user->id,
        'status' => ProcurementRequest::STATUS_SUBMITTED,
    ]);
});

test('school can soft delete its own draft from detail and preserve its history', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_DRAFT,
    ]);
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
    ]);
    $request->recordHistory($user, ProcurementRequest::STATUS_DRAFT, 'Draf tetap tercatat.');

    Livewire::actingAs($user)
        ->test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->call('confirmDeleteDraft')
        ->assertSet('confirmingDeleteDraft', true)
        ->assertSee('Ya, Hapus')
        ->call('deleteDraft')
        ->assertRedirect(route('procurement.index'));

    $this->assertSoftDeleted('procurement_requests', ['id' => $request->id]);
    $this->assertSoftDeleted('procurement_request_items', ['id' => $item->id]);
    $this->assertDatabaseHas('procurement_request_histories', [
        'procurement_request_id' => $request->id,
        'notes' => 'Draf tetap tercatat.',
    ]);
});

test('school cannot delete a request that is not a draft from detail', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_NEEDS_REVISION,
    ]);
    $component = app(ProcurementRequestDetail::class);
    $component->procurementRequest = $request;
    $this->actingAs($user);

    expect(fn () => $component->deleteDraft())
        ->toThrow(HttpException::class);

    expect($request->fresh()->status)->toBe(ProcurementRequest::STATUS_NEEDS_REVISION);
});

test('school cannot submit a request with inactive item unit from the detail page', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $this->actingAs($user);

    $category = PackageCategory::factory()->create(['is_active' => true]);
    $year = BudgetYear::factory()->create(['is_active' => true]);
    $source = FundingSource::factory()->create(['is_active' => true]);
    $school->fundingSources()->attach($source);
    $inactiveUnit = ItemUnit::factory()->create(['is_active' => false]);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'package_category_id' => $category->id,
        'budget_year_id' => $year->id,
        'funding_source_id' => $source->id,
        'status' => ProcurementRequest::STATUS_DRAFT,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'unit_id' => $inactiveUnit->id,
    ]);

    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->call('submitRequest');

    expect($request->fresh()->status)->toBe(ProcurementRequest::STATUS_DRAFT);
    $this->assertDatabaseMissing('procurement_request_histories', [
        'procurement_request_id' => $request->id,
        'status' => ProcurementRequest::STATUS_SUBMITTED,
    ]);
});

test('admin can request a revision with a recorded reason', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_SUBMITTED]);

    Livewire::test(ProcurementReviewPanel::class, ['procurementRequest' => $request])
        ->set('revisionReason', 'Lengkapi rincian spesifikasi barang.')
        ->call('requestRevision')
        ->assertHasNoErrors()
        ->assertSet('revisionModal', false)
        ->assertSet('revisionReason', '');

    expect($request->refresh()->status)->toBe(ProcurementRequest::STATUS_NEEDS_REVISION);
    $this->assertDatabaseHas('procurement_request_histories', [
        'procurement_request_id' => $request->id,
        'user_id' => $admin->id,
        'status' => ProcurementRequest::STATUS_NEEDS_REVISION,
        'notes' => 'Revisi diminta: Lengkapi rincian spesifikasi barang.',
    ]);
});

test('revision reason is required and submitted request remains unchanged', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_SUBMITTED]);

    Livewire::test(ProcurementReviewPanel::class, ['procurementRequest' => $request])
        ->set('revisionReason', '')
        ->call('requestRevision')
        ->assertHasErrors(['revisionReason' => 'required']);

    expect($request->fresh()->status)->toBe(ProcurementRequest::STATUS_SUBMITTED);
});

test('school cannot call internal review actions', function () {
    $user = User::factory()->school()->create();
    $this->actingAs($user);

    $request = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_SUBMITTED]);

    $component = app(ProcurementReviewPanel::class);
    $component->procurementRequest = $request;

    expect(fn () => $component->verify())
        ->toThrow(HttpException::class);

    expect($request->fresh()->status)->toBe(ProcurementRequest::STATUS_SUBMITTED);
});

test('admin can verify a submitted request with actor and timestamp recorded', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_SUBMITTED]);

    Livewire::test(ProcurementReviewPanel::class, ['procurementRequest' => $request])
        ->call('verify')
        ->assertHasNoErrors()
        ->assertSee('Anak Perusahaan belum ditetapkan.');

    $verifiedRequest = $request->fresh();

    expect($verifiedRequest->status)->toBe(ProcurementRequest::STATUS_VERIFIED)
        ->and($verifiedRequest->reviewed_at)->not->toBeNull()
        ->and($verifiedRequest->reviewed_by)->toBe($admin->id)
        ->and($verifiedRequest->verified_at)->toBeNull()
        ->and($verifiedRequest->verified_by)->toBeNull();
});

test('admin can continue a verified request to negotiation from the review panel', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);
    $subsidiary = Subsidiary::factory()->create();
    $request->assignSubsidiary($subsidiary, $admin);

    Livewire::test(ProcurementReviewPanel::class, ['procurementRequest' => $request])
        ->assertSee('Teruskan ke Negosiasi')
        ->call('confirmStartNegotiation')
        ->assertSet('negotiationModal', true)
        ->assertSee('Mulai tahap negosiasi harga?')
        ->call('startNegotiation')
        ->assertSet('negotiationModal', false)
        ->assertHasNoErrors()
        ->assertSee('Anak Perusahaan wajib ditetapkan sebelum');

    expect($request->fresh()->status)->toBe(ProcurementRequest::STATUS_NEGOTIATION);
    $this->assertDatabaseHas('procurement_request_histories', [
        'procurement_request_id' => $request->id,
        'user_id' => $admin->id,
        'status' => ProcurementRequest::STATUS_NEGOTIATION,
    ]);
});

test('negotiation panel is shown and subsidiary selection is hidden after negotiation starts', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);
    $subsidiary = Subsidiary::factory()->create();
    $request->assignSubsidiary($subsidiary, $admin);
    $request->startNegotiation($admin);

    Livewire::test(ProcurementReviewPanel::class, ['procurementRequest' => $request])
        ->assertSee($subsidiary->name)
        ->assertDontSee('Anak Perusahaan aktif')
        ->assertDontSee('Simpan Penetapan');

    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->assertSee('Negosiasi Harga Per Item')
        ->assertSet('activeTab', 'negosiasi')
        ->assertSee('Kirim Penawaran');

    $school = School::factory()->create();
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $schoolRequest = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    $schoolItem = ProcurementRequestItem::factory()->create(['procurement_request_id' => $schoolRequest->id]);
    $schoolRequest->assignSubsidiary(Subsidiary::factory()->create(), $admin);
    $schoolRequest->startNegotiation($admin);

    Livewire::actingAs($schoolUser)
        ->test(ProcurementRequestDetail::class, ['procurementRequest' => $schoolRequest])
        ->assertSee('Negosiasi Harga Per Item')
        ->assertSee('Menunggu Admin/Superadmin mengajukan penawaran')
        ->assertDontSee('Ajukan Penawaran Balik')
        ->assertDontSee('Masukkan harga');

    ProcurementNegotiation::offer(
        $schoolItem,
        $admin,
        ProcurementNegotiation::OFFERED_BY_ADMIN,
        95000
    );

    Livewire::actingAs($schoolUser)
        ->test(ProcurementRequestDetail::class, ['procurementRequest' => $schoolRequest])
        ->assertSee('Ajukan Penawaran Balik')
        ->assertSee('Masukkan harga');

    ProcurementNegotiation::offer(
        $schoolItem,
        $schoolUser,
        ProcurementNegotiation::OFFERED_BY_SCHOOL,
        90000
    );

    Livewire::actingAs($admin)
        ->test(ProcurementRequestDetail::class, ['procurementRequest' => $schoolRequest])
        ->assertSee('Ajukan Penawaran')
        ->assertSee('Masukkan harga');

    Livewire::actingAs($schoolUser)
        ->test(ProcurementRequestDetail::class, ['procurementRequest' => $schoolRequest])
        ->assertSee('Menunggu Admin/Superadmin mengajukan penawaran')
        ->assertDontSee('Masukkan harga');

    Livewire::actingAs($admin)
        ->test(ProcurementReviewPanel::class, ['procurementRequest' => $request])
        ->set('subsidiaryId', Subsidiary::factory()->create()->id)
        ->call('assignSubsidiary')
        ->assertStatus(403);
});

test('negotiation model enforces admin first and alternates offer turns', function () {
    $school = School::factory()->create();
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $admin = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
    ]);
    $request->assignSubsidiary(Subsidiary::factory()->create(), $admin);
    $request->startNegotiation($admin);

    expect(fn () => ProcurementNegotiation::offer(
        $item,
        $schoolUser,
        ProcurementNegotiation::OFFERED_BY_SCHOOL,
        90000
    ))->toThrow(LogicException::class, 'Giliran penawaran saat ini adalah Admin Pusat.');

    $adminOffer = ProcurementNegotiation::offer(
        $item,
        $admin,
        ProcurementNegotiation::OFFERED_BY_ADMIN,
        95000
    );
    expect($item->fresh()->nextOfferBy())->toBe(ProcurementNegotiation::OFFERED_BY_SCHOOL);

    ProcurementNegotiation::offer(
        $item,
        $schoolUser,
        ProcurementNegotiation::OFFERED_BY_SCHOOL,
        90000
    );
    expect($item->fresh()->nextOfferBy())->toBe(ProcurementNegotiation::OFFERED_BY_ADMIN);

    expect($adminOffer->refresh()->status)->toBe(ProcurementNegotiation::STATUS_COUNTERED);
});

test('admin can accept school offer without rejection controls', function () {
    Storage::fake('public');
    $letterheadPath = UploadedFile::fake()->image('kop.png')->store('subsidiary-letterheads', 'public');
    $school = School::factory()->create();
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $admin = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
    ]);
    $request->assignSubsidiary(Subsidiary::factory()->create(['letterhead_path' => $letterheadPath]), $admin);
    $request->startNegotiation($admin);

    $schoolOffer = ProcurementNegotiation::offer(
        $item,
        $admin,
        ProcurementNegotiation::OFFERED_BY_ADMIN,
        95000
    );
    ProcurementNegotiation::offer(
        $item,
        $schoolUser,
        ProcurementNegotiation::OFFERED_BY_SCHOOL,
        90000
    );
    $schoolOffer->refresh();
    $latestSchoolOffer = ProcurementNegotiation::query()
        ->where('procurement_request_item_id', $item->id)
        ->latest('round_number')
        ->firstOrFail();

    Livewire::actingAs($admin)
        ->test(NegotiationPanel::class, ['procurementRequest' => $request])
        ->assertSee('Terima Penawaran Sekolah')
        ->assertDontSee('Tolak Tawaran Harga')
        ->assertDontSee('Tolak Tawaran')
        ->call('accept', $latestSchoolOffer->id)
        ->assertHasNoErrors();

    expect($latestSchoolOffer->fresh()->status)->toBe(ProcurementNegotiation::STATUS_ACCEPTED)
        ->and($latestSchoolOffer->fresh()->provider_approved_at)->not->toBeNull()
        ->and($item->fresh()->official_price)->toEqual(90000)
        ->and($request->fresh()->status)->toBe(ProcurementRequest::STATUS_PRICE_AGREED);
});

test('non-internal users cannot access the review panel', function () {
    $user = User::factory()->school()->create();
    $this->actingAs($user);
    $request = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_VERIFIED]);

    expect(fn () => app(ProcurementReviewPanel::class)->mount($request))
        ->toThrow(HttpException::class);
});

test('admin can reject a submitted request with a recorded reason', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $request = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_SUBMITTED]);

    Livewire::test(ProcurementReviewPanel::class, ['procurementRequest' => $request])
        ->set('rejectReason', 'Dokumen pendukung tidak lengkap.')
        ->call('reject')
        ->assertHasNoErrors()
        ->assertSet('rejectModal', false);

    expect($request->fresh()->status)->toBe(ProcurementRequest::STATUS_REJECTED);
    $this->assertDatabaseHas('procurement_request_histories', [
        'procurement_request_id' => $request->id,
        'user_id' => $admin->id,
        'status' => ProcurementRequest::STATUS_REJECTED,
        'notes' => 'Ditolak: Dokumen pendukung tidak lengkap.',
    ]);
});

test('review panel only exposes rule-based tax evaluation', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $request = ProcurementRequest::factory()->create();

    $component = Livewire::test(ProcurementReviewPanel::class, ['procurementRequest' => $request])
        ->assertDontSee('Evaluasi Aturan Pajak')
        ->assertDontSee('Tarif PPN')
        ->assertDontSee('saveTaxConfiguration');

    expect(property_exists($component->instance(), 'ppnRate'))->toBeFalse()
        ->and(method_exists($component->instance(), 'saveTaxConfiguration'))->toBeFalse();
});

test('school can sign and issue purchase order from processing panel', function () {
    Storage::fake('public');
    $letterheadPath = UploadedFile::fake()->image('kop.png')->store('subsidiary-letterheads', 'public');

    $school = School::factory()->create([
        'name' => 'SMP Contoh',
        'principal_name' => 'Kepala Sekolah Contoh',
        'principal_nip' => '123456789012',
    ]);
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $admin = User::factory()->admin()->create();

    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 3,
        'estimated_price' => 25000,
        'official_price' => 25000,
    ]);
    $subsidiary = Subsidiary::factory()->create(['letterhead_path' => $letterheadPath]);
    $request->assignSubsidiary($subsidiary, $admin, ['is_taxable' => false]);
    $request->lockTotals();
    $request->update([
        'status' => ProcurementRequest::STATUS_PRICE_AGREED,
        'tax_configuration_validated' => true,
        'tax_configuration_validated_at' => now(),
        'tax_configuration_validated_by' => $admin->id,
        'tax_configuration_basis' => 'uji coba',
        'is_taxable' => false,
    ]);

    // Tombol SP masih disembunyikan meski nama Kepala Sekolah sudah terisi,
    // selama penandatangan Pemeriksa Barang belum tersimpan.
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->assertStatus(200)
        ->assertSee('Penandatanganan & Penerbitan Surat Pesanan')
        ->assertSee($school->principal_name)
        ->assertSee('Pemeriksa Barang')
        ->assertDontSee('Terbitkan Surat Pesanan (SP)')
        ->assertSee('Simpan data penandatanganan terlebih dahulu untuk menampilkan tombol Terbitkan Surat Pesanan.');

    // Sekolah menyimpan data Pemeriksa Barang (Kepala Sekolah otomatis dari DB).
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->set('inspectorName', 'Pemeriksa Contoh')
        ->set('inspectorTitle', 'Pemeriksa Barang')
        ->call('saveSignatories')
        ->assertHasNoErrors();

    // Setelah disimpan, tombol Ubah dan Terbitkan Surat Pesanan muncul tanpa reload manual.
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->assertSee('Ubah')
        ->assertSee('Terbitkan Surat Pesanan (SP)')
        ->call('issuePurchaseOrder')
        ->assertHasNoErrors();

    expect($request->fresh()->hasIssuedDocument('purchase_order'))->toBeTrue()
        ->and($request->fresh()->documents()->where('document_type', 'purchase_order')->count())->toBe(1)
        ->and($request->fresh()->signatories->where('role', 'inspector')->first()->name)->toBe('Pemeriksa Contoh');
});

test('saveSignatories menolak inspectorName yang hanya berisi spasi', function () {
    Storage::fake('public');
    $school = School::factory()->create([
        'name' => 'SMP Contoh',
        'principal_name' => 'Kepala Sekolah Contoh',
    ]);
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_PRICE_AGREED,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 3,
        'estimated_price' => 25000,
        'official_price' => 25000,
    ]);

    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->set('inspectorName', '   ')
        ->set('inspectorTitle', 'Pemeriksa Barang')
        ->call('saveSignatories')
        ->assertHasErrors(['inspectorName']);
});

test('issuePurchaseOrder ditolak ketika signatories belum lengkap di database', function () {
    Storage::fake('public');
    $school = School::factory()->create([
        'name' => 'SMP Contoh',
        'principal_name' => 'Kepala Sekolah Contoh',
    ]);
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $admin = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 3,
        'estimated_price' => 25000,
        'official_price' => 25000,
    ]);
    $subsidiary = Subsidiary::factory()->create();
    $request->assignSubsidiary($subsidiary, $admin, ['is_taxable' => false]);
    $request->update([
        'status' => ProcurementRequest::STATUS_PRICE_AGREED,
        'totals_locked_at' => now(),
        'tax_configuration_validated' => true,
        'tax_configuration_validated_at' => now(),
        'tax_configuration_validated_by' => $admin->id,
        'tax_configuration_basis' => 'uji coba',
        'is_taxable' => false,
    ]);

    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->call('issuePurchaseOrder');

    expect($request->fresh()->hasIssuedDocument('purchase_order'))->toBeFalse();
});

test('POST documents.issue purchase_order ditolak ketika signatories belum lengkap', function () {
    Storage::fake('public');
    $school = School::factory()->create([
        'name' => 'SMP Contoh',
        'principal_name' => 'Kepala Sekolah Contoh',
    ]);
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $admin = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 3,
        'estimated_price' => 25000,
        'official_price' => 25000,
    ]);
    $subsidiary = Subsidiary::factory()->create();
    $request->assignSubsidiary($subsidiary, $admin, ['is_taxable' => false]);
    $request->update([
        'status' => ProcurementRequest::STATUS_PRICE_AGREED,
        'totals_locked_at' => now(),
        'tax_configuration_validated' => true,
        'tax_configuration_validated_at' => now(),
        'tax_configuration_validated_by' => $admin->id,
        'tax_configuration_basis' => 'uji coba',
        'is_taxable' => false,
    ]);

    $response = $this->actingAs($schoolUser)
        ->post(route('procurement.documents.issue', ['procurementRequest' => $request, 'type' => 'purchase_order']));

    $response->assertStatus(500);
    expect($request->fresh()->hasIssuedDocument('purchase_order'))->toBeFalse();
});

test('editSignatories menyembunyikan tombol SP, lalu Simpan Perubahan memunculkan kembali tombol SP', function () {
    Storage::fake('public');
    $school = School::factory()->create([
        'name' => 'SMP Contoh',
        'principal_name' => 'Kepala Sekolah Contoh',
    ]);
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $admin = User::factory()->admin()->create();

    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 3,
        'estimated_price' => 25000,
        'official_price' => 25000,
    ]);
    $subsidiary = Subsidiary::factory()->create();
    $request->assignSubsidiary($subsidiary, $admin, ['is_taxable' => false]);
    $request->lockTotals();
    $request->update([
        'status' => ProcurementRequest::STATUS_PRICE_AGREED,
        'tax_configuration_validated' => true,
        'tax_configuration_validated_at' => now(),
        'tax_configuration_validated_by' => $admin->id,
        'tax_configuration_basis' => 'uji coba',
        'is_taxable' => false,
    ]);

    // Simpan penandatanganan terlebih dahulu (state 2).
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->set('inspectorName', 'Pemeriksa Awal')
        ->set('inspectorTitle', 'Pemeriksa Barang')
        ->call('saveSignatories')
        ->assertHasNoErrors();

    // State 2: tombol Ubah dan Terbitkan SP tampil (instance terpisah).
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->assertSee('Ubah')
        ->assertSee('Terbitkan Surat Pesanan (SP)');

    // Klik Ubah: tombol SP tersembunyi; ubah input lalu simpan (instance terpisah).
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->call('editSignatories')
        ->assertDontSee('Terbitkan Surat Pesanan (SP)')
        ->set('inspectorName', 'Pemeriksa Diubah')
        ->set('inspectorTitle', 'Pemeriksa Barang')
        ->call('saveSignatories')
        ->assertHasNoErrors();

    // Setelah disimpan ulang, tombol SP muncul kembali (instance terpisah).
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->assertSee('Terbitkan Surat Pesanan (SP)')
        ->assertSee('Pemeriksa Diubah');

    expect($request->fresh()->signatories->where('role', 'inspector')->first()->name)->toBe('Pemeriksa Diubah');
});

test('cancelEditSignatories mengembalikan nilai input ke data DB dan tombol SP muncul lagi', function () {
    Storage::fake('public');
    $school = School::factory()->create([
        'name' => 'SMP Contoh',
        'principal_name' => 'Kepala Sekolah Contoh',
    ]);
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $admin = User::factory()->admin()->create();

    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 3,
        'estimated_price' => 25000,
        'official_price' => 25000,
    ]);
    $subsidiary = Subsidiary::factory()->create();
    $request->assignSubsidiary($subsidiary, $admin, ['is_taxable' => false]);
    $request->lockTotals();
    $request->update([
        'status' => ProcurementRequest::STATUS_PRICE_AGREED,
        'tax_configuration_validated' => true,
        'tax_configuration_validated_at' => now(),
        'tax_configuration_validated_by' => $admin->id,
        'tax_configuration_basis' => 'uji coba',
        'is_taxable' => false,
    ]);

    // Simpan penandatanganan (state 2).
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->set('inspectorName', 'Pemeriksa Asli')
        ->set('inspectorTitle', 'Pemeriksa Barang')
        ->call('saveSignatories')
        ->assertHasNoErrors();

    // Klik Ubah, ubah input sementara, lalu Batal: nilai kembali ke DB dan tombol SP muncul.
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->call('editSignatories')
        ->set('inspectorName', 'Pemeriksa Diubah Sementara')
        ->call('cancelEditSignatories')
        ->assertHasNoErrors()
        ->assertSee('Terbitkan Surat Pesanan (SP)')
        ->assertDontSee('Pemeriksa Diubah Sementara')
        ->assertSee('Pemeriksa Asli');
});

test('saveSignatories ditolak ketika Surat Pesanan sudah terbit dan data DB tidak berubah', function () {
    Storage::fake('public');
    $school = School::factory()->create([
        'name' => 'SMP Contoh',
        'principal_name' => 'Kepala Sekolah Contoh',
    ]);
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $admin = User::factory()->admin()->create();

    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 3,
        'estimated_price' => 25000,
        'official_price' => 25000,
    ]);
    $subsidiary = Subsidiary::factory()->create();
    $request->assignSubsidiary($subsidiary, $admin, ['is_taxable' => false]);
    $request->lockTotals();
    $request->update([
        'status' => ProcurementRequest::STATUS_PRICE_AGREED,
        'tax_configuration_validated' => true,
        'tax_configuration_validated_at' => now(),
        'tax_configuration_validated_by' => $admin->id,
        'tax_configuration_basis' => 'uji coba',
        'is_taxable' => false,
    ]);

    // Simpan penandatanganan dan terbitkan SP.
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->set('inspectorName', 'Pemeriksa Asli')
        ->set('inspectorTitle', 'Pemeriksa Barang')
        ->call('saveSignatories')
        ->assertHasNoErrors();

    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->call('issuePurchaseOrder')
        ->assertHasNoErrors();

    expect($request->fresh()->hasIssuedDocument('purchase_order'))->toBeTrue();

    // Mencoba simpan ulang penandatanganan setelah SP terbit harus ditolak.
    Livewire::actingAs($schoolUser)
        ->test(ProcurementProcessingPanel::class, ['procurementRequest' => $request])
        ->set('inspectorName', 'Pemeriksa Diubah Paksa')
        ->call('saveSignatories');

    // Data di DB tidak berubah.
    expect($request->fresh()->signatories->where('role', 'inspector')->first()->name)->toBe('Pemeriksa Asli');
});

test('school from another transaction cannot issue purchase order', function () {
    $school = School::factory()->create(['principal_name' => 'Kepala Sekolah Lain']);
    $schoolUser = User::factory()->school()->create(['school_id' => $school->id]);
    $otherSchool = School::factory()->create(['principal_name' => 'Kepala Sekolah Lainnya']);
    $request = ProcurementRequest::factory()->create([
        'school_id' => $otherSchool->id,
        'status' => ProcurementRequest::STATUS_PRICE_AGREED,
        'totals_locked_at' => now(),
    ]);

    expect(fn () => app(ProcurementProcessingPanel::class)
        ->mount($request))
        ->toThrow(HttpException::class);
});

test('detail opens on pengiriman tab for received, invoiced, and payment_pending without ?tab=', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $this->actingAs($user);

    foreach ([
        ProcurementRequest::STATUS_RECEIVED,
        ProcurementRequest::STATUS_INVOICED,
        ProcurementRequest::STATUS_PAYMENT_PENDING,
    ] as $status) {
        $request = ProcurementRequest::factory()->create([
            'school_id' => $school->id,
            'status' => $status,
        ]);
        ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);

        Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
            ->assertSet('activeTab', 'pengiriman');

        $request->delete();
    }
});

test('detail opens on dokumen tab for completed without ?tab=', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $this->actingAs($user);

    $request = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'status' => ProcurementRequest::STATUS_COMPLETED,
    ]);
    ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);

    Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
        ->assertSet('activeTab', 'dokumen');
});

test('detail keeps pengiriman tab for price_agreed, processing, partially_received, and disputed without ?tab=', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $this->actingAs($user);

    foreach ([
        ProcurementRequest::STATUS_PRICE_AGREED,
        ProcurementRequest::STATUS_PROCESSING,
        ProcurementRequest::STATUS_PARTIALLY_RECEIVED,
        ProcurementRequest::STATUS_DISPUTED,
    ] as $status) {
        $request = ProcurementRequest::factory()->create([
            'school_id' => $school->id,
            'status' => $status,
        ]);
        ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);

        Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
            ->assertSet('activeTab', 'pengiriman');

        $request->delete();
    }
});

test('school sees waiting indicator on pengiriman tab for received, invoiced, and payment_pending', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $this->actingAs($user);

    foreach ([
        ProcurementRequest::STATUS_RECEIVED,
        ProcurementRequest::STATUS_INVOICED,
        ProcurementRequest::STATUS_PAYMENT_PENDING,
    ] as $status) {
        $request = ProcurementRequest::factory()->create([
            'school_id' => $school->id,
            'status' => $status,
        ]);
        ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);

        Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
            ->assertSet('activeTab', 'pengiriman')
            ->assertSee('Sedang menunggu pihak terkait');

        $request->delete();
    }
});

test('school sees no tab indicator on rejected or cancelled status', function () {
    $school = School::factory()->create();
    $user = User::factory()->school()->create(['school_id' => $school->id]);
    $this->actingAs($user);

    foreach ([
        ProcurementRequest::STATUS_REJECTED,
        ProcurementRequest::STATUS_CANCELLED,
    ] as $status) {
        $request = ProcurementRequest::factory()->create([
            'school_id' => $school->id,
            'status' => $status,
        ]);
        ProcurementRequestItem::factory()->create(['procurement_request_id' => $request->id]);

        Livewire::test(ProcurementRequestDetail::class, ['procurementRequest' => $request])
            ->assertDontSee('Sedang menunggu pihak terkait')
            ->assertDontSee('Giliran Anda bertindak di tab ini');

        $request->delete();
    }
});
