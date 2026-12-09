<?php

namespace Database\Seeders;

use App\Enums\DocumentType;
use App\Models\Subsidiary;
use App\Models\SubsidiaryLegalDocument;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class SubsidiarySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $afwan = Subsidiary::updateOrCreate(
            ['npwp' => '82.809.471.4-406.000'],
            [
                'name' => 'CV. AFWAN',
                'director_name' => 'Mega Afriyanti, S.Pd',
                'director_nik' => '3203114504870009',
                'director_phone' => '085691768167',
                'director_address' => 'Kp. Cangklek No. 61 RT.004 / RW.001 Sukamanah, Cugenang, Cianjur, Jawa Barat',
                'pic_name' => 'Mega Afriyanti, S.Pd',
                'email' => 'cv.afwan@gmail.com',
                'phone' => '085691768167',
                'address' => 'Kp. Cangklek No. 61 RT.004 / RW.001 Sukamanah, Cugenang, Cianjur, Jawa Barat',
                'commissioner_name' => 'Dedih Jubaedih',
                'commissioner_nik' => '3203111202790004',
                'status' => Subsidiary::STATUS_ACTIVE,
            ]
        );

        $afwan->update(['letterhead_path' => $this->createDemoLetterhead('demo-cv-afwan.png', $afwan)]);

        SubsidiaryLegalDocument::updateOrCreate(
            ['subsidiary_id' => $afwan->id, 'document_type' => DocumentType::BUSINESS_PERMIT->value],
            [
                'document_number' => '503/4547/PK/BJ/DPMPTSP/2017',
                'issuer' => 'Badan Pelayanan Perijinan Terpadu dan Penanaman Modal',
                'valid_until' => null,
            ]
        );

        $alfatih = Subsidiary::updateOrCreate(
            ['npwp' => '82.808.458.2-406.000'],
            [
                'name' => 'CV. AL FATIH',
                'director_name' => 'Eka Setiawati',
                'director_nik' => '3203115008810000',
                'director_phone' => '081220003344',
                'director_address' => 'Kp. Warung Bawang RT 003 RW 004 Ds. Cibeureum, Kec. Cugenang, Kab. Cianjur',
                'pic_name' => 'Eka Setiawati',
                'email' => 'cv.alfatih@scholaproc.test',
                'phone' => '081220003344',
                'address' => 'Kp. Warung Bawang RT 003 RW 004 Ds. Cibeureum, Kec. Cugenang, Kab. Cianjur',
                'nib' => '9120302470725',
                'commissioner_name' => 'S Emira Lisna Wati',
                'commissioner_nik' => '3203114704030005',
                'commissioner_address' => 'Kp. Mangun RT 002 RW 005 Ds. Mangunkerta, Kec. Cugenang, Kab. Cianjur',
                'status' => Subsidiary::STATUS_ACTIVE,
            ]
        );

        $alfatih->update(['letterhead_path' => $this->createDemoLetterhead('demo-cv-al-fatih.png', $alfatih)]);

        SubsidiaryLegalDocument::updateOrCreate(
            ['subsidiary_id' => $alfatih->id, 'document_type' => DocumentType::BUSINESS_PERMIT->value],
            [
                'document_number' => '9120302470725',
                'issuer' => 'Menteri Investasi/Kepala Badan Koordinasi Penanaman Modal',
                'valid_until' => null,
            ]
        );
    }

    private function createDemoLetterhead(string $filename, Subsidiary $subsidiary): string
    {
        $disk = Storage::disk('public');
        $path = 'subsidiary-letterheads/'.$filename;

        if ($disk->exists($path)) {
            return $path;
        }

        $contents = $this->renderLetterheadPng($subsidiary);

        $disk->put($path, $contents);

        return $path;
    }

    private function renderLetterheadPng(Subsidiary $subsidiary): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        }

        $width = 800;
        $height = 200;
        $image = imagecreatetruecolor($width, $height);

        $white = imagecolorallocate($image, 255, 255, 255);
        $blue = imagecolorallocate($image, 0, 51, 102);
        $black = imagecolorallocate($image, 0, 0, 0);

        imagefill($image, 0, 0, $white);
        imagefilledrectangle($image, 0, 0, $width, 55, $blue);

        $name = strtoupper((string) ($subsidiary->name ?? 'CV. Demo'));
        $npwp = 'NPWP: '.$subsidiary->npwp;
        $address = $subsidiary->address ?? '-';
        $director = 'Direktur: '.$subsidiary->director_name ?? '-';

        imagestring($image, 5, 30, 18, $name, $white);
        imagestring($image, 3, 30, 70, $npwp, $black);
        imagestring($image, 3, 30, 90, $address, $black);
        imagestring($image, 3, 30, 110, $director, $black);

        ob_start();
        imagepng($image);
        $contents = ob_get_clean();
        imagedestroy($image);

        return $contents;
    }
}
