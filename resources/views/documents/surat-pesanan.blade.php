<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Surat Pesanan - {{ data_get($snapshot, 'document_number', '-') }}</title>
    @include('documents.partials.base-style')
</head>

<body>
    @php
        $rp = fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $headmaster = data_get($snapshot, 'school.officials.headmaster', []);
        $dueDay = data_get($snapshot, 'transaction.end_date_day');
    @endphp
    @include('documents.partials.school-letterhead')

    <div class="doc-title large">Surat Pesanan (SP)</div>
    <div class="doc-subtitle">
        {{ data_get($snapshot, 'document_number', '-') }}<br>
        Tanggal {{ data_get($snapshot, 'document_date_numeric', '-') }}
    </div>

    <p class="center" style="margin-bottom: 0;"><strong>Sub Pekerjaan :</strong></p>
    <p class="center" style="margin-bottom: 0;">{{ data_get($snapshot, 'transaction.package_category', '-') }}</p>
    <p class="center">Pada {{ data_get($snapshot, 'school.name', '-') }}</p>

    <p>Yang bertanda tangan di bawah ini :</p>

    <table class="kv">
        <tr>
            <td class="no">1.</td>
            <td class="k" style="width: 22%;">Nama</td>
            <td class="sep">:</td>
            <td>{{ data_get($headmaster, 'name', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">Jabatan</td>
            <td class="sep">:</td>
            <td>{{ data_get($headmaster, 'title', 'Kepala Sekolah') }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="k">Alamat</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'school.address', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td colspan="3">Yang selanjutnya disebut <strong>PIHAK KE 1</strong></td>
        </tr>
    </table>

    <table class="kv">
        <tr>
            <td class="no">2.</td>
            <td class="k" style="width: 22%;">Nama</td>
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
            <td class="k">Perusahaan</td>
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
            <td class="k">Alamat Perusahaan</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'subsidiary.address', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td colspan="3">Yang selanjutnya disebut <strong>PIHAK KE 2</strong></td>
        </tr>
    </table>

    <p class="justify">
        Berdasarkan dokumen perencanaan{{ data_get($snapshot, 'stage.planning_number') ? ' nomor '.data_get($snapshot, 'stage.planning_number') : '' }}
        pada kegiatan {{ data_get($snapshot, 'transaction.package_category', '-') }},
        dengan ini kami sampaikan rincian pesanan sebagai berikut :
    </p>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 6%;">NO</th>
                <th>NAMA PRODUK</th>
                <th style="width: 18%;">HARGA SATUAN</th>
                <th style="width: 11%;">QTY</th>
                <th style="width: 20%;">JML HARGA</th>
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
                    <td class="num">
                        {{ $rp(data_get($item, 'negotiated_price', data_get($item, 'official_price', 0))) }}</td>
                    <td class="c">{{ data_get($item, 'quantity', 0) }} {{ data_get($item, 'unit', '') }}</td>
                    <td class="num">{{ $rp(data_get($item, 'negotiated_amount', data_get($item, 'amount', 0))) }}
                    </td>
                </tr>
            @endforeach
            <tr>
                <td colspan="4" class="sum-label">JUMLAH TOTAL</td>
                <td class="sum-value">{{ $rp(data_get($snapshot, 'transaction.subtotal', 0)) }}</td>
            </tr>
            @foreach (['ppn' => 'PPN', 'pph_22' => 'PPh 22', 'pph_23' => 'PPh 23'] as $taxKey => $taxLabel)
                <tr>
                    <td colspan="4" class="sum-label">
                        {{ $taxLabel }}@if (data_get($snapshot, "transaction.tax_breakdown.{$taxKey}.rate") !== null)
                            {{ data_get($snapshot, "transaction.tax_breakdown.{$taxKey}.rate") }}%
                        @endif
                    </td>
                    <td class="sum-value">
                        {{ $rp(data_get($snapshot, "transaction.tax_breakdown.{$taxKey}.amount", 0)) }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="4" class="sum-label">JUMLAH SETELAH PAJAK</td>
                <td class="sum-value">{{ $rp(data_get($snapshot, 'transaction.grand_total', 0)) }}</td>
            </tr>
        </tbody>
    </table>
    @if (!data_get($snapshot, 'transaction.tax_breakdown.validated', false))
        <p class="note">Konfigurasi pajak belum tervalidasi; rincian pajak di atas perlu diperiksa sebelum surat
            pesanan digunakan.</p>
    @endif

    <div class="avoid-break" style="margin-top: 14px;">
        <p style="margin-bottom: 2px;">Pesanan tersebut harus diterima paling lambat :</p>
        <table class="kv" style="width: 60%;">
            @if ($dueDay)
                <tr>
                    <td class="k" style="width: 28%;">Hari</td>
                    <td class="sep">:</td>
                    <td>{{ $dueDay }}</td>
                </tr>
            @endif
            <tr>
                <td class="k" style="width: 28%;">Tanggal</td>
                <td class="sep">:</td>
                <td>{{ data_get($snapshot, 'transaction.end_date', '-') }}</td>
            </tr>
        </table>
        <p>Demikian Surat Pesanan ini dibuat untuk dapat dilaksanakan.</p>
    </div>

    @include('documents.partials.signature-single', [
        'placeDate' => '',
        'signer' => [
            'title' => 'Kepala Sekolah',
            'name' => data_get($headmaster, 'name', ''),
            'subtitle' => data_get($headmaster, 'nip') ? 'NIP. ' . data_get($headmaster, 'nip') : null,
        ],
    ])
</body>

</html>
