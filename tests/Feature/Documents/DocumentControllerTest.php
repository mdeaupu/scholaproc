<?php

use App\Models\GeneratedDocument;
use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

require_once __DIR__.'/ProcurementTestHelpers.php';

beforeEach(function () {
    Storage::fake();
    Storage::fake('local');
    Storage::fake('public');
});

describe('DocumentController - download()', function () {

    it('bisa download PDF lewat download_token', function () {
        $user = User::factory()->admin()->create();
        $procurement = ProcurementRequest::factory()->create();
        Storage::disk('local')->put('temp/cover-'.$procurement->uuid.'.pdf', '%PDF-fake');

        $document = GeneratedDocument::create([
            'procurement_request_id' => $procurement->id,
            'document_type' => 'cover',
            'file_path' => 'temp/cover-'.$procurement->uuid.'.pdf',
            'download_token' => Str::random(64),
        ]);

        $response = $this->actingAs($user)->get(route('documents.download', $document->download_token));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    });

    it('download_token yang tidak ada mengembalikan 404', function () {
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->get(route('documents.download', 'token-tidak-ada'));

        $response->assertNotFound();
    });

    describe('otorisasi lintas sekolah (IDOR)', function () {

        it('sekolah A ditolak 403 saat mengunduh dokumen milik sekolah B', function () {
            $sekolahA = School::factory()->create();
            $sekolahB = School::factory()->create();

            $userA = User::factory()->school()->create(['school_id' => $sekolahA->id]);
            $userB = User::factory()->school()->create(['school_id' => $sekolahB->id]);

            $procurementB = ProcurementRequest::factory()->create(['school_id' => $sekolahB->id]);
            Storage::disk('local')->put('temp/cover-'.$procurementB->uuid.'.pdf', '%PDF-fake');

            $documentB = GeneratedDocument::create([
                'procurement_request_id' => $procurementB->id,
                'document_type' => 'cover',
                'file_path' => 'temp/cover-'.$procurementB->uuid.'.pdf',
                'download_token' => Str::random(64),
            ]);

            $this->actingAs($userA)
                ->get(route('documents.download', $documentB->download_token))
                ->assertForbidden();
        });

        it('sekolah B bisa mengunduh dokumen milik sendiri', function () {
            $sekolahB = School::factory()->create();
            $userB = User::factory()->school()->create(['school_id' => $sekolahB->id]);

            $procurementB = ProcurementRequest::factory()->create(['school_id' => $sekolahB->id]);
            Storage::disk('local')->put('temp/cover-'.$procurementB->uuid.'.pdf', '%PDF-fake');

            $documentB = GeneratedDocument::create([
                'procurement_request_id' => $procurementB->id,
                'document_type' => 'cover',
                'file_path' => 'temp/cover-'.$procurementB->uuid.'.pdf',
                'download_token' => Str::random(64),
            ]);

            $this->actingAs($userB)
                ->get(route('documents.download', $documentB->download_token))
                ->assertOk();
        });

        it('admin bisa mengunduh dokumen sekolah mana pun', function () {
            $sekolahB = School::factory()->create();
            $admin = User::factory()->admin()->create();

            $procurementB = ProcurementRequest::factory()->create(['school_id' => $sekolahB->id]);
            Storage::disk('local')->put('temp/cover-'.$procurementB->uuid.'.pdf', '%PDF-fake');

            $documentB = GeneratedDocument::create([
                'procurement_request_id' => $procurementB->id,
                'document_type' => 'cover',
                'file_path' => 'temp/cover-'.$procurementB->uuid.'.pdf',
                'download_token' => Str::random(64),
            ]);

            $this->actingAs($admin)
                ->get(route('documents.download', $documentB->download_token))
                ->assertOk();
        });

        it('superadmin bisa mengunduh dokumen sekolah mana pun', function () {
            $sekolahB = School::factory()->create();
            $superadmin = User::factory()->superAdmin()->create();

            $procurementB = ProcurementRequest::factory()->create(['school_id' => $sekolahB->id]);
            Storage::disk('local')->put('temp/cover-'.$procurementB->uuid.'.pdf', '%PDF-fake');

            $documentB = GeneratedDocument::create([
                'procurement_request_id' => $procurementB->id,
                'document_type' => 'cover',
                'file_path' => 'temp/cover-'.$procurementB->uuid.'.pdf',
                'download_token' => Str::random(64),
            ]);

            $this->actingAs($superadmin)
                ->get(route('documents.download', $documentB->download_token))
                ->assertOk();
        });

    });

});
