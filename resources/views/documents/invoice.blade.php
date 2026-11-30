<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Faktur - {{ data_get($snapshot, 'stage.invoice_number', data_get($snapshot, 'document_number', '-')) }}
    </title>
    @include('documents.partials.base-style')
</head>

<body>
    @php
        $rp = fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $headmaster = data_get($snapshot, 'school.officials.headmaster', []);
        $totalWords = data_get($snapshot, 'stage.total_amount_in_words');
    @endphp
    @include('documents.partials.letterhead', ['identity' => true])

    <div class="doc-title">Faktur</div>

    <table class="kv" style="margin-top: 10px;">
        <tr>
            <td style="width: 55%;" rowspan="3">
                Kepada Yth.<br>
                {{ data_get($snapshot, 'school.name', '-') }}<br>
                {{ data_get($snapshot, 'school.address', '-') }}@if (data_get($snapshot, 'school.postal_code'))
                    , {{ data_get($snapshot, 'school.postal_code') }}
                @endif
            </td>
            <td style="width: 15%;">No. Faktur</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'stage.invoice_number', data_get($snapshot, 'document_number', '-')) }}</td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'stage.invoice_date', data_get($snapshot, 'document_date_numeric', '-')) }}</td>
        </tr>
        <tr>
            <td colspan="3"></td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th>Nama Produk</th>
                <th style="width: 11%;">Satuan</th>
                <th style="width: 11%;">Jumlah (QTY)</th>
                <th style="width: 17%;">Harga Satuan</th>
                <th style="width: 19%;">Total Harga</th>
            </tr>
        </thead>
        <tbody>
            @foreach (data_get($snapshot, 'transaction.items', []) as $index => $item)
                <tr>
                    <td class="c">{{ $index + 1 }}</td>
                    <td>
                        {{ data_get($item, 'item_name', '-') }}
                        @if (data_get($item, 'specification'))
                            <br><span class="spec">{{ data_get($item, 'specification') }}</span>
                        @endif
                    </td>
                    <td class="c">{{ data_get($item, 'unit', '-') }}</td>
                    <td class="c">{{ data_get($item, 'quantity', 0) }}</td>
                    <td class="num">
                        {{ $rp(data_get($item, 'negotiated_price', data_get($item, 'official_price', 0))) }}</td>
                    <td class="num">{{ $rp(data_get($item, 'negotiated_amount', data_get($item, 'amount', 0))) }}
                    </td>
                </tr>
            @endforeach
            <tr>
                <td colspan="5" class="sum-label">Jumlah Harga Jual</td>
                <td class="sum-value">
                    {{ $rp(data_get($snapshot, 'stage.subtotal', data_get($snapshot, 'transaction.subtotal', 0))) }}
                </td>
            </tr>
            @foreach (['ppn' => 'PPN', 'pph_22' => 'PPh 22', 'pph_23' => 'PPh 23'] as $taxKey => $taxLabel)
                <tr>
                    <td colspan="5" class="sum-label">
                        {{ $taxLabel }}@if (data_get($snapshot, "transaction.tax_breakdown.{$taxKey}.rate") !== null)
                            {{ data_get($snapshot, "transaction.tax_breakdown.{$taxKey}.rate") }}%
                        @endif
                    </td>
                    <td class="sum-value">
                        {{ $rp(data_get($snapshot, "transaction.tax_breakdown.{$taxKey}.amount", 0)) }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="5" class="sum-label">Jumlah Harga Setelah Pajak</td>
                <td class="sum-value">
                    {{ $rp(data_get($snapshot, 'stage.total_amount', data_get($snapshot, 'transaction.grand_total', 0))) }}
                </td>
            </tr>
            @if ($totalWords)
                <tr>
                    <td colspan="6" class="c bold italic">{{ $totalWords }}</td>
                </tr>
            @endif
        </tbody>
    </table>
    @if (!data_get($snapshot, 'transaction.tax_breakdown.validated', false))
        <p class="note">Konfigurasi pajak belum tervalidasi; rincian pajak di atas perlu diperiksa sebelum faktur
            digunakan.</p>
    @endif

    @include('documents.partials.signature-block', [
        'placeDate' => '',
        'left' => [
            'title' => 'Mengetahui, Kepala Sekolah',
            'name' => data_get($headmaster, 'name', ''),
            'subtitle' => data_get($headmaster, 'nip') ? 'NIP. ' . data_get($headmaster, 'nip') : null,
        ],
        'right' => [
            'title' => 'Hormat Kami, ' . data_get($snapshot, 'subsidiary.name', '-'),
            'name' => data_get($snapshot, 'subsidiary.director_name', ''),
            'subtitle' => data_get($snapshot, 'subsidiary.director_title', 'Direktur'),
        ],
    ])
</body>

</html>
