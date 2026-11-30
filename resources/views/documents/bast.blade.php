<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Kuitansi - {{ data_get($snapshot, 'document_number', '-') }}</title>
    @include('documents.partials.base-style')
</head>

<body>
    @php
        $rp = fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $headmaster = data_get($snapshot, 'school.officials.headmaster', []);
        $treasurer = data_get($snapshot, 'school.officials.treasurer', []);
        $inspector = data_get($snapshot, 'school.officials.inspector', []);
        $signatories = data_get($snapshot, 'transaction.receipt_signatories', []);
        $schoolSigner = data_get($signatories, 'school') ?: data_get($headmaster, 'name', '');
        $treasurerSigner = data_get($signatories, 'treasurer') ?: data_get($treasurer, 'name');
        $providerSigner = data_get($signatories, 'provider') ?: data_get($snapshot, 'subsidiary.director_name', '');
        $city = data_get($snapshot, 'school.city');
        $placeDate = trim(($city ? $city . ', ' : '') . data_get($snapshot, 'document_date_numeric', ''), ' ,');
        $payment = data_get($snapshot, 'transaction.payment', []);
        $colWidth = $treasurerSigner ? '33%' : '50%';
    @endphp
    @include('documents.partials.letterhead', ['identity' => true])

    <div class="doc-title">Kuitansi Pembayaran</div>

    <table class="kv" style="margin-top: 10px;">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 20%;">Tahun Anggaran</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'transaction.budget_year', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td>Nomor</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'document_number', '-') }}</td>
        </tr>
        <tr>
            <td></td>
            <td>Sumber Dana</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'transaction.funding_source', '-') }}</td>
        </tr>
    </table>

    <table class="kv" style="margin-top: 8px;">
        <tr>
            <td class="k" style="width: 22%;">Sudah diterima dari</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'school.name', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Jumlah uang</td>
            <td class="sep">:</td>
            <td>{{ $rp(data_get($payment, 'amount', data_get($snapshot, 'transaction.amount', 0))) }}</td>
        </tr>
        <tr>
            <td class="k">Terbilang</td>
            <td class="sep">:</td>
            <td class="bold italic">{{ data_get($snapshot, 'transaction.amount_in_words', '-') }}</td>
        </tr>
        <tr>
            <td class="k">Untuk Pembayaran</td>
            <td class="sep">:</td>
            <td>{{ data_get($snapshot, 'transaction.package_category', '-') }}</td>
        </tr>
        {{-- Tambahan PRD (kuitansi hanya terbit setelah pembayaran terkonfirmasi); tidak ada di workbook. Baris kosong tidak dicetak. --}}
        @foreach (['method_label' => 'Metode pembayaran', 'paid_at' => 'Tanggal pembayaran', 'confirmed_at' => 'Tanggal konfirmasi', 'reference' => 'Referensi pembayaran'] as $paymentKey => $paymentLabel)
            @if (data_get($payment, $paymentKey))
                <tr>
                    <td class="k">{{ $paymentLabel }}</td>
                    <td class="sep">:</td>
                    <td>{{ data_get($payment, $paymentKey) }}</td>
                </tr>
            @endif
        @endforeach
    </table>

    @if ($placeDate)
        <p class="place-date" style="margin-left: 50%;">{{ $placeDate }}</p>
    @endif
    <table class="signature-table" style="margin-top: 4px;">
        <tr>
            <td style="width: {{ $colWidth }};">
                <p>Diserahkan Oleh,</p>
                <p>Kepala Sekolah</p>
                <div class="signature-space"></div>
                <p class="signature-name">{{ $schoolSigner }}</p>
                @if (data_get($headmaster, 'nip'))
                    <p>NIP. {{ data_get($headmaster, 'nip') }}</p>
                @endif
            </td>
            @if ($treasurerSigner)
                <td style="width: {{ $colWidth }};">
                    <p>Pejabat pembayaran,</p>
                    <p>Bendahara</p>
                    <div class="signature-space"></div>
                    <p class="signature-name">{{ $treasurerSigner }}</p>
                    @if (data_get($treasurer, 'nip'))
                        <p>NIP. {{ data_get($treasurer, 'nip') }}</p>
                    @endif
                </td>
            @endif
            <td style="width: {{ $colWidth }};">
                <p>Diterima Oleh,</p>
                <p>{{ data_get($snapshot, 'subsidiary.name', '-') }}</p>
                <div class="signature-space"></div>
                <p class="signature-name">{{ $providerSigner }}</p>
                <p>{{ data_get($snapshot, 'subsidiary.director_title', 'Direktur') }}</p>
            </td>
        </tr>
    </table>

    <p class="center" style="margin-top: 22px;">Barang/Pekerjaan tersebut telah diterima/diselesaikan dengan lengkap dan
        baik</p>
    <table class="signature-table">
        <tr>
            <td style="width: 100%;">
                <p>Pemeriksa Barang</p>
                <div class="signature-space"></div>
                <p class="signature-name">{{ data_get($inspector, 'name', '') }}</p>
                @if (data_get($inspector, 'nip'))
                    <p>NIP. {{ data_get($inspector, 'nip') }}</p>
                @endif
            </td>
        </tr>
    </table>
</body>

</html>
