{{--
    Kop surat SEKOLAH (teks) mengikuti workbook: baris instansi pusat/provinsi/sub-wilayah,
    nama sekolah 16 pt, lalu alamat dan kontak; garis ganda di bawahnya. Logo opsional.
    Kunci snapshot: school.letterhead.{pusat,provinsi,sub_wilayah,sekolah,alamat_lengkap,kontak,
    logo_base64,logo_mime_type}. Baris yang kosong tidak dicetak (tidak ada "-" di kop).
--}}
@php
    $kopLogoMime = data_get($snapshot, 'school.letterhead.logo_mime_type');
    $kopLogoData = data_get($snapshot, 'school.letterhead.logo_base64');
    $kopAddress = data_get($snapshot, 'school.letterhead.alamat_lengkap', data_get($snapshot, 'school.address'));
    $kopContact = data_get($snapshot, 'school.letterhead.kontak');
@endphp
@include('documents.partials.draft-mark')
<table class="school-kop">
    <tr>
        @if ($kopLogoMime && $kopLogoData)
            <td class="logo"><img src="data:{{ $kopLogoMime }};base64,{{ $kopLogoData }}" alt="Logo"></td>
        @endif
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
        @if ($kopLogoMime && $kopLogoData)
            <td class="logo"></td>
        @endif
    </tr>
</table>
