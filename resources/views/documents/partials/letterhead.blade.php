{{--
    Kop surat PENYEDIA (Anak Perusahaan) dari snapshot transaksi -- bukan dari profil grup.
    Workbook (Faktur/Kuitansi) memakai gambar kop selebar halaman; nama/NPWP/direktur ada di badan dokumen.
    Saling-eksklusif: jika ada gambar kop (Base64), render HANYA  tanpa blok teks identitas di bawahnya
    (hindari double kop surat). Jika tidak ada gambar, render blok kop surat teks bawaan sistem.
--}}
@php
    $kopMime = data_get($snapshot, 'subsidiary.letterhead_mime_type');
    $kopData = data_get($snapshot, 'subsidiary.letterhead_base64');
    $kopName = data_get($snapshot, 'subsidiary.name', '-');
    $kopHasImage = is_string($kopMime) && $kopMime !== '' && is_string($kopData) && $kopData !== '';
@endphp
@include('documents.partials.draft-mark')
<header class="letterhead">
    @if ($kopHasImage)
        <img class="letterhead-image" src="data:{{ $kopMime }};base64,{{ $kopData }}"
            alt="Kop Surat {{ $kopName }}">
    @else
        <div class="letterhead-identity" style="font-size: 11pt;">
            <strong>{{ $kopName }}</strong><br>
            NPWP: {{ data_get($snapshot, 'subsidiary.npwp', '-') }}<br>
            Direktur: {{ data_get($snapshot, 'subsidiary.director_name', '-') }}
            @if (data_get($snapshot, 'subsidiary.address'))
                <br>{{ data_get($snapshot, 'subsidiary.address') }}
            @endif
        </div>
    @endif
</header>
