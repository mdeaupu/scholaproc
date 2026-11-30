<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Dokumen Perencanaan - {{ data_get($snapshot, 'transaction.package_category', '-') }}</title>
    @include('documents.partials.base-style')
</head>

<body>
    @php
        $rp = fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $headmaster = data_get($snapshot, 'school.officials.headmaster', []);
        $city = data_get($snapshot, 'school.city');
        $placeDate = trim(($city ? $city . ', ' : '') . data_get($snapshot, 'document_date_numeric', ''), ' ,');
    @endphp
    @include('documents.partials.school-letterhead')

    <div class="doc-title">Dokumen Perencanaan</div>
    <div class="doc-number">{{ data_get($snapshot, 'document_number', '-') }}</div>

    <table class="kv caps">
        <tr>
            <td class="k">Nama Satuan Pendidikan</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'school.name', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Alamat Satuan Pendidikan</td>
            <td class="sep">:</td>
            <td style="text-transform: none;">{{ data_get($snapshot, 'school.address', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Kategori Barang/Jasa</td>
            <td class="sep">:</td>
            <td style="text-transform: none;">{{ data_get($snapshot, 'transaction.package_category', '-') }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 7%;">NO</th>
                <th style="width: 33%;">JENIS</th>
                <th>KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="c">1</td>
                <td>JUMLAH BARANG/JASA</td>
                <td>{{ data_get($snapshot, 'transaction.quantity_total', 0) }}</td>
            </tr>
            <tr>
                <td class="c">2</td>
                <td>TOTAL ANGGARAN</td>
                <td>{{ $rp(data_get($snapshot, 'transaction.subtotal', 0)) }}</td>
            </tr>
            <tr>
                <td class="c">3</td>
                <td>TANGGAL MULAI PEKERJAAN</td>
                <td>{{ data_get($snapshot, 'transaction.start_date', '-') }}</td>
            </tr>
            <tr>
                <td class="c">4</td>
                <td>TANGGAL SELESAI PEKERJAAN</td>
                <td>{{ data_get($snapshot, 'transaction.end_date', '-') }}</td>
            </tr>
            <tr>
                <td class="c">5</td>
                <td>LAMA PENGERJAAN</td>
                <td>{{ data_get($snapshot, 'transaction.duration', '-') }}</td>
            </tr>
            <tr>
                <td class="c">6</td>
                <td>SUMBER ANGGARAN</td>
                <td>{{ data_get($snapshot, 'transaction.funding_source', '-') }}</td>
            </tr>
            <tr>
                <td class="c">7</td>
                <td>TAHUN ANGGARAN</td>
                <td>{{ data_get($snapshot, 'transaction.budget_year', '-') }}</td>
            </tr>
            <tr>
                <td class="c">8</td>
                <td>PERSYARATAN PENYEDIA</td>
                <td>
                    PERORANGAN/BADAN USAHA<br>
                    MEMENUHI SYARAT SEBAGAI BERIKUT :<br>
                    A. IDENTITAS PENYEDIA<br>
                    B. NOMOR POKOK WAJIB PAJAK (NPWP)<br>
                    C. NOMOR INDUK BERUSAHA (NIB)<br>
                    D. BUKTI LAPORAN PAJAK TAHUN TERAKHIR
                </td>
            </tr>
        </tbody>
    </table>

    @include('documents.partials.signature-single', [
        'placeDate' => $placeDate,
        'signer' => [
            'title' => 'Pelaksana',
            'name' => data_get($headmaster, 'name', ''),
            'subtitle' => data_get($headmaster, 'nip') ? 'NIP. ' . data_get($headmaster, 'nip') : null,
        ],
    ])
</body>

</html>
