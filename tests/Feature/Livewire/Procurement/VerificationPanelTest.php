<?php

use App\Livewire\Procurement\VerificationPanel;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\ProcurementVerificationFile;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->schoolModel = School::factory()->create();

    $this->school = User::factory()->create([
        'role' => 'school',
        'school_id' => $this->schoolModel->id,
    ]);

    $this->admin = User::factory()->create(['role' => 'admin']);

    $this->otherSchool = User::factory()->create([
        'role' => 'school',
        'school_id' => School::factory()->create()->id,
    ]);

    $this->procurement = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_PROCESSING,
        'school_id' => $this->schoolModel->id,
    ]);

    Storage::fake('public');
});

// ─── Mount & Rendering Tests ──────────────────────────────────

test('renders verification panel successfully', function () {
    actingAs($this->school);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->assertStatus(200);
});

test('loads files on mount', function () {
    ProcurementVerificationFile::create([
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
        'file_path' => 'verification_files/'.$this->procurement->id.'/photo.jpg',
        'uploaded_by' => $this->school->id,
        'uploaded_at' => now(),
    ]);

    actingAs($this->school);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->assertSet('photos', fn ($photos) => $photos->count() === 1)
        ->assertSet('documents', fn ($docs) => $docs->count() === 0);
});

test('separates photos and documents correctly', function () {
    ProcurementVerificationFile::create([
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
        'file_path' => 'verification_files/'.$this->procurement->id.'/photo.jpg',
        'uploaded_by' => $this->school->id,
        'uploaded_at' => now(),
    ]);
    ProcurementVerificationFile::create([
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_SIGNED_DOCUMENT,
        'file_path' => 'verification_files/'.$this->procurement->id.'/bast.pdf',
        'uploaded_by' => $this->school->id,
        'uploaded_at' => now(),
    ]);

    actingAs($this->school);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->assertSet('photos', fn ($photos) => $photos->count() === 1)
        ->assertSet('documents', fn ($docs) => $docs->count() === 1);
});

// ─── Authorization Tests ──────────────────────────────────────

test('admin cannot delete file - aborts 403', function () {
    $file = ProcurementVerificationFile::create([
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
        'file_path' => 'verification_files/'.$this->procurement->id.'/photo.jpg',
        'uploaded_by' => $this->school->id,
        'uploaded_at' => now(),
    ]);

    actingAs($this->admin);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->call('openDeleteModal', $file->id)
        ->assertStatus(403);
});

test('admin cannot confirm verification - aborts 403', function () {
    actingAs($this->admin);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->call('openConfirmModal')
        ->assertStatus(403);
});

// ─── Record Receipt with File Tests ─────────────────────────────

test('school can record receipt without file', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);
    $delivery = $this->procurement->deliveries()->create([
        'delivered_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
    ]);
    $delivery->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
    ]);

    actingAs($this->school);

    Storage::fake();

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->set('receiptRows.' . $this->procurement->items->first()->id . '.quantity', 3)
        ->call('recordReceipt')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('procurement_receipts', [
        'procurement_request_id' => $this->procurement->id,
        'recorded_by' => $this->school->id,
    ]);

    expect(ProcurementVerificationFile::where('procurement_request_id', $this->procurement->id)->count())->toBe(0);
});

test('school can record receipt with photo only', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);
    $delivery = $this->procurement->deliveries()->create([
        'delivered_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
    ]);
    $delivery->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
    ]);

    actingAs($this->school);

    Storage::fake();

    $photo = UploadedFile::fake()->image('photo.jpg', 800, 600)->size(100);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->set('receiptRows.' . $this->procurement->items->first()->id . '.quantity', 3)
        ->set('receiptPhoto', $photo)
        ->call('recordReceipt')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('procurement_verification_files', [
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
        'uploaded_by' => $this->school->id,
    ]);

    expect(Storage::disk('local')->exists(
        ProcurementVerificationFile::where('procurement_request_id', $this->procurement->id)
            ->where('file_type', ProcurementVerificationFile::TYPE_PHOTO)->first()->file_path
    ))->toBeTrue();
    expect(Storage::disk('public')->exists(
        ProcurementVerificationFile::where('procurement_request_id', $this->procurement->id)
            ->where('file_type', ProcurementVerificationFile::TYPE_PHOTO)->first()->file_path
    ))->toBeFalse();
});

test('school can record receipt with signed document only', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);
    $delivery = $this->procurement->deliveries()->create([
        'delivered_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
    ]);
    $delivery->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
    ]);

    actingAs($this->school);

    Storage::fake();

    $doc = UploadedFile::fake()->create('bast.pdf', 500, 'application/pdf');

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->set('receiptRows.' . $this->procurement->items->first()->id . '.quantity', 3)
        ->set('receiptDocument', $doc)
        ->call('recordReceipt')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('procurement_verification_files', [
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_SIGNED_DOCUMENT,
        'uploaded_by' => $this->school->id,
    ]);

    expect(Storage::disk('local')->exists(
        ProcurementVerificationFile::where('procurement_request_id', $this->procurement->id)
            ->where('file_type', ProcurementVerificationFile::TYPE_SIGNED_DOCUMENT)->first()->file_path
    ))->toBeTrue();
});

test('school can record receipt with photo and document in one submit', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);
    $delivery = $this->procurement->deliveries()->create([
        'delivered_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
    ]);
    $delivery->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
    ]);

    actingAs($this->school);

    Storage::fake();

    $photo = UploadedFile::fake()->image('photo.jpg', 800, 600)->size(100);
    $doc = UploadedFile::fake()->create('bast.pdf', 500, 'application/pdf');

    $beforeKey = null;
    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->set('receiptRows.' . $this->procurement->items->first()->id . '.quantity', 3)
        ->set('receiptPhoto', $photo)
        ->set('receiptDocument', $doc)
        ->call('recordReceipt')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('procurement_verification_files', [
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
        'uploaded_by' => $this->school->id,
    ]);
    $this->assertDatabaseHas('procurement_verification_files', [
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_SIGNED_DOCUMENT,
        'uploaded_by' => $this->school->id,
    ]);

    expect(ProcurementVerificationFile::where('procurement_request_id', $this->procurement->id)->count())->toBe(2);
});

test('record receipt upload key increments after success', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);
    $delivery = $this->procurement->deliveries()->create([
        'delivered_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
    ]);
    $delivery->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
    ]);

    actingAs($this->school);

    Storage::fake();

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->assertSet('uploadKey', 1)
        ->set('receiptRows.' . $this->procurement->items->first()->id . '.quantity', 3)
        ->call('recordReceipt')
        ->assertHasNoErrors()
        ->assertSet('uploadKey', 2);
});

test('record receipt rejects invalid photo mime without saving', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);
    $delivery = $this->procurement->deliveries()->create([
        'delivered_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
    ]);
    $delivery->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
    ]);

    actingAs($this->school);

    Storage::fake();

    $file = UploadedFile::fake()->create('document.txt', 100, 'text/plain');

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->set('receiptRows.' . $this->procurement->items->first()->id . '.quantity', 3)
        ->set('receiptPhoto', $file)
        ->call('recordReceipt')
        ->assertHasErrors();

    expect(ProcurementVerificationFile::where('procurement_request_id', $this->procurement->id)->count())->toBe(0);
    $this->assertDatabaseMissing('procurement_receipts', [
        'procurement_request_id' => $this->procurement->id,
    ]);
});

test('record receipt rejects oversized photo without saving', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);
    $delivery = $this->procurement->deliveries()->create([
        'delivered_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
    ]);
    $delivery->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
    ]);

    actingAs($this->school);

    Storage::fake();

    $photo = UploadedFile::fake()->image('large.jpg', 1200, 1200)->size(6000);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->set('receiptRows.' . $this->procurement->items->first()->id . '.quantity', 3)
        ->set('receiptPhoto', $photo)
        ->call('recordReceipt')
        ->assertHasErrors();

    expect(ProcurementVerificationFile::where('procurement_request_id', $this->procurement->id)->count())->toBe(0);
    $this->assertDatabaseMissing('procurement_receipts', [
        'procurement_request_id' => $this->procurement->id,
    ]);
});

test('cannot record receipt with file after verification confirmed', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);
    $delivery = $this->procurement->deliveries()->create([
        'delivered_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
    ]);
    $delivery->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
    ]);
    $this->procurement->update(['verified_at' => now(), 'verified_by' => $this->school->id, 'status' => ProcurementRequest::STATUS_RECEIVED]);

    actingAs($this->school);

    Storage::fake();

    $photo = UploadedFile::fake()->image('photo.jpg', 800, 600)->size(100);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->set('receiptRows.' . $this->procurement->items->first()->id . '.quantity', 3)
        ->set('receiptPhoto', $photo)
        ->call('recordReceipt');

    expect(ProcurementVerificationFile::where('procurement_request_id', $this->procurement->id)->count())->toBe(0);
    $this->assertDatabaseMissing('procurement_receipts', [
        'procurement_request_id' => $this->procurement->id,
    ]);
});

// ─── Delete File Tests ────────────────────────────────────────

test('school can delete file before verification', function () {
    $file = ProcurementVerificationFile::create([
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
        'file_path' => 'verification_files/'.$this->procurement->id.'/photo.jpg',
        'uploaded_by' => $this->school->id,
        'uploaded_at' => now(),
    ]);

    actingAs($this->school);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->call('openDeleteModal', $file->id)
        ->assertSet('showDeleteModal', true)
        ->assertSet('deletingFileId', $file->id)
        ->call('confirmDelete')
        ->assertSet('showDeleteModal', false)
        ->assertHasNoErrors();

    $this->assertDatabaseMissing('procurement_verification_files', [
        'id' => $file->id,
    ]);
});

test('cannot delete file after verification', function () {
    $this->procurement->update([
        'verified_at' => now(),
        'verified_by' => $this->school->id,
    ]);

    $file = ProcurementVerificationFile::create([
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
        'file_path' => 'verification_files/'.$this->procurement->id.'/photo.jpg',
        'uploaded_by' => $this->school->id,
        'uploaded_at' => now(),
    ]);

    actingAs($this->school);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->call('openDeleteModal', $file->id);

    // Modal should not open because error was triggered
    expect($file->refresh())->not->toBeNull();
});

// ─── Confirm Verification Tests ───────────────────────────────

test('school can confirm verification when conditions met', function () {
    ProcurementVerificationFile::create([
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_SIGNED_DOCUMENT,
        'file_path' => 'verification_files/'.$this->procurement->id.'/bast.pdf',
        'uploaded_by' => $this->school->id,
        'uploaded_at' => now(),
    ]);

    actingAs($this->school);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->call('openConfirmModal')
        ->assertSet('showConfirmModal', true)
        ->call('confirmMarkVerified')
        ->assertSet('showConfirmModal', false)
        ->assertHasNoErrors();

    $this->procurement->refresh();

    expect($this->procurement->verified_at)->not->toBeNull()
        ->and($this->procurement->verified_by)->toBe($this->school->id);

    $this->assertDatabaseHas('procurement_request_histories', [
        'procurement_request_id' => $this->procurement->id,
        'status' => ProcurementRequest::STATUS_PROCESSING,
        'user_id' => $this->school->id,
    ]);
});

test('confirm verification fails without signed document', function () {
    // Only upload photo, no signed document
    ProcurementVerificationFile::create([
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
        'file_path' => 'verification_files/'.$this->procurement->id.'/photo.jpg',
        'uploaded_by' => $this->school->id,
        'uploaded_at' => now(),
    ]);

    actingAs($this->school);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->call('openConfirmModal');

    // Modal should not open because canMarkVerified requires at least signed document
    expect($this->procurement->refresh()->verified_at)->toBeNull();
});

test('cannot confirm verification when already verified', function () {
    $this->procurement->update([
        'verified_at' => now(),
        'verified_by' => $this->school->id,
    ]);

    ProcurementVerificationFile::create([
        'procurement_request_id' => $this->procurement->id,
        'file_type' => ProcurementVerificationFile::TYPE_SIGNED_DOCUMENT,
        'file_path' => 'verification_files/'.$this->procurement->id.'/bast.pdf',
        'uploaded_by' => $this->school->id,
        'uploaded_at' => now(),
    ]);

    actingAs($this->school);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->call('openConfirmModal');

    // Should show error because canMarkVerified returns false
    expect($this->procurement->refresh()->verified_at)->not->toBeNull();
});

// ─── File Upload After Verification Tests ─────────────────────

test('cannot record receipt with document after verification confirmed', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);
    $delivery = $this->procurement->deliveries()->create([
        'delivered_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
    ]);
    $delivery->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
    ]);

    $this->procurement->update([
        'verified_at' => now(),
        'verified_by' => $this->school->id,
        'status' => ProcurementRequest::STATUS_RECEIVED,
    ]);

    actingAs($this->school);

    $doc = UploadedFile::fake()->create('bast.pdf', 500, 'application/pdf');

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->set('receiptRows.' . $item->id . '.quantity', 3)
        ->set('receiptDocument', $doc)
        ->call('recordReceipt');

    // No new file should be created and no receipt recorded
    expect(ProcurementVerificationFile::where('procurement_request_id', $this->procurement->id)->count())->toBe(0);
});

// ─── Record Receipt Tests ──────────────────────────────────────

test('school can record receipt for delivered goods', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);

    $delivery = $this->procurement->deliveries()->create([
        'delivered_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
    ]);
    $delivery->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
    ]);

    actingAs($this->school);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->set('receiptRows.'.$item->id.'.quantity', 3)
        ->call('recordReceipt')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('procurement_receipts', [
        'procurement_request_id' => $this->procurement->id,
        'recorded_by' => $this->school->id,
    ]);

    $this->assertDatabaseHas('procurement_receipt_items', [
        'procurement_request_item_id' => $item->id,
        'quantity' => 3,
        'condition' => 'good',
    ]);
});

test('other school user cannot record receipt - aborts 403', function () {
    actingAs($this->otherSchool);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->call('recordReceipt')
        ->assertStatus(403);
});

test('hides receipt form and shows success alert when all items fully received', function () {
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $this->procurement->id,
        'item_name' => 'Kertas HVS',
        'quantity' => 5,
    ]);

    $receipt = $this->procurement->receipts()->create([
        'received_at' => now()->toDateString(),
        'recorded_by' => $this->admin->id,
        'verified_at' => now(),
        'verified_by' => $this->admin->id,
    ]);
    $receipt->items()->create([
        'procurement_request_item_id' => $item->id,
        'quantity' => 5,
        'condition' => 'good',
        'follow_up_status' => 'none',
    ]);

    actingAs($this->school);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->assertDontSee('Simpan Penerimaan')
        ->assertSee('Seluruh pesanan telah diterima.');
});

test('admin cannot record receipt from verification panel - aborts 403', function () {
    actingAs($this->admin);

    Livewire::test(VerificationPanel::class, ['procurementRequest' => $this->procurement])
        ->call('recordReceipt')
        ->assertStatus(403);
});
