<?php

namespace Database\Seeders;

use App\Models\FundingSource;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\TaxRule;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roleSuperAdmin = Role::firstOrCreate(['name' => 'superadmin']);
        $roleAdmin = Role::firstOrCreate(['name' => 'admin']);
        $roleSchool = Role::firstOrCreate(['name' => 'school']);

        $smanPagelaran = School::updateOrCreate(
            ['npsn' => '20203702'],
            [
                'name' => 'SMA NEGERI 1 PAGELARAN',
                'address' => 'Jalan Raya Pagelaran Kp. Cibeureum Desa Sindangkerta Rt. 06/Rw. 07 Pagelaran – Cianjur',
                'postal_code' => '43266',
                'phone_number' => '0263-236150',
                'email' => 'smanpagelaran@gmail.com',
                'principal_name' => 'Fitri Yurnita, S.Pd',
                'principal_nip' => '198008142009032002',
                'status' => 'active',
            ]
        );

        SchoolSetting::updateOrCreate(
            ['school_id' => $smanPagelaran->id],
            [
                'kop_pusat' => 'PEMERINTAH DAERAH PROVINSI JAWA BARAT',
                'kop_provinsi' => 'DINAS PENDIDIKAN',
                'kop_sub_wilayah' => 'CABANG DINAS PENDIDIKAN WILAYAH VI',
            ]
        );

        $activeFundingSources = FundingSource::active()->pluck('id');
        $smanPagelaran->fundingSources()->syncWithoutDetaching($activeFundingSources);

        $smkn1 = School::updateOrCreate(
            ['npsn' => '12345678'],
            [
                'name' => 'SMK Negeri 1 Procurement',
                'address' => 'Jl. Teknik Informatika No. 45, Kota Dev',
                'postal_code' => '40123',
                'phone_number' => '0217654321',
                'email' => 'smkn1@sch.id',
                'principal_name' => null,
                'principal_nip' => null,
                'status' => 'active',
            ]
        );

        SchoolSetting::updateOrCreate(
            ['school_id' => $smkn1->id],
            [
                'kop_pusat' => 'PEMERINTAH DAERAH PROVINSI JAWA BARAT',
                'kop_provinsi' => 'DINAS PENDIDIKAN',
                'kop_sub_wilayah' => null,
            ]
        );

        $smkn1->fundingSources()->syncWithoutDetaching($activeFundingSources);

        $superadmin = User::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'name' => 'Superadmin Scholaproc',
                'email' => 'superadmin@scholaproc.test',
                'password' => Hash::make('password'),
                'status' => 'active',
                'role' => 'superadmin',
                'school_id' => null,
                'email_verified_at' => now(),
            ]
        );
        $superadmin->syncRoles([$roleSuperAdmin->name]);

        $adminCv = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Budi Admin CV',
                'email' => 'admin.cv@scholaproc.test',
                'password' => Hash::make('password'),
                'status' => 'active',
                'role' => 'admin',
                'school_id' => null,
                'email_verified_at' => now(),
            ]
        );
        $adminCv->syncRoles([$roleAdmin->name]);

        $schoolUserPagelaran = User::updateOrCreate(
            ['username' => '20203702'],
            [
                'name' => 'Fitri Yurnita, S.Pd',
                'email' => 'smanpagelaran@gmail.com',
                'password' => Hash::make('password'),
                'status' => 'active',
                'role' => 'school',
                'school_id' => $smanPagelaran->id,
                'email_verified_at' => now(),
            ]
        );
        $schoolUserPagelaran->syncRoles([$roleSchool->name]);

        $schoolUserSmkn1 = User::updateOrCreate(
            ['username' => '12345678'],
            [
                'name' => 'Asep',
                'email' => 'smkn1@sch.id',
                'password' => Hash::make('password'),
                'status' => 'active',
                'role' => 'school',
                'school_id' => $smkn1->id,
                'email_verified_at' => now(),
            ]
        );
        $schoolUserSmkn1->syncRoles([$roleSchool->name]);

        $taxRule = TaxRule::where('tax_type', TaxRule::TAX_PPN)->first();
        if ($taxRule) {
            $taxRule->update([
                'approved_by' => $superadmin->id,
                'approved_at' => now(),
                'verified_by' => $superadmin->id,
                'verified_at' => now(),
            ]);
        }
    }
}
