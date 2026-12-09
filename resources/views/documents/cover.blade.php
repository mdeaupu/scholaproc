<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Cover - {{ data_get($snapshot, 'transaction.package_category', '-') }}</title>
    @include('documents.partials.base-style')
    <style>
        /* Halaman sampul mengikuti sheet Cover: Arial tebal, rata tengah, nama sekolah besar. */
        .cover {
            text-align: center;
            font-weight: bold;
        }

        .cover .logo img {
            width: 95px;
            height: auto;
            margin-bottom: 12px;
        }

        .cover .t16 {
            font-size: 16pt;
        }

        .cover .t18 {
            font-size: 18pt;
        }

        .cover .t14 {
            font-size: 14pt;
        }

        .cover .gap-top {
            margin-top: 90px;
        }

        .cover .gap-mid {
            margin-top: 70px;
        }

        .cover table.kv {
            width: 100%;
            margin: 55px 0 0;
            text-align: left;
            font-size: 12pt;
        }

        .cover table.kv td {
            padding: 5px 3px;
        }

        .cover table.kv td.k {
            width: 28%;
            text-transform: uppercase;
        }

        .cover .footer {
            margin-top: 90px;
        }
    </style>
</head>

<body>
    @php
        $rp = fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $logoMime = data_get($snapshot, 'school.letterhead.logo_mime_type');
        $logoData = data_get($snapshot, 'school.letterhead.logo_base64');
        if (empty($logoData)) {
            $logoPath = public_path('images/logo-jabar.png');
            if (is_file($logoPath)) {
                $logoMime = 'image/png';
                $logoData = base64_encode(file_get_contents($logoPath));
            }
        }
        $schoolName = data_get($snapshot, 'school.letterhead.sekolah', data_get($snapshot, 'school.name', '-'));
        $address = data_get($snapshot, 'school.letterhead.alamat_lengkap', data_get($snapshot, 'school.address'));
        $city = data_get($snapshot, 'school.city');
    @endphp
    @include('documents.partials.draft-mark')
    <div class="cover">
        @if ($logoMime && $logoData)
            <div class="logo"><img src="data:{{ $logoMime }};base64,{{ $logoData }}" alt="Logo"></div>
        @endif
        @if (data_get($snapshot, 'school.letterhead.pusat'))
            <div class="t16">{{ data_get($snapshot, 'school.letterhead.pusat') }}</div>
        @endif
        <div class="t18">{{ $schoolName }}</div>
        @if ($address)
            <div class="t14" style="margin-top: 6px;">{{ $address }}</div>
        @endif

        <div class="t14 gap-top">KUITANSI :</div>
        <div class="t14">{{ data_get($snapshot, 'documents.receipt.number') ?: '-' }}</div>
        <div class="t14">Tanggal {{ data_get($snapshot, 'documents.receipt.date') ?: '-' }}</div>

        <div class="t14 gap-mid">TENTANG :</div>
        <div class="t14">PAKET PEKERJAAN</div>
        <div class="t14">{{ data_get($snapshot, 'transaction.package_category', '-') }}</div>
        <div class="t14">DI LINGKUNGAN {{ data_get($snapshot, 'school.name', '-') }}</div>

        <table class="kv">
            <tr>
                <td class="k">Harga</td>
                <td class="sep">:</td>
                <td>{{ $rp(data_get($snapshot, 'transaction.amount', 0)) }}</td>
            </tr>
            <tr>
                <td class="k">Terbilang</td>
                <td class="sep">:</td>
                <td>{{ data_get($snapshot, 'transaction.amount_in_words', '-') }}</td>
            </tr>
            <tr>
                <td class="k">Rekanan Pelaksana</td>
                <td class="sep">:</td>
                <td>{{ data_get($snapshot, 'subsidiary.name', '-') }}</td>
            </tr>
            <tr>
                <td class="k">Alamat</td>
                <td class="sep">:</td>
                <td>{{ data_get($snapshot, 'subsidiary.address', '-') }}</td>
            </tr>
        </table>

        <div class="t16 footer">
            @if ($city)
                {{ \Illuminate\Support\Str::upper($city) }}<br>
            @endif
            TAHUN ANGGARAN {{ data_get($snapshot, 'transaction.budget_year', '-') }}
        </div>
    </div>
</body>

</html>
