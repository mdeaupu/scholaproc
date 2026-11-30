{{--
    Kop surat PENYEDIA (Anak Perusahaan) dari snapshot transaksi -- bukan dari profil grup.
    Workbook (Faktur/Kuitansi) memakai gambar kop selebar halaman; nama/NPWP/direktur ada di badan dokumen.
    Opsi: @include('documents.partials.letterhead', ['identity' => true]) menambah satu baris
    "Nama - NPWP" di bawah kop untuk dokumen yang tidak punya blok identitas pihak (PRD M10/Bagian 8).
    Bila gambar kop tidak ada di snapshot, jatuh kembali ke teks identitas agar kop tidak kosong.
--}}
@php
    $kopMime = data_get($snapshot, 'subsidiary.letterhead_mime_type');
    $kopData = data_get($snapshot, 'subsidiary.letterhead_base64');
    $kopName = data_get($snapshot, 'subsidiary.name', '-');
@endphp
@include('documents.partials.draft-mark')
<header class="letterhead">
    @if ($kopMime && $kopData)
        <img class="letterhead-image" src="data:{{ $kopMime }};base64,{{ $kopData }}"
            alt="Kop surat {{ $kopName }}">
        @if (!empty($identity))
            <div class="letterhead-identity">
                {{ $kopName }} - NPWP: {{ data_get($snapshot, 'subsidiary.npwp', '-') }}
            </div>
        @endif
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
