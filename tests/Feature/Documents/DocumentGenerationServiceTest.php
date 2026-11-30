<?php

use App\Models\GeneratedDocument;
use App\Models\ProcurementDocument;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\Subsidiary;
use App\Models\User;
use App\Services\DocumentGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake();
    Storage::fake('local');
    Storage::fake('public');
});

test('downloadUrl returns the stored local file path', function () {
    Storage::fake('local');
    $procurement = ProcurementRequest::factory()->create();

    Storage::disk('local')->put('temp/cover-'.$procurement->uuid.'.pdf', '%PDF-fake');

    $document = GeneratedDocument::create([
        'procurement_request_id' => $procurement->id,
        'document_type' => 'cover',
        'file_path' => 'temp/cover-'.$procurement->uuid.'.pdf',
        'download_token' => Str::random(64),
    ]);

    expect(file_exists($document->downloadUrl()))->toBeTrue();
});

test('document is voided and re-issued with new version after subsidiary correction', function () {
    Storage::fake('public');
    $pathA = UploadedFile::fake()->image('kop-a.png')->store('subsidiary-letterheads', 'public');
    $pathB = UploadedFile::fake()->image('kop-b.png')->store('subsidiary-letterheads', 'public');

    $subsidiaryA = Subsidiary::factory()->create(['letterhead_path' => $pathA]);
    $subsidiaryB = Subsidiary::factory()->create(['letterhead_path' => $pathB]);

    $actor = User::factory()->admin()->create();

    $request = ProcurementRequest::factory()->create([
        'status' => ProcurementRequest::STATUS_VERIFIED,
    ]);
    $request->assignSubsidiary($subsidiaryA, $actor);

    ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $request->id,
        'quantity' => 1,
        'official_price' => 1000,
    ]);
    $request->lockTotals();
    $request->update(['status' => ProcurementRequest::STATUS_PRICE_AGREED]);

    $oldDocument = app(DocumentGenerationService::class)->issue($request, 'purchase_order', $actor);
    $oldDocumentNumber = $oldDocument->document_number;

    expect($oldDocument->issued_at)->not->toBeNull()
        ->and(data_get($oldDocument->subsidiary_snapshot, 'name'))->toBe($subsidiaryA->name);

    $request->correctSubsidiary($subsidiaryB, $actor, 'Alasan koreksi Anak Perusahaan yang valid.');

    $oldDocument->refresh();

    expect($oldDocument->isVoided())->toBeTrue()
        ->and(ProcurementDocument::active()->where('id', $oldDocument->id)->exists())->toBeFalse()
        ->and(data_get($oldDocument->subsidiary_snapshot, 'name'))->toBe($subsidiaryA->name);

    $newDocument = app(DocumentGenerationService::class)->issue($request, 'purchase_order', $actor);

    expect($newDocument->document_number)->not->toBe($oldDocumentNumber)
        ->and($newDocument->version)->toBe(2)
        ->and($newDocument->issued_at)->not->toBeNull()
        ->and(data_get($newDocument->subsidiary_snapshot, 'name'))->toBe($subsidiaryB->name);
});
