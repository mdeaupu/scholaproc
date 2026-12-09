{{--
    Kop surat SEKOLAH (teks) mengikuti workbook: baris instansi pusat/provinsi/sub-wilayah,
    nama sekolah 15 pt, lalu alamat dan kontak 10 pt; garis ganda di bawahnya. Logo di kiri dengan sel penyeimbang kosong di kanan
    (lebar sama) sehingga blok teks simetris terhadap halaman.
    Kunci snapshot: school.letterhead.{pusat,provinsi,sub_wilayah,sekolah,alamat_lengkap,kontak,
    logo_base64,logo_mime_type}. Baris yang kosong tidak dicetak (tidak ada "-" di kop).
--}}
@php
    $kopLogoMime = data_get($snapshot, 'school.letterhead.logo_mime_type');
    $kopLogoData = data_get($snapshot, 'school.letterhead.logo_base64');
    if (empty($kopLogoData)) {
        $logoPath = public_path('images/logo-jabar.png');
        if (is_file($logoPath)) {
            $kopLogoMime = 'image/png';
            $kopLogoData = base64_encode(file_get_contents($logoPath));
        }
    }
    $kopAddress = data_get($snapshot, 'school.letterhead.alamat_lengkap', data_get($snapshot, 'school.address'));
    $kopContact = data_get($snapshot, 'school.letterhead.kontak');
@endphp
@include('documents.partials.draft-mark')
<table class="school-kop">
    <tr>
        <td class="logo">
            @if ($kopLogoMime && $kopLogoData)
                <img src="data:{{ $kopLogoMime }};base64,{{ $kopLogoData }}" alt="Logo Jawa Barat">
            @endif
        </td>
        <td>
            @foreach (['pusat', 'provinsi', 'sub_wilayah'] as $kopKey)
                @if (data_get($snapshot, "school.letterhead.{$kopKey}"))
                    <div class="line">{{ data_get($snapshot, "school.letterhead.{$kopKey}") }}</div>
                @endif
            @endforeach
            <div class="line name">
                {{ data_get($snapshot, 'school.letterhead.sekolah', data_get($snapshot, 'school.name', '-')) }}</div>
            @if ($kopAddress)
                <div class="line plain">{{ $kopAddress }}</div>
            @endif
            @if ($kopContact)
                <div class="line plain">{{ $kopContact }}</div>
            @endif
        </td>
        {{-- Sel kosong selebar kolom logo: membuat teks tepat di tengah halaman dan seimbang dengan logo. --}}
        <td class="logo-balance"></td>
    </tr>
</table>
