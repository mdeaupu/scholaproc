<?php

use App\Models\ProcurementDocument;
use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('purchase order download uses a stable English filename', function () {
    Storage::fake('public');
    $letterheadPath = UploadedFile::fake()->image('kop.png')->store('subsidiary-letterheads', 'public');
    $letterheadBase64 = base64_encode(Storage::disk('public')->get($letterheadPath));
    $identity = [
        'name' => 'PT Contoh',
        'npwp' => '123456789012345',
        'director_name' => 'Direktur Contoh',
        'letterhead_path' => $letterheadPath,
        'letterhead_url' => Storage::disk('public')->url($letterheadPath),
        'letterhead_base64' => $letterheadBase64,
        'letterhead_mime_type' => 'image/png',
    ];
    $admin = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create();
    $document = ProcurementDocument::factory()->create([
        'procurement_request_id' => $request->id,
        'document_type' => 'purchase_order',
        'document_number' => 'SP/123/2026',
        'document_snapshot' => [
            'subsidiary' => $identity,
            'school' => [],
            'transaction' => [],
        ],
        'subsidiary_snapshot' => $identity,
    ]);
    DB::table('procurement_documents')
        ->where('id', $document->id)
        ->update(['issued_at' => now()]);

    $this->actingAs($admin)
        ->get(route('procurement.documents.download', [$request, $document]))
        ->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename=purchase_order_'.$document->id.'.pdf');
});

test('preview returns inline PDF for authorized roles', function () {
    Storage::fake('public');
    $letterheadPath = UploadedFile::fake()->image('kop.png')->store('subsidiary-letterheads', 'public');
    $letterheadBase64 = base64_encode(Storage::disk('public')->get($letterheadPath));
    $identity = [
        'name' => 'PT Contoh',
        'npwp' => '123456789012345',
        'director_name' => 'Direktur Contoh',
        'letterhead_path' => $letterheadPath,
        'letterhead_url' => Storage::disk('public')->url($letterheadPath),
        'letterhead_base64' => $letterheadBase64,
        'letterhead_mime_type' => 'image/png',
    ];

    foreach (['superadmin', 'admin'] as $role) {
        Role::firstOrCreate(['name' => $role]);
        $user = User::factory()->create(['role' => $role])->assignRole($role);
        $request = ProcurementRequest::factory()->create();
        $document = ProcurementDocument::factory()->create([
            'procurement_request_id' => $request->id,
            'document_type' => 'purchase_order',
            'document_number' => 'SP/123/2026-'.$role,
            'document_snapshot' => [
                'subsidiary' => $identity,
                'school' => [],
                'transaction' => [],
            ],
            'subsidiary_snapshot' => $identity,
        ]);
        DB::table('procurement_documents')
            ->where('id', $document->id)
            ->update(['issued_at' => now()]);

        $response = $this->actingAs($user)
            ->get(route('procurement.documents.preview', [$request, $document]));
        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=purchase_order_'.$document->id.'.pdf')
            ->assertHeader('x-frame-options', 'SAMEORIGIN')
            ->assertHeader('content-security-policy', "frame-ancestors 'self'")
            ->assertHeader('x-content-type-options', 'nosniff');
        expect($response->getContent())->toStartWith('%PDF-');
    }

    $school = \App\Models\School::factory()->create();
    Role::firstOrCreate(['name' => 'school']);
    $user = User::factory()->school()->create(['school_id' => $school->id, 'role' => 'school'])->assignRole('school');
    $request = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $document = ProcurementDocument::factory()->create([
        'procurement_request_id' => $request->id,
        'document_type' => 'purchase_order',
        'document_number' => 'SP/123/2026',
        'document_snapshot' => [
            'subsidiary' => $identity,
            'school' => [],
            'transaction' => [],
        ],
        'subsidiary_snapshot' => $identity,
    ]);
    DB::table('procurement_documents')
        ->where('id', $document->id)
        ->update(['issued_at' => now()]);

    $response = $this->actingAs($user)
        ->get(route('procurement.documents.preview', [$request, $document]));
    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertHeader('content-disposition', 'inline; filename=purchase_order_'.$document->id.'.pdf');
    expect($response->getContent())->toStartWith('%PDF-');
});

test('preview rejects unpublished document', function () {
    $user = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create();
    $document = ProcurementDocument::factory()->create([
        'procurement_request_id' => $request->id,
        'document_type' => 'purchase_order',
        'document_number' => 'SP/123/2026',
    ]);

    $this->actingAs($user)
        ->get(route('procurement.documents.preview', [$request, $document]))
        ->assertNotFound();
});

test('preview rejects voided document', function () {
    Storage::fake('public');
    $letterheadPath = UploadedFile::fake()->image('kop.png')->store('subsidiary-letterheads', 'public');
    $letterheadBase64 = base64_encode(Storage::disk('public')->get($letterheadPath));
    $identity = [
        'name' => 'PT Contoh',
        'npwp' => '123456789012345',
        'director_name' => 'Direktur Contoh',
        'letterhead_path' => $letterheadPath,
        'letterhead_url' => Storage::disk('public')->url($letterheadPath),
        'letterhead_base64' => $letterheadBase64,
        'letterhead_mime_type' => 'image/png',
    ];
    $user = User::factory()->admin()->create();
    $request = ProcurementRequest::factory()->create();
    $document = ProcurementDocument::factory()->create([
        'procurement_request_id' => $request->id,
        'document_type' => 'purchase_order',
        'document_number' => 'SP/123/2026',
        'document_snapshot' => [
            'subsidiary' => $identity,
            'school' => [],
            'transaction' => [],
        ],
        'subsidiary_snapshot' => $identity,
    ]);
    DB::table('procurement_documents')
        ->where('id', $document->id)
        ->update(['issued_at' => now(), 'voided_at' => now()]);

    $this->actingAs($user)
        ->get(route('procurement.documents.preview', [$request, $document]))
        ->assertNotFound();
});

test('preview rejects document belonging to another request', function () {
    Storage::fake('public');
    $letterheadPath = UploadedFile::fake()->image('kop.png')->store('subsidiary-letterheads', 'public');
    $letterheadBase64 = base64_encode(Storage::disk('public')->get($letterheadPath));
    $identity = [
        'name' => 'PT Contoh',
        'npwp' => '123456789012345',
        'director_name' => 'Direktur Contoh',
        'letterhead_path' => $letterheadPath,
        'letterhead_url' => Storage::disk('public')->url($letterheadPath),
        'letterhead_base64' => $letterheadBase64,
        'letterhead_mime_type' => 'image/png',
    ];
    $user = User::factory()->admin()->create();
    $requestA = ProcurementRequest::factory()->create();
    $requestB = ProcurementRequest::factory()->create();
    $document = ProcurementDocument::factory()->create([
        'procurement_request_id' => $requestB->id,
        'document_type' => 'purchase_order',
        'document_number' => 'SP/123/2026',
        'document_snapshot' => [
            'subsidiary' => $identity,
            'school' => [],
            'transaction' => [],
        ],
        'subsidiary_snapshot' => $identity,
    ]);
    DB::table('procurement_documents')
        ->where('id', $document->id)
        ->update(['issued_at' => now()]);

    $this->actingAs($user)
        ->get(route('procurement.documents.preview', [$requestA, $document]))
        ->assertNotFound();
});
