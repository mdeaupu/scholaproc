<?php

use App\Models\ProcurementDocument;
use App\Models\ProcurementRequest;
use App\Models\ProcurementVerificationFile;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function securityUser(string $role, ?School $school = null): User
{
    Role::firstOrCreate(['name' => $role]);

    $user = User::factory()->create(['role' => $role])->assignRole($role);

    if ($role === 'school') {
        $user->school_id = $school ? $school->id : School::factory()->create()->id;
        $user->save();
    }

    return $user;
}

describe('Cross-role authorization - school', function () {

    it('ditolak mengakses halaman superadmin', function () {
        $user = securityUser('school');

        foreach (['superadmin/dashboard', 'superadmin/schools', 'superadmin/admins', 'superadmin/subsidiaries'] as $uri) {
            $this->actingAs($user)->get($uri)->assertForbidden();
        }
    });

    it('ditolak mengakses dashboard admin', function () {
        $user = securityUser('school');

        $this->actingAs($user)->get('admin/dashboard')->assertForbidden();
    });

    it('ditolak mengakses halaman master data', function () {
        $user = securityUser('school');

        foreach (['master/package-categories', 'master/budget-years', 'master/funding-sources', 'master/item-units', 'master/tax-rules'] as $uri) {
            $this->actingAs($user)->get($uri)->assertForbidden();
        }
    });

    it('ditolak mengakses sesi WhatsApp', function () {
        $user = securityUser('school');

        $this->actingAs($user)->get('whatsapp/session')->assertForbidden();
    });

    it('ditolak mengakses manajemen notifikasi WhatsApp', function () {
        $user = securityUser('school');

        $this->actingAs($user)->get('notifications/whatsapp')->assertForbidden();
    });

    it('ditolak mengakses halaman dan endpoint laporan', function () {
        $user = securityUser('school');

        $this->actingAs($user)->get('reports')->assertForbidden();
        $this->actingAs($user)->get('reports/summary')->assertForbidden();
        $this->actingAs($user)->get('reports/export/excel')->assertForbidden();
        $this->actingAs($user)->get('reports/export/pdf')->assertForbidden();
    });

});

describe('Cross-role authorization - admin', function () {

    it('ditolak mengakses halaman superadmin', function () {
        $user = securityUser('admin');

        foreach (['superadmin/dashboard', 'superadmin/schools', 'superadmin/admins', 'superadmin/subsidiaries'] as $uri) {
            $this->actingAs($user)->get($uri)->assertForbidden();
        }
    });

    it('ditolak mengakses dashboard sekolah', function () {
        $user = securityUser('admin');

        $this->actingAs($user)->get('school/dashboard')->assertForbidden();
    });

    it('ditolak mengakses pembuatan pengajuan (khusus sekolah)', function () {
        $user = securityUser('admin');

        $this->actingAs($user)->get('procurement-requests/create')->assertForbidden();
    });

    it('ditolak mengakses sesi WhatsApp', function () {
        $user = securityUser('admin');

        $this->actingAs($user)->get('whatsapp/session')->assertForbidden();
    });

    it('ditolak mengakses master data yang eksklusif superadmin', function () {
        $user = securityUser('admin');

        foreach (['master/package-categories', 'master/budget-years', 'master/funding-sources', 'master/item-units', 'master/tax-rules'] as $uri) {
            $this->actingAs($user)->get($uri)->assertForbidden();
        }
    });

});

describe('IDOR lintas sekolah - school A vs school B', function () {

    it('sekolah A ditolak mengakses detail pengajuan milik sekolah B', function () {
        $sekolahA = School::factory()->create();
        $sekolahB = School::factory()->create();

        $userA = securityUser('school', $sekolahA);

        $requestB = ProcurementRequest::factory()->create(['school_id' => $sekolahB->id]);

        $this->actingAs($userA)
            ->get('procurement-requests/'.$requestB->id)
            ->assertStatus(404);
    });

    it('sekolah A ditolak mengunduh dokumen milik sekolah B', function () {
        $sekolahA = School::factory()->create();
        $sekolahB = School::factory()->create();

        $userA = securityUser('school', $sekolahA);

        $requestB = ProcurementRequest::factory()->create(['school_id' => $sekolahB->id]);

        Storage::fake('public');
        $letterheadPath = UploadedFile::fake()->image('kop.png')->store('subsidiary-letterheads', 'public');

        $document = ProcurementDocument::factory()->create([
            'procurement_request_id' => $requestB->id,
            'document_type' => 'purchase_order',
            'document_number' => 'SP/123/2026',
            'subsidiary_snapshot' => [
                'name' => 'PT Contoh',
                'npwp' => '123456789012345',
                'director_name' => 'Direktur Contoh',
                'letterhead_path' => $letterheadPath,
            ],
        ]);
        DB::table('procurement_documents')
            ->where('id', $document->id)
            ->update(['issued_at' => now()]);

        $this->actingAs($userA)
            ->get(route('procurement.documents.download', [$requestB, $document]))
            ->assertForbidden();
    });

    it('sekolah A ditolak mengakses pratinjau dokumen milik sekolah B', function () {
        $sekolahA = School::factory()->create();
        $sekolahB = School::factory()->create();

        $userA = securityUser('school', $sekolahA);

        $requestB = ProcurementRequest::factory()->create(['school_id' => $sekolahB->id]);

        Storage::fake('public');
        $letterheadPath = UploadedFile::fake()->image('kop.png')->store('subsidiary-letterheads', 'public');

        $document = ProcurementDocument::factory()->create([
            'procurement_request_id' => $requestB->id,
            'document_type' => 'purchase_order',
            'document_number' => 'SP/123/2026',
            'subsidiary_snapshot' => [
                'name' => 'PT Contoh',
                'npwp' => '123456789012345',
                'director_name' => 'Direktur Contoh',
                'letterhead_path' => $letterheadPath,
            ],
        ]);
        DB::table('procurement_documents')
            ->where('id', $document->id)
            ->update(['issued_at' => now()]);

        $this->actingAs($userA)
            ->get(route('procurement.documents.preview', [$requestB, $document]))
            ->assertForbidden();
    });

});

describe('Verification file authorization - IDOR protection', function () {

    it('school A dapat mengakses bukti miliknya di disk local (200 + nosniff)', function () {
        $sekolahA = School::factory()->create();
        $userA = securityUser('school', $sekolahA);
        $requestA = ProcurementRequest::factory()->create(['school_id' => $sekolahA->id]);

        Storage::fake();
        $file = ProcurementVerificationFile::create([
            'procurement_request_id' => $requestA->id,
            'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
            'file_path' => 'verification_files/'.$requestA->id.'/photo.jpg',
            'uploaded_by' => $userA->id,
            'uploaded_at' => now(),
        ]);
        Storage::disk('local')->put($file->file_path, 'fake image content');

        $this->actingAs($userA)
            ->get(route('procurement.verification-files.show', [$requestA, $file]))
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    });

    it('school A dapat mengakses bukti lama di disk public fallback (200 + nosniff)', function () {
        $sekolahA = School::factory()->create();
        $userA = securityUser('school', $sekolahA);
        $requestA = ProcurementRequest::factory()->create(['school_id' => $sekolahA->id]);

        Storage::fake();
        $file = ProcurementVerificationFile::create([
            'procurement_request_id' => $requestA->id,
            'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
            'file_path' => 'verification_files/'.$requestA->id.'/old_photo.jpg',
            'uploaded_by' => $userA->id,
            'uploaded_at' => now(),
        ]);
        Storage::disk('public')->put($file->file_path, 'fake old image content');

        $this->actingAs($userA)
            ->get(route('procurement.verification-files.show', [$requestA, $file]))
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    });

    it('school B ditolak mengakses bukti milik school A (403)', function () {
        $sekolahA = School::factory()->create();
        $sekolahB = School::factory()->create();
        $userA = securityUser('school', $sekolahA);
        $userB = securityUser('school', $sekolahB);
        $requestA = ProcurementRequest::factory()->create(['school_id' => $sekolahA->id]);

        Storage::fake();
        $file = ProcurementVerificationFile::create([
            'procurement_request_id' => $requestA->id,
            'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
            'file_path' => 'verification_files/'.$requestA->id.'/photo.jpg',
            'uploaded_by' => $userA->id,
            'uploaded_at' => now(),
        ]);
        Storage::disk('local')->put($file->file_path, 'content');

        $this->actingAs($userB)
            ->get(route('procurement.verification-files.show', [$requestA, $file]))
            ->assertStatus(403);
    });

    it('mismatch procurement request vs verification file ditolak (404)', function () {
        $sekolahA = School::factory()->create();
        $userA = securityUser('school', $sekolahA);
        $requestA = ProcurementRequest::factory()->create(['school_id' => $sekolahA->id]);
        $requestB = ProcurementRequest::factory()->create(['school_id' => $sekolahA->id]);

        Storage::fake();
        $file = ProcurementVerificationFile::create([
            'procurement_request_id' => $requestB->id,
            'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
            'file_path' => 'verification_files/'.$requestB->id.'/photo.jpg',
            'uploaded_by' => $userA->id,
            'uploaded_at' => now(),
        ]);
        Storage::disk('local')->put($file->file_path, 'content');

        $this->actingAs($userA)
            ->get(route('procurement.verification-files.show', [$requestA, $file]))
            ->assertStatus(404);
    });

    it('admin dapat mengakses bukti verification file (200)', function () {
        $sekolahA = School::factory()->create();
        $adminUser = securityUser('admin');
        $requestA = ProcurementRequest::factory()->create(['school_id' => $sekolahA->id]);

        Storage::fake();
        $file = ProcurementVerificationFile::create([
            'procurement_request_id' => $requestA->id,
            'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
            'file_path' => 'verification_files/'.$requestA->id.'/photo.jpg',
            'uploaded_by' => User::factory()->create()->id,
            'uploaded_at' => now(),
        ]);
        Storage::disk('local')->put($file->file_path, 'content');

        $this->actingAs($adminUser)
            ->get(route('procurement.verification-files.show', [$requestA, $file]))
            ->assertStatus(200);
    });

    it('superadmin dapat mengakses bukti verification file (200)', function () {
        $sekolahA = School::factory()->create();
        $superAdminUser = securityUser('superadmin');
        $requestA = ProcurementRequest::factory()->create(['school_id' => $sekolahA->id]);

        Storage::fake();
        $file = ProcurementVerificationFile::create([
            'procurement_request_id' => $requestA->id,
            'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
            'file_path' => 'verification_files/'.$requestA->id.'/photo.jpg',
            'uploaded_by' => User::factory()->create()->id,
            'uploaded_at' => now(),
        ]);
        Storage::disk('local')->put($file->file_path, 'content');

        $this->actingAs($superAdminUser)
            ->get(route('procurement.verification-files.show', [$requestA, $file]))
            ->assertStatus(200);
    });

    it('guest belum login dialihkan ke login (302)', function () {
        $sekolahA = School::factory()->create();
        $requestA = ProcurementRequest::factory()->create(['school_id' => $sekolahA->id]);

        Storage::fake();
        $file = ProcurementVerificationFile::create([
            'procurement_request_id' => $requestA->id,
            'file_type' => ProcurementVerificationFile::TYPE_PHOTO,
            'file_path' => 'verification_files/'.$requestA->id.'/photo.jpg',
            'uploaded_by' => User::factory()->create()->id,
            'uploaded_at' => now(),
        ]);
        Storage::disk('local')->put($file->file_path, 'content');

        $this->get(route('procurement.verification-files.show', [$requestA, $file]))
            ->assertRedirect('/login');
    });
});
