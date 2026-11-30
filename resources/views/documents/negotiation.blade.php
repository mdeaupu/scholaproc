<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Dokumen Hasil Negosiasi - {{ data_get($snapshot, 'transaction.package_category', '-') }}</title>
    @include('documents.partials.base-style')
</head>

<body>
    @php
        $rp = fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $items = collect(data_get($snapshot, 'transaction.items', []));
        $headmaster = data_get($snapshot, 'school.officials.headmaster', []);
        $city = data_get($snapshot, 'school.city');
        $placeDate = trim(($city ? $city . ', ' : '') . data_get($snapshot, 'document_date_numeric', ''), ' ,');
        $receiptNumeric = data_get($snapshot, 'transaction.target_receipt_date_numeric');
        $receiptWords = data_get($snapshot, 'transaction.target_receipt_date_words');
    @endphp
    @include('documents.partials.letterhead', ['identity' => true])

    <div class="doc-title">Dokumen Hasil Negosiasi</div>
    <div class="doc-number">{{ data_get($snapshot, 'document_number', '-') }}</div>

    <table class="kv caps">
        <tr>
            <td class="k" style="width: 34%;">Nama Satuan Pendidikan</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'school.name', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Alamat Satuan Pendidikan</td>
            <td class="sep">:</td>
            <td style="text-transform: none;">{{ data_get($snapshot, 'school.address', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Nama Calon Penyedia</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'subsidiary.name', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Alamat Calon Penyedia</td>
            <td class="sep">:</td>
            <td style="text-transform: none;">{{ data_get($snapshot, 'subsidiary.address', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Tanggal Terima Barang/Jasa</td>
            <td class="sep">:</td>
            <td style="text-transform: none;">{{ $receiptNumeric ?: '-' }}@if ($receiptWords)
                    ({{ $receiptWords }})
                @endif
            </td>
        </tr>
        <tr>
            <td class="k">Hasil Negosiasi</td>
            <td class="sep">:</td>
            <td style="text-transform: none;">{{ $rp(data_get($snapshot, 'transaction.negotiated_subtotal', 0)) }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 5%;">NO</th>
                <th>NAMA PRODUK</th>
                <th style="width: 9%;">JUMLAH (QTY)</th>
                <th style="width: 12%;">HARGA PENAWARAN</th>
                <th style="width: 12%;">HARGA NEGOSIASI</th>
                <th style="width: 13%;">JUMLAH HARGA PENAWARAN</th>
                <th style="width: 13%;">JUMLAH HARGA NEGOSIASI</th>
                <th style="width: 12%;">KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $index => $item)
                <tr>
                    <td class="c">{{ $index + 1 }}</td>
                    <td>{{ data_get($item, 'item_name', '-') }}</td>
                    <td class="c">{{ data_get($item, 'quantity', 0) }} {{ data_get($item, 'unit', '') }}</td>
                    <td class="num">{{ $rp(data_get($item, 'offered_price', 0)) }}</td>
                    <td class="num">{{ $rp(data_get($item, 'negotiated_price', 0)) }}</td>
                    <td class="num">{{ $rp(data_get($item, 'offered_amount', 0)) }}</td>
                    <td class="num">{{ $rp(data_get($item, 'negotiated_amount', 0)) }}</td>
                    <td>{{ data_get($item, 'notes', '') }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="2" class="sum-label" style="text-align: center;">JUMLAH TOTAL</td>
                <td class="c bold">{{ $items->sum(fn($item) => (float) data_get($item, 'quantity', 0)) }}</td>
                <td></td>
                <td></td>
                <td class="sum-value">{{ $rp(data_get($snapshot, 'transaction.offer_subtotal', 0)) }}</td>
                <td class="sum-value">{{ $rp(data_get($snapshot, 'transaction.negotiated_subtotal', 0)) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    @include('documents.partials.signature-block', [
        'placeDate' => $placeDate,
        'left' => [
            'title' => 'Calon Penyedia',
            'name' => data_get($snapshot, 'subsidiary.director_name', ''),
            'subtitle' => data_get($snapshot, 'subsidiary.name'),
        ],
        'right' => [
            'title' => 'Pelaksana',
            'name' => data_get($headmaster, 'name', ''),
            'subtitle' => data_get($headmaster, 'nip') ? 'NIP. ' . data_get($headmaster, 'nip') : null,
        ],
    ])
</body>

</html>
