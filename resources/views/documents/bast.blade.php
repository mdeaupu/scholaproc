<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>BAST - {{ data_get($snapshot, 'document_number', '-') }}</title>
    @include('documents.partials.base-style')
</head>

<body>
    @php
        $items = collect(data_get($snapshot, 'stage.items', []));
        $schoolHeadmaster =
            data_get($snapshot, 'school.officials.headmaster') ??
            (collect(data_get($snapshot, 'stage.signatories', []))->firstWhere('role', 'headmaster') ?? []);
        $inspector = data_get($snapshot, 'school.officials.inspector', []);
        $dateNumeric = data_get($snapshot, 'document_date_numeric');
        $dateWords = data_get($snapshot, 'document_date_words');

        $conditionQty = function ($item) {
            $received = (float) data_get($item, 'quantity', 0);
            $condition = \Illuminate\Support\Str::lower(trim((string) data_get($item, 'condition', '')));
            $isGood = in_array($condition, ['baik', 'good', 'ok'], true);
            $isBad = in_array($condition, ['rusak', 'damaged', 'broken'], true);
            return [
                'baik' => $isGood ? $received : null,
                'rusak' => $isBad ? $received : null,
                'unknown' => $condition !== '' && !$isGood && !$isBad ? $condition : null,
            ];
        };

        // PRD: penerimaan sebagian tidak boleh dinyatakan sebagai penerimaan penuh.
        // Kalimat "lengkap dan baik" milik workbook hanya dipakai bila memang lengkap dan semua baik.
        $isComplete =
            $items->isNotEmpty() &&
            $items->every(function ($item) {
                $condition = \Illuminate\Support\Str::lower(trim((string) data_get($item, 'condition', '')));
                return (float) data_get($item, 'quantity', 0) >= (float) data_get($item, 'ordered_quantity', INF) &&
                    in_array($condition, ['baik', 'good', 'ok'], true);
            });
        $hasNotes = $items->contains(fn($item) => filled(data_get($item, 'issue_notes')));
        $packageName = data_get($snapshot, 'transaction.package_category', '-');
    @endphp
    @include('documents.partials.school-letterhead')

    <div class="doc-title">Berita Acara Serah Terima</div>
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
            <td>{{ $packageName }}</td>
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
            <td class="no">1.</td>
            <td class="k" style="width: 25%;">Nama</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'subsidiary.director_name', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">Jabatan</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'subsidiary.director_title', 'Direktur') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">Nama Penyedia</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'subsidiary.name', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">NPWP</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'subsidiary.npwp', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">Alamat Penyedia</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'subsidiary.address', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">Nomor Telepon</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'subsidiary.phone', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td colspan="3">Sebagai pihak yang menyerahkan, selanjutnya disebut <strong>PIHAK PERTAMA</strong></td>
        </tr>
    </table>
    <table class="kv">
        <tr>
            <td class="no">2.</td>
            <td class="k" style="width: 25%;">Nama</td>
            <td class="sep">:</td>
            <td>{{ data_get($schoolHeadmaster, 'name', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">Jabatan</td>
            <td class="sep">:</td>
            <td>{{ data_get($schoolHeadmaster, 'title', 'Kepala Sekolah') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">Nama Satuan Pendidikan</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'school.name', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">Alamat Satuan Pendidikan</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'school.address', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">Nomor Telepon</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'school.phone', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td colspan="3">Sebagai pihak yang menerima, selanjutnya disebut <strong>PIHAK KEDUA</strong></td>
        </tr>
    </table>

    <p class="justify">
        PIHAK PERTAMA menyerahkan hasil pekerjaan {{ $packageName }} kepada PIHAK KEDUA, dan PIHAK KEDUA
        @if ($isComplete)
            telah menerima hasil pekerjaan tersebut dalam jumlah yang lengkap dan kondisi yang baik sesuai dengan
            rincian berikut:
        @else
            telah menerima hasil pekerjaan tersebut sesuai dengan jumlah dan kondisi yang tercatat pada rincian berikut:
        @endif
    </p>

    <table class="grid">
        <thead>
            <tr>
                <th rowspan="2" style="width: 6%;">NO</th>
                <th rowspan="2">NAMA BARANG/JASA</th>
                <th rowspan="2" style="width: 15%;">JUMLAH DISERAHKAN</th>
                <th rowspan="2" style="width: 15%;">JUMLAH DITERIMA</th>
                <th colspan="2">KONDISI</th>
                @if ($hasNotes)
                    <th rowspan="2" style="width: 18%;">KETERANGAN</th>
                @endif
            </tr>
            <tr>
                <th style="width: 9%;">BAIK</th>
                <th style="width: 9%;">RUSAK</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $index => $item)
                @php($cells = $conditionQty($item))
                <tr>
                    <td class="c">{{ $index + 1 }}</td>
                    <td>{{ data_get($item, 'item', '-') }}</td>
                    <td class="c">{{ data_get($item, 'ordered_quantity', '-') }}
                        {{ data_get($item, 'unit', '') }}</td>
                    <td class="c">{{ data_get($item, 'quantity', '-') }} {{ data_get($item, 'unit', '') }}</td>
                    <td class="c">{{ $cells['baik'] ?? '' }}</td>
                    <td class="c">{{ $cells['rusak'] ?? '' }}</td>
                    @if ($hasNotes)
                        <td>{{ data_get($item, 'issue_notes') ?: $cells['unknown'] ?? '' }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (data_get($snapshot, 'stage.receipt_notes'))
        <p style="margin-top: 8px;">Catatan penerimaan: {{ data_get($snapshot, 'stage.receipt_notes') }}</p>
    @endif

    <p class="justify" style="margin-top: 12px;">
        Berita Acara Serah Terima ini berfungsi sebagai bukti serah terima hasil pekerjaan kepada PIHAK KEDUA,
        untuk selanjutnya dicatat pada buku penerimaan barang satuan pendidikan.
    </p>
    <p>Demikian Berita Acara Serah Terima ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana seharusnya.</p>

    {{-- Workbook: PIHAK KEDUA (Kepala Sekolah) kiri, PIHAK PERTAMA (penyedia) kanan, Pemeriksa Barang tengah bawah. --}}
    @include('documents.partials.signature-block', [
        'placeDate' => '',
        'left' => [
            'title' => 'PIHAK KEDUA, Kepala Sekolah',
            'name' => data_get($schoolHeadmaster, 'name', ''),
            'subtitle' => data_get($schoolHeadmaster, 'nip') ? 'NIP. ' . data_get($schoolHeadmaster, 'nip') : null,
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
