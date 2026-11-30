<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Surat Hasil Pemeriksaan - {{ data_get($snapshot, 'transaction.package_category', '-') }}</title>
    @include('documents.partials.base-style')
</head>

<body>
    @php
        $items = collect(data_get($snapshot, 'stage.items', []));
        $headmaster = data_get($snapshot, 'school.officials.headmaster', []);
        $inspector = data_get($snapshot, 'school.officials.inspector', []);
        $dateNumeric = data_get($snapshot, 'stage.inspection_date_numeric');
        $dateWords = data_get($snapshot, 'stage.inspection_date_words');

        // Kolom kondisi mengikuti workbook: Kurang | Baik | Rusak (diisi jumlah).
        // Nilai condition dinormalisasi; yang tidak dikenali tampil di kolom Keterangan.
        $conditionQty = function ($item) {
            $ordered = (float) data_get($item, 'ordered_quantity', 0);
            $received = (float) data_get($item, 'quantity', 0);
            $condition = \Illuminate\Support\Str::lower(trim((string) data_get($item, 'condition', '')));
            $isGood = in_array($condition, ['baik', 'good', 'ok'], true);
            $isBad = in_array($condition, ['rusak', 'damaged', 'broken'], true);
            return [
                'kurang' => max($ordered - $received, 0) ?: null,
                'baik' => $isGood ? $received : null,
                'rusak' => $isBad ? $received : null,
                'unknown' => $condition !== '' && !$isGood && !$isBad ? $condition : null,
            ];
        };
    @endphp
    @include('documents.partials.school-letterhead')

    <div class="doc-title">Surat Hasil Pemeriksaan</div>
    <div class="doc-number">{{ data_get($snapshot, 'document_number', '-') }}</div>

    <p class="justify">
        Pada hari ini, {{ $dateWords ?: ($dateNumeric ?: '-') }}@if ($dateWords && $dateNumeric)
            ({{ $dateNumeric }})
        @endif
        sesuai dengan :
    </p>
    <table class="kv">
        <tr>
            <td class="k" style="width: 28%;">Nomor Surat Pemesanan</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'stage.purchase_order.number', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Tanggal</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'stage.purchase_order.date', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Nama Pekerjaan</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'transaction.package_category', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Tahun</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'transaction.budget_year', '-') }}</td>
        </tr>
    </table>

    <p>Yang bertanda tangan di bawah ini :</p>
    <table class="kv">
        <tr>
            <td class="k" style="width: 28%;">Nama</td>
            <td class="sep">:</td>
            <td>{{ data_get($headmaster, 'name', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Jabatan</td>
            <td class="sep">:</td>
            <td>{{ data_get($headmaster, 'title', 'Kepala Sekolah') }}</td>
        </tr>
        <tr>
            <td class="k">Nama Satuan Pendidikan</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'school.name', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Alamat Satuan Pendidikan</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'school.address', '-') }}</td>
        </tr>
    </table>

    <p class="justify">Telah melakukan pemeriksaan terhadap hasil pekerjaan sesuai surat pemesanan dimaksud dengan
        rincian berikut :</p>

    <table class="grid">
        <thead>
            <tr>
                <th rowspan="2" style="width: 6%;">No</th>
                <th rowspan="2">Nama Barang/Jasa</th>
                <th rowspan="2" style="width: 12%;">Jumlah</th>
                <th rowspan="2" style="width: 14%;">Jumlah Yang Diterima</th>
                <th colspan="3">Kondisi</th>
            </tr>
            <tr>
                <th style="width: 9%;">Kurang</th>
                <th style="width: 9%;">Baik</th>
                <th style="width: 9%;">Rusak</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $index => $item)
                @php($cells = $conditionQty($item))
                <tr>
                    <td class="c">{{ $index + 1 }}</td>
                    <td>
                        {{ data_get($item, 'item', '-') }}
                        @if (data_get($item, 'issue_notes') || $cells['unknown'])
                            <br><span class="spec">Catatan:
                                {{ data_get($item, 'issue_notes') ?: $cells['unknown'] }}</span>
                        @endif
                    </td>
                    <td class="c">{{ data_get($item, 'ordered_quantity', '-') }}
                        {{ data_get($item, 'unit', '') }}</td>
                    <td class="c">{{ data_get($item, 'quantity', '-') }} {{ data_get($item, 'unit', '') }}</td>
                    <td class="c">{{ $cells['kurang'] ?? '' }}</td>
                    <td class="c">{{ $cells['baik'] ?? '' }}</td>
                    <td class="c">{{ $cells['rusak'] ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="justify" style="margin-top: 12px;">
        Demikian Surat Pemeriksaan Hasil Pekerjaan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana
        seharusnya.
    </p>

    {{-- Workbook: PIHAK KEDUA (Kepala Sekolah) di kiri, PIHAK PERTAMA (penyedia) di kanan, Pemeriksa Barang di tengah bawah. --}}
    @include('documents.partials.signature-block', [
        'placeDate' => '',
        'left' => [
            'title' => 'PIHAK KEDUA, Kepala Sekolah',
            'name' => data_get($headmaster, 'name', ''),
            'subtitle' => data_get($headmaster, 'nip') ? 'NIP. ' . data_get($headmaster, 'nip') : null,
        ],
        'right' => [
            'title' => 'PIHAK PERTAMA, ' . data_get($snapshot, 'subsidiary.name', '-'),
            'name' => data_get($snapshot, 'subsidiary.director_name', ''),
            'subtitle' => data_get($snapshot, 'subsidiary.director_title', 'Direktur'),
        ],
        'center' => [
            'title' => 'PEMERIKSA BARANG',
            'name' => data_get($inspector, 'name', ''),
            'subtitle' => data_get($inspector, 'nip') ? 'NIP. ' . data_get($inspector, 'nip') : null,
        ],
    ])
</body>

</html>
