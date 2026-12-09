{{--
    Gaya bersama semua dokumen PDF (DOMPDF).
    Acuan: format-dokumen.xlsx -> kertas Folio/F4 (paperSize 14), potret, margin ±18/19 mm,
    isi Arial (dipetakan ke Helvetica bawaan DOMPDF), kop sekolah Times New Roman (dipetakan ke Times).
    Hanya pakai karakter WinAnsi (tanpa simbol Unicode khusus) karena font inti DOMPDF.
--}}
<style>
    @page {
        size: 215.9mm 330.2mm;
        margin: 18mm 18mm 19mm 18mm;
    }

    body {
        font-family: Helvetica, Arial, sans-serif;
        font-size: 11pt;
        line-height: 1.4;
        color: #000;
    }

    p {
        margin: 0 0 6px;
    }

    .center {
        text-align: center;
    }

    .right {
        text-align: right;
    }

    .justify {
        text-align: justify;
    }

    .bold {
        font-weight: bold;
    }

    .italic {
        font-style: italic;
    }

    .small {
        font-size: 9pt;
    }

    .avoid-break {
        page-break-inside: avoid;
    }

    /* Judul dokumen */
    .doc-title {
        text-align: center;
        font-size: 12pt;
        font-weight: bold;
        text-transform: uppercase;
        margin: 14px 0 2px;
    }

    .doc-title.large {
        font-size: 16pt;
    }

    .doc-number {
        text-align: center;
        font-weight: bold;
        margin: 0 0 14px;
    }

    .doc-subtitle {
        text-align: center;
        margin: 0 0 14px;
    }

    /* Penanda draf (PRD: draf harus dibedakan dari dokumen terbit) */
    .draft-mark {
        text-align: center;
        font-weight: bold;
        color: #b00000;
        border: 2px solid #b00000;
        padding: 3px;
        margin-bottom: 8px;
    }

    /* Kop surat */
    .letterhead {
        margin-bottom: 14px;
        padding-bottom: 6px;
        border-bottom: 1px solid #000;
    }

    .letterhead-image {
        display: block;
        width: 100%;
        max-height: 110px;
        object-fit: contain;
    }

    .letterhead-identity {
        text-align: center;
        font-size: 9pt;
        margin-top: 3px;
    }

    .school-kop {
        width: 100%;
        border-collapse: collapse;
        border-bottom: 3px double #000;
        margin-bottom: 14px;
        font-family: Times, 'Times New Roman', serif;
    }

    .school-kop td {
        border: 0;
        padding: 0 0 6px;
        vertical-align: middle;
        text-align: center;
    }

    /* Kolom logo dan penyeimbang selebar sama agar teks berada tepat di tengah halaman. */
    .school-kop td.logo,
    .school-kop td.logo-balance {
        width: 130px;
    }

    .school-kop .logo img {
        width: 124px;
        height: auto;
    }

    .school-kop .line {
        font-size: 12pt;
        font-weight: bold;
        text-transform: uppercase;
        line-height: 1.25;
    }

    .school-kop .line.name {
        font-size: 15pt;
        margin: 1px 0;
    }

    .school-kop .line.plain {
        font-weight: normal;
        text-transform: none;
        font-size: 9.5pt;
        line-height: 1.3;
    }

    /* Pasangan label : nilai (tanpa garis) */
    table.kv {
        width: 100%;
        border-collapse: collapse;
        margin: 0 0 8px;
    }

    table.kv td {
        border: 0;
        padding: 1px 2px;
        vertical-align: top;
    }

    table.kv td.no {
        width: 5%;
    }

    table.kv td.k {
        width: 30%;
    }

    table.kv td.sep {
        width: 2%;
        text-align: center;
    }

    table.kv.caps td.k {
        text-transform: uppercase;
    }

    /* Tabel berbingkai */
    table.grid {
        width: 100%;
        border-collapse: collapse;
        margin-top: 8px;
    }

    table.grid th,
    table.grid td {
        border: 1px solid #000;
        padding: 4px 5px;
        vertical-align: top;
        text-align: left;
    }

    table.grid th {
        text-align: center;
        font-weight: bold;
        vertical-align: middle;
    }

    table.grid td.c {
        text-align: center;
    }

    table.grid td.num {
        text-align: right;
        white-space: nowrap;
    }

    table.grid td.sum-label {
        text-align: right;
        font-weight: bold;
    }

    table.grid td.sum-value {
        text-align: right;
        font-weight: bold;
        white-space: nowrap;
    }

    table.grid .spec {
        font-size: 8.5pt;
        color: #333;
    }

    table.grid thead {
        display: table-header-group;
    }

    table.grid tr {
        page-break-inside: avoid;
    }

    /* Tanda tangan */
    .place-date {
        text-align: center;
        margin: 18px 0 0 50%;
    }

    table.signature-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4px;
        page-break-inside: avoid;
    }

    table.signature-table td {
        border: 0;
        width: 50%;
        text-align: center;
        vertical-align: top;
        padding: 0 4px;
    }

    table.signature-table p {
        margin: 0;
    }

    .signature-space {
        height: 64px;
    }

    .signature-name {
        font-weight: bold;
    }

    .note {
        font-size: 9pt;
        font-style: italic;
        margin-top: 8px;
    }
</style>
