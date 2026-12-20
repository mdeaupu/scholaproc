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
