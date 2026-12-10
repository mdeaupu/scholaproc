<?php

use App\Livewire\School\SchoolForm;
use App\Models\FundingSource;
use App\Models\GeneratedDocument;
use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'school', 'guard_name' => 'web']);
});

test('superadmin dapat mendaftarkan sekolah baru sekaligus data kop surat dan admin otomatis', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class)
        ->set('npsn', '12345678')
        ->set('name', 'SMA Bina Bangsa')
        ->set('account_name', 'Admin SMA Bina Bangsa')
        ->set('address', 'Jl. Merdeka No. 45')
        ->set('postal_code', '43251')
        ->set('phone_number', '0263998877')
        ->set('email', 'kontak@binabangsa.sch.id')
        ->set('status', 'active')
        ->set('kop_pusat', 'Yayasan Bina Bangsa Pusat')
        ->set('kop_provinsi', 'Regional Jawa Barat')
        ->set('kop_sub_wilayah', 'Cabang Cianjur')
        ->set('password', 'secret123')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    $this->assertDatabaseHas('schools', [
        'npsn' => '12345678',
        'name' => 'SMA Bina Bangsa',
    ]);

    $school = School::where('npsn', '12345678')->first();

    $this->assertDatabaseHas('school_settings', [
        'school_id' => $school->id,
        'kop_pusat' => 'Yayasan Bina Bangsa Pusat',
    ]);

    $this->assertDatabaseHas('users', [
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '12345678',
        'name' => 'Admin SMA Bina Bangsa',
    ]);

    $admin = User::where('school_id', $school->id)->where('role', 'school')->first();
    expect(Hash::check('secret123', $admin->password))->toBeTrue();
});

test('aturan validasi form diterapkan dengan benar saat pendaftaran', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class)
        ->set('npsn', 'tulisan-bukan-angka')
        ->set('name', '')
        ->set('account_name', '')
        ->set('password', 'short')
        ->call('save')
        ->assertHasErrors([
            'npsn' => 'numeric',
            'name' => 'required',
            'account_name' => 'required',
            'password' => 'min',
        ]);
});

test('password wajib diisi saat create', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class)
        ->set('npsn', '12345678')
        ->set('name', 'SMA Test')
        ->set('account_name', 'Admin SMA Test')
        ->set('address', 'Jl. Test')
        ->set('phone_number', '123')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', '')
        ->call('save')
        ->assertHasErrors(['password' => 'required']);
});

test('validasi gagal menampilkan toast error agar pengguna tahu form belum lengkap', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class)
        ->set('npsn', '12345678')
        ->set('name', 'SMA Test')
        ->set('account_name', 'Admin SMA Test')
        ->set('address', 'Jl. Test')
        ->set('phone_number', '0263123456')
        ->set('status', 'active')
        ->set('password', '')
        ->set('kop_pusat', '')
        ->set('kop_provinsi', '')
        ->call('save')
        ->assertHasErrors([
            'password' => 'required',
            'kop_pusat' => 'required',
            'kop_provinsi' => 'required',
        ]);
});

test('superadmin dapat mengubah informasi sekolah dan kop surat yang sudah ada', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '87654321',
        'name' => 'Nama Sekolah Lama',
    ]);

    $setting = SchoolSetting::factory()->create([
        'school_id' => $school->id,
        'kop_pusat' => 'Kop Pusat Lama',
    ]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '87654321',
        'password' => Hash::make('oldpassword'),
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->assertSet('name', 'Nama Sekolah Lama')
        ->assertSet('isEdit', true)
        ->set('name', 'Nama Sekolah Hasil Update')
        ->set('kop_pusat', 'Kop Pusat Hasil Update')
        ->set('password', '')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    expect($school->fresh()->name)->toBe('Nama Sekolah Hasil Update')
        ->and($school->setting->fresh()->kop_pusat)->toBe('Kop Pusat Hasil Update')
        ->and(Hash::check('oldpassword', $admin->fresh()->password))->toBeTrue();
});

test('update password mengubah password admin', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '22222222',
        'name' => 'Sekolah B',
    ]);

    SchoolSetting::factory()->create(['school_id' => $school->id]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '22222222',
        'password' => Hash::make('oldpass'),
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->set('npsn', '22222222')
        ->set('name', 'Sekolah B')
        ->set('address', 'Jl. Baru')
        ->set('phone_number', '123')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', 'newsecret123')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    expect(Hash::check('newsecret123', $admin->fresh()->password))->toBeTrue();
});

test('update tanpa password mempertahankan password lama', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '33333333',
        'name' => 'Sekolah C',
    ]);

    SchoolSetting::factory()->create(['school_id' => $school->id]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '33333333',
        'password' => Hash::make('oldpass'),
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->set('npsn', '33333333')
        ->set('name', 'Nama Baru')
        ->set('address', 'Jl. Baru')
        ->set('phone_number', '123')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', '')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    expect(Hash::check('oldpass', $admin->fresh()->password))->toBeTrue();
});

test('update sekolah yang tidak memiliki admin akan membuat admin jika password diisi', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '44444444',
        'name' => 'Sekolah Tanpa Admin',
    ]);

    SchoolSetting::factory()->create(['school_id' => $school->id]);

    expect($school->account)->toBeNull();

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->set('npsn', '44444444')
        ->set('name', 'Sekolah Tanpa Admin')
        ->set('account_name', 'Admin Sekolah Tanpa Admin')
        ->set('address', 'Jl. Baru')
        ->set('phone_number', '123')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', 'newadmin123')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    $admin = $school->fresh()->account;
    expect($admin)->not->toBeNull()
        ->and($admin->username)->toBe('44444444')
        ->and(Hash::check('newadmin123', $admin->password))->toBeTrue();
});

test('update sekolah tanpa admin dan password kosong tidak membuat admin', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '55555555',
        'name' => 'Sekolah Tanpa Admin 2',
    ]);

    SchoolSetting::factory()->create(['school_id' => $school->id]);

    expect($school->account)->toBeNull();

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->set('npsn', '55555555')
        ->set('name', 'Sekolah Tanpa Admin 2')
        ->set('account_name', 'Admin Sekolah Tanpa Admin 2')
        ->set('address', 'Jl. Baru')
        ->set('phone_number', '123')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', '')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    expect($school->fresh()->account)->toBeNull();
});

test('setiap sekolah hanya memiliki satu admin', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create(['npsn' => '66666666']);
    SchoolSetting::factory()->create(['school_id' => $school->id]);

    User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '66666666',
    ]);

    $adminCount = User::where('school_id', $school->id)->where('role', 'school')->count();
    expect($adminCount)->toBe(1);

    actingAs($superadmin);
    Livewire::test(SchoolForm::class, ['school' => $school])
        ->set('npsn', '66666666')
        ->set('name', 'Sekolah 6')
        ->set('address', 'Jl. 6')
        ->set('phone_number', '123')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', '')
        ->call('save');

    $adminCountAfter = User::where('school_id', $school->id)->where('role', 'school')->count();
    expect($adminCountAfter)->toBe(1);
});
test('pengguna bukan superadmin tidak dapat membuka form sekolah', function () {
    $nonSuperadmin = User::factory()->create(['role' => 'admin']);

    actingAs($nonSuperadmin)
        ->get(route('schools.create'))
        ->assertStatus(403);
});

test('komponen form menolak non-superadmin meski dipanggil langsung', function () {
    $nonSuperadmin = User::factory()->create(['role' => 'admin']);

    Livewire::actingAs($nonSuperadmin)
        ->test(SchoolForm::class)
        ->assertStatus(403);
});

test('superadmin dapat menyimpan kepala sekolah beserta pembatasan sumber dana', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $bos = FundingSource::factory()->create(['name' => 'BOS Reguler']);
    $bop = FundingSource::factory()->create(['name' => 'BOP Khusus']);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class)
        ->set('npsn', '99998888')
        ->set('name', 'SMA Kepala Terang')
        ->set('account_name', 'Admin SMA Kepala Terang')
        ->set('address', 'Jl. Kenanga No. 9')
        ->set('phone_number', '0263111222')
        ->set('principal_name', 'Dra. Siti Aminah, M.Pd.')
        ->set('principal_nip', '197001011994031005')
        ->set('funding_source_ids', [$bos->id, $bop->id])
        ->set('status', 'active')
        ->set('kop_pusat', 'Kop Pusat')
        ->set('kop_provinsi', 'Kop Provinsi')
        ->set('password', 'rahasia123')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    $school = School::where('npsn', '99998888')->first();

    expect($school->principal_name)->toBe('Dra. Siti Aminah, M.Pd.')
        ->and($school->principal_nip)->toBe('197001011994031005')
        ->and($school->fundingSources()->pluck('funding_sources.id')->sort()->values()->all())
        ->toBe(collect([$bos->id, $bop->id])->sort()->values()->all());
});

test('update sekolah menyinkronkan sumber dana lama dan dapat dikosongkan', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $school = School::factory()->create(['npsn' => '77777777']);
    SchoolSetting::factory()->create(['school_id' => $school->id]);
    $fsA = FundingSource::factory()->create();
    $fsB = FundingSource::factory()->create();
    $school->fundingSources()->attach([$fsA->id, $fsB->id]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->assertSet('funding_source_ids', [$fsA->id, $fsB->id])
        ->set('npsn', '77777777')
        ->set('name', 'SMA Sinkron')
        ->set('account_name', 'Admin SMA Sinkron')
        ->set('address', 'Jl. Sinkron')
        ->set('phone_number', '123')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('funding_source_ids', [])
        ->set('password', '')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    expect($school->fundingSources()->count())->toBe(0);
});

test('sumber dana tidak valid memicu error validasi', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    FundingSource::factory()->create();

    actingAs($superadmin);

    Livewire::test(SchoolForm::class)
        ->set('npsn', '12121212')
        ->set('name', 'SMA Validasi')
        ->set('account_name', 'Admin SMA Validasi')
        ->set('address', 'Jl. Validasi')
        ->set('phone_number', '123')
        ->set('funding_source_ids', [999999])
        ->set('status', 'active')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', 'rahasia123')
        ->call('save')
        ->assertHasErrors(['funding_source_ids.0' => 'exists']);
});

test('sumber dana nonaktif ditolak saat menyimpan sekolah', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $inactiveFundingSource = FundingSource::factory()->create(['is_active' => false]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class)
        ->set('npsn', '12121212')
        ->set('name', 'SMA Validasi')
        ->set('account_name', 'Admin SMA Validasi')
        ->set('address', 'Jl. Validasi')
        ->set('phone_number', '123')
        ->set('funding_source_ids', [$inactiveFundingSource->id])
        ->set('status', 'active')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', 'rahasia123')
        ->call('save')
        ->assertHasErrors(['funding_source_ids.0' => 'exists']);
});

test('mengedit sekolah tidak mengubah dokumen final yang sudah digenerate', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $school = School::factory()->create(['npsn' => '88881111', 'name' => 'SMA Dokumen Tetap']);
    SchoolSetting::factory()->create(['school_id' => $school->id]);
    $request = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $document = GeneratedDocument::create([
        'procurement_request_id' => $request->id,
        'document_type' => 'purchase_order',
        'file_path' => 'documents/po-88881111.pdf',
        'download_token' => 'token-abc-123',
        'generated_at' => now(),
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->set('npsn', '88881111')
        ->set('name', 'SMA Nama Baru Setelah PO Terbit')
        ->set('account_name', 'Admin SMA Dokumen Tetap')
        ->set('address', 'Jl. Diubah No. 1')
        ->set('phone_number', '0263999999')
        ->set('kop_pusat', 'Kop Baru Setelah PO')
        ->set('kop_provinsi', 'Prov Baru')
        ->set('password', '')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    $document->refresh();

    expect($document->file_path)->toBe('documents/po-88881111.pdf')
        ->and($document->download_token)->toBe('token-abc-123');
});

test('menonaktifkan sekolah lewat tombol meminta konfirmasi lalu menyinkronkan status akun', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '11223344',
        'name' => 'SMAN 1 Konfirmasi Nonaktif',
        'status' => 'active',
    ]);

    SchoolSetting::factory()->create(['school_id' => $school->id]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '11223344',
        'status' => 'active',
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->call('confirmSuspend')
        ->assertSet('confirmingStatusSuspend', true)
        ->assertNoRedirect();

    expect($school->fresh()->status)->toBe('active')
        ->and($admin->fresh()->status)->toBe('active');

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->call('suspend')
        ->assertSet('confirmingStatusSuspend', false)
        ->assertSet('status', 'suspended')
        ->assertNoRedirect();

    expect($school->fresh()->status)->toBe('suspended')
        ->and($admin->fresh()->status)->toBe('suspended');
});

test('membatalkan konfirmasi nonaktif tidak mengubah status sekolah maupun akun', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '55667788',
        'name' => 'SMAN 1 Batal Nonaktif',
        'status' => 'active',
    ]);

    SchoolSetting::factory()->create(['school_id' => $school->id]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '55667788',
        'status' => 'active',
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->call('confirmSuspend')
        ->assertSet('confirmingStatusSuspend', true)
        ->set('confirmingStatusSuspend', false)
        ->assertSet('confirmingStatusSuspend', false)
        ->assertSet('status', 'active');

    expect($school->fresh()->status)->toBe('active')
        ->and($admin->fresh()->status)->toBe('active');
});

test('mengaktifkan kembali sekolah nonaktif langsung menyinkronkan status akun tanpa konfirmasi', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '99887766',
        'name' => 'SMAN 1 Aktif Kembali',
        'status' => 'suspended',
    ]);

    SchoolSetting::factory()->create(['school_id' => $school->id]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '99887766',
        'status' => 'suspended',
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->call('activate')
        ->assertSet('confirmingStatusSuspend', false)
        ->assertSet('status', 'active')
        ->assertNoRedirect();

    expect($school->fresh()->status)->toBe('active')
        ->and($admin->fresh()->status)->toBe('active');
});

test('mengupdate sekolah tidak menimpa email akun operator yang sudah diisi', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '11112222',
        'name' => 'SMA Asli',
        'email' => 'sekolah@example.com',
    ]);

    SchoolSetting::factory()->create(['school_id' => $school->id]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '11112222',
        'email' => 'pic@example.com',
        'email_verified_at' => now(),
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->set('name', 'SMA Diubah')
        ->set('email', 'sekolah-baru@example.com')
        ->set('address', 'Jl. Baru')
        ->set('phone_number', '123')
        ->set('status', 'active')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', '')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    $this->assertDatabaseHas('schools', [
        'id' => $school->id,
        'email' => 'sekolah-baru@example.com',
    ]);
    $this->assertSame('pic@example.com', $admin->fresh()->email);
    $this->assertNotNull($admin->fresh()->email_verified_at);
});

test('mengupdate sekolah mengisi email akun operator bila belum ada dan email_verified_at tetap null', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '33334444',
        'name' => 'SMA Tanpa PIC',
        'email' => 'sekolah@example.com',
    ]);

    SchoolSetting::factory()->create(['school_id' => $school->id]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '33334444',
        'email' => null,
        'email_verified_at' => null,
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->set('name', 'SMA Diubah')
        ->set('email', 'sekolah-baru@example.com')
        ->set('address', 'Jl. Baru')
        ->set('phone_number', '123')
        ->set('status', 'active')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', '')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    $this->assertSame('sekolah-baru@example.com', $admin->fresh()->email);
    $this->assertNull($admin->fresh()->email_verified_at);
});

test('mengubah nama sekolah tanpa mengubah nama pengguna tidak menimpa users.name', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '77770001',
        'name' => 'Nama Sekolah Lama',
    ]);
    SchoolSetting::factory()->create(['school_id' => $school->id]);
    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '77770001',
        'name' => 'Budi Santoso',
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->set('npsn', '77770001')
        ->set('name', 'Nama Sekolah Baru')
        ->set('account_name', 'Budi Santoso')
        ->set('address', 'Jl. Baru')
        ->set('phone_number', '123')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', '')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    expect($school->fresh()->name)->toBe('Nama Sekolah Baru')
        ->and($admin->fresh()->name)->toBe('Budi Santoso');
});

test('mengubah nama sekolah dan nama pengguna secara terpisah menyimpan masing-masing kolom', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '77770002',
        'name' => 'Sekolah A',
    ]);
    SchoolSetting::factory()->create(['school_id' => $school->id]);
    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '77770002',
        'name' => 'Operator Lama',
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->set('npsn', '77770002')
        ->set('name', 'Sekolah B')
        ->set('account_name', 'Operator Baru')
        ->set('address', 'Jl. Baru')
        ->set('phone_number', '123')
        ->set('kop_pusat', 'Kop')
        ->set('kop_provinsi', 'Prov')
        ->set('password', '')
        ->call('save')
        ->assertRedirect(route('schools.index'));

    expect($school->fresh()->name)->toBe('Sekolah B')
        ->and($admin->fresh()->name)->toBe('Operator Baru');
});

test('superadmin dapat mereset email akun operator melalui form sekolah', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $school = School::factory()->create([
        'npsn' => '88880001',
        'name' => 'SMA Test Reset',
        'email' => 'sekolah@example.com',
    ]);
    SchoolSetting::factory()->create(['school_id' => $school->id]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '88880001',
        'name' => 'Operator Test',
        'email' => 'operator@example.com',
        'email_verified_at' => now(),
        'pending_email' => 'baru-operator@example.com',
    ]);

    DB::table('password_reset_tokens')->insert([
        'email' => 'operator@example.com',
        'token' => 'token-lama',
        'created_at' => now(),
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->call('confirmResetAccountEmail')
        ->assertSet('confirmingResetAccountEmail', true)
        ->call('resetAccountEmail')
        ->assertSet('confirmingResetAccountEmail', false)
        ->assertHasNoErrors();

    $admin->refresh();
    $school->refresh();

    expect($admin->email)->toBeNull()
        ->and($admin->email_verified_at)->toBeNull()
        ->and($admin->pending_email)->toBeNull();
    expect($school->email)->toBe('sekolah@example.com');

    $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'operator@example.com']);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'baru-operator@example.com']);
});

test('non-superadmin tidak dapat mereset email akun operator melalui form sekolah', function () {
    $nonSuperadmin = User::factory()->create(['role' => 'admin']);

    $school = School::factory()->create([
        'npsn' => '88880002',
        'name' => 'SMA Test Reset 2',
    ]);
    SchoolSetting::factory()->create(['school_id' => $school->id]);

    actingAs($nonSuperadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->assertStatus(403);
});

test('tombol Reset Email terlihat pada halaman edit sekolah ketika operator memiliki email', function () {
    $superadmin = User::factory()->superAdmin()->create();

    $school = School::factory()->create([
        'npsn' => '99880001',
        'name' => 'SMA Test Button',
        'email' => 'sekolah@example.com',
    ]);
    SchoolSetting::factory()->create(['school_id' => $school->id]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '99880001',
        'name' => 'Operator Button',
        'email' => 'operator@example.com',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($superadmin)->get(route('schools.edit', $school))
        ->assertOk()
        ->assertSee('Reset Email');
});

test('tombol Reset Email berhasil mengosongkan users.email pada halaman edit sekolah', function () {
    $superadmin = User::factory()->superAdmin()->create();

    $school = School::factory()->create([
        'npsn' => '99880002',
        'name' => 'SMA Test Reset Button',
        'email' => 'sekolah@example.com',
    ]);
    SchoolSetting::factory()->create(['school_id' => $school->id]);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school',
        'username' => '99880002',
        'name' => 'Operator Reset Button',
        'email' => 'operator@example.com',
        'email_verified_at' => now(),
        'pending_email' => 'baru-operator@example.com',
    ]);

    DB::table('password_reset_tokens')->insert([
        'email' => 'operator@example.com',
        'token' => 'token-lama',
        'created_at' => now(),
    ]);

    actingAs($superadmin);

    Livewire::test(SchoolForm::class, ['school' => $school])
        ->call('confirmResetAccountEmail')
        ->assertSet('confirmingResetAccountEmail', true)
        ->call('resetAccountEmail')
        ->assertSet('confirmingResetAccountEmail', false)
        ->assertHasNoErrors();

    $admin->refresh();
    $school->refresh();

    expect($admin->email)->toBeNull()
        ->and($admin->email_verified_at)->toBeNull()
        ->and($admin->pending_email)->toBeNull();
    expect($school->email)->toBe('sekolah@example.com');

    $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'operator@example.com']);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'baru-operator@example.com']);
});
