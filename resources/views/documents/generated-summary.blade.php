<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Identitas Penyedia - {{ data_get($snapshot, 'subsidiary.name', '-') }}</title>
    @include('documents.partials.base-style')
    <style>
        body {
            font-size: 10.5pt;
        }

        .section-title {
            font-weight: bold;
            margin: 12px 0 3px;
        }

        table.kv td.k {
            width: 38%;
        }

        ol.statements {
            margin: 0 0 6px;
            padding-left: 22px;
        }

        ol.statements li {
            margin-bottom: 3px;
            text-align: justify;
        }
    </style>
</head>

<body>
    @php
        $s = fn($key, $default = '-') => data_get($snapshot, "subsidiary.{$key}") ?: $default;
        $legalDocs = collect(data_get($snapshot, 'subsidiary.legal_documents', []));
        $typeOf = fn($doc) => \Illuminate\Support\Str::lower((string) data_get($doc, 'type', ''));
        $isAkta = fn($doc) => \Illuminate\Support\Str::contains($typeOf($doc), ['akta', 'akte']);
        $founding = $legalDocs->first(fn($doc) => \Illuminate\Support\Str::contains($typeOf($doc), 'pendirian'));
        $amendment = $legalDocs->last(fn($doc) => \Illuminate\Support\Str::contains($typeOf($doc), 'perubahan'));
        $licenses = $legalDocs->reject($isAkta)->values();
        $notary = fn($doc) => data_get($doc, 'notary_name') ?: data_get($doc, 'issuer') ?: '-';
        $hasCommissioner = filled(data_get($snapshot, 'subsidiary.commissioner_name'));
        $directorTitle = $s('director_title', 'Direktur');
        $blank = '__________';
    @endphp
    @include('documents.partials.letterhead')

    <div class="doc-title" style="font-size: 14pt;">Identitas Penyedia</div>
    <div class="doc-number">{{ data_get($snapshot, 'document_number', '-') }}</div>

    <p>Saya yang bertanda tangan di bawah ini:</p>
    <table class="kv">
        <tr>
            <td class="k">Nama</td>
            <td class="sep">:</td>
            <td>{{ $s('director_name') }}</td>
        </tr>
        <tr>
            <td class="k">No. Identitas</td>
            <td class="sep">:</td>
            <td>{{ $s('director_nik') }}</td>
        </tr>
        <tr>
            <td class="k">Jabatan</td>
            <td class="sep">:</td>
            <td>{{ $directorTitle }}</td>
        </tr>
        <tr>
            <td class="k">Bertindak untuk dan atas nama</td>
            <td class="sep">:</td>
            <td>{{ $s('name') }}</td>
        </tr>
        <tr>
            <td class="k">Alamat</td>
            <td class="sep">:</td>
            <td>{{ $s('address') }}</td>
        </tr>
        <tr>
            <td class="k">Telepon/Fax</td>
            <td class="sep">:</td>
            <td>{{ $s('phone') }}</td>
        </tr>
        <tr>
            <td class="k">Email</td>
            <td class="sep">:</td>
            <td>{{ $s('email') }}</td>
        </tr>
    </table>

    <p>Menyatakan dengan sesungguhnya bahwa:</p>
    <ol class="statements">
        <li>
            Saya secara hukum bertindak untuk dan atas nama {{ $s('name') }}
            berdasarkan Akte Pendirian Nomor {{ data_get($founding, 'number') ?: $blank }}
            dengan Notaris {{ data_get($founding, 'notary_name') ?: $blank }}
            tanggal {{ data_get($founding, 'date') ?: $blank }};
        </li>
        <li>Saya bukan sebagai pegawai Pegawai Negeri Sipil, Anggota TNI/POLRI, Pegawai BUMN;</li>
        <li>Saya tidak sedang menjalani sanksi pidana;</li>
        <li>Saya tidak sedang dan tidak akan terlibat pertentangan kepentingan dengan para pihak yang terkait, langsung
            maupun tidak langsung dalam proses pengadaan ini;</li>
        <li>Badan usaha yang saya wakili tidak masuk dalam Daftar Hitam, tidak dalam pengawasan pengadilan, tidak pailit
            atau kegiatan usahanya tidak sedang dihentikan;</li>
        <li>Salah satu dan/atau semua pengurus badan usaha yang saya wakili tidak masuk dalam Daftar Hitam;</li>
        <li>Data-data badan usaha yang saya wakili adalah sebagai berikut:</li>
    </ol>

    <div class="section-title">A. Data Administrasi</div>
    <table class="kv">
        <tr>
            <td class="k">1. Nama Badan Usaha</td>
            <td class="sep">:</td>
            <td>{{ $s('name') }}</td>
        </tr>
        @if (data_get($snapshot, 'subsidiary.office_status'))
            <tr>
                <td class="k">2. Status</td>
                <td class="sep">:</td>
                <td>{{ $s('office_status') }}</td>
            </tr>
        @endif
        <tr>
            <td class="k">3. Alamat Kantor Pusat</td>
            <td class="sep">:</td>
            <td>{{ $s('address') }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;No. Telepon</td>
            <td class="sep">:</td>
            <td>{{ $s('phone') }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;No. Fax</td>
            <td class="sep">:</td>
            <td>{{ $s('fax', $blank) }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;E-Mail</td>
            <td class="sep">:</td>
            <td>{{ $s('email') }}</td>
        </tr>
        <tr>
            <td class="k">4. Alamat Kantor Cabang</td>
            <td class="sep">:</td>
            <td>{{ $s('branch_address', $blank) }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;No. Telepon</td>
            <td class="sep">:</td>
            <td>{{ $s('branch_phone', $blank) }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;No. Fax</td>
            <td class="sep">:</td>
            <td>{{ $blank }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;E-Mail</td>
            <td class="sep">:</td>
            <td>{{ $blank }}</td>
        </tr>
    </table>

    <div class="section-title">B. Landasan Hukum Pendirian Perusahaan</div>
    <table class="kv">
        <tr>
            <td colspan="3">1. Akta Pendirian Perusahaan/Anggaran Dasar Koperasi</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;a. Nomor</td>
            <td class="sep">:</td>
            <td>{{ data_get($founding, 'number') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;b. Tanggal</td>
            <td class="sep">:</td>
            <td>{{ data_get($founding, 'date') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;c. Nama Notaris</td>
            <td class="sep">:</td>
            <td>{{ data_get($founding, 'notary_name') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;d. Nomor Pengesahan Kementerian Hukum dan HAM (untuk yang
                berbentuk PT)</td>
            <td class="sep">:</td>
            <td>{{ data_get($founding, 'ministry_approval_number') ?: '-' }}</td>
        </tr>
        <tr>
            <td colspan="3">2. Perubahan Terakhir Akta Pendirian Perusahaan/Anggaran Dasar Koperasi</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;a. Nomor</td>
            <td class="sep">:</td>
            <td>{{ data_get($amendment, 'number') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;b. Tanggal</td>
            <td class="sep">:</td>
            <td>{{ data_get($amendment, 'date') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;c. Nama Notaris</td>
            <td class="sep">:</td>
            <td>{{ data_get($amendment, 'notary_name') ?: '-' }}</td>
        </tr>
    </table>

    <div class="section-title">C. Pengurus Badan Usaha</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 7%;">No.</th>
                <th>Nama</th>
                <th style="width: 28%;">No. Identitas</th>
                <th style="width: 28%;">Jabatan dalam Badan Usaha</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="c">1</td>
                <td>{{ $s('director_name') }}</td>
                <td class="c">{{ $s('director_nik') }}</td>
                <td class="c">{{ $directorTitle }}</td>
            </tr>
            @if ($hasCommissioner)
                <tr>
                    <td class="c">2</td>
                    <td>{{ $s('commissioner_name') }}</td>
                    <td class="c">{{ $s('commissioner_nik') }}</td>
                    <td class="c">{{ $s('commissioner_title', 'Komisaris') }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="section-title">D. Izin Usaha</div>
    @forelse ($licenses as $license)
        <table class="kv" @if (!$loop->first) style="margin-top: 6px;" @endif>
            <tr>
                <td class="k">1. Nama Izin Usaha</td>
                <td class="sep">:</td>
                <td>{{ data_get($license, 'type') ?: '-' }}</td>
            </tr>
            <tr>
                <td class="k">2. No. Izin Usaha</td>
                <td class="sep">:</td>
                <td>{{ data_get($license, 'number') ?: '-' }}</td>
            </tr>
            <tr>
                <td class="k">3. Masa berlaku izin usaha</td>
                <td class="sep">:</td>
                <td>{{ data_get($license, 'valid_until') ?: '-' }}</td>
            </tr>
            <tr>
                <td class="k">4. Instansi pemberi izin usaha</td>
                <td class="sep">:</td>
                <td>{{ data_get($license, 'issuer') ?: '-' }}</td>
            </tr>
        </table>
    @empty
        <table class="kv">
            <tr>
                <td class="k">1. Nama Izin Usaha</td>
                <td class="sep">:</td>
                <td>{{ $s('nib') !== '-' ? 'NIB' : '-' }}</td>
            </tr>
            <tr>
                <td class="k">2. No. Izin Usaha</td>
                <td class="sep">:</td>
                <td>{{ $s('nib') }}</td>
            </tr>
            <tr>
                <td class="k">3. Masa berlaku izin usaha</td>
                <td class="sep">:</td>
                <td>-</td>
            </tr>
            <tr>
                <td class="k">4. Instansi pemberi izin usaha</td>
                <td class="sep">:</td>
                <td>-</td>
            </tr>
        </table>
    @endforelse

    <div class="section-title">E. Data Keuangan</div>
    <p style="margin-bottom: 2px;"><strong>1. Susunan Kepemilikan Saham (untuk PT)/Susunan Pesero (untuk
            CV/Firma)</strong></p>
    <table class="grid" style="margin-top: 2px;">
        <thead>
            <tr>
                <th style="width: 7%;">No.</th>
                <th>Nama</th>
                <th style="width: 20%;">No. Identitas</th>
                <th style="width: 26%;">Alamat</th>
                <th style="width: 13%;">Persentase</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="c">1</td>
                <td>{{ $s('director_name') }}</td>
                <td class="c">{{ $s('director_nik') }}</td>
                <td>{{ $s('director_address') }}</td>
                <td class="c">
                    {{ data_get($snapshot, 'subsidiary.director_share_percentage') !== null ? data_get($snapshot, 'subsidiary.director_share_percentage') . '%' : '-' }}
                </td>
            </tr>
            @if ($hasCommissioner)
                <tr>
                    <td class="c">2</td>
                    <td>{{ $s('commissioner_name') }}</td>
                    <td class="c">{{ $s('commissioner_nik') }}</td>
                    <td>{{ $s('commissioner_address') }}</td>
                    <td class="c">
                        {{ data_get($snapshot, 'subsidiary.commissioner_share_percentage') !== null ? data_get($snapshot, 'subsidiary.commissioner_share_percentage') . '%' : '-' }}
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
    <p style="margin: 8px 0 2px;"><strong>2. Pajak</strong></p>
    <table class="kv">
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;a. Nomor Pokok Wajib Pajak</td>
            <td class="sep">:</td>
            <td>{{ $s('npwp') }}</td>
        </tr>
        <tr>
            <td class="k">&nbsp;&nbsp;&nbsp;&nbsp;b. Bukti laporan Pajak Tahun terakhir</td>
            <td class="sep">:</td>
            <td>Terlampir</td>
        </tr>
    </table>

    <p class="justify" style="margin-top: 12px;">
        Demikian Formulir Isian Kualifikasi ini saya buat dengan sebenarnya dan penuh rasa tanggung jawab.
        Jika dikemudian hari ditemui bahwa data/dokumen yang saya sampaikan tidak benar dan ada pemalsuan,
        maka saya dan badan usaha yang saya wakili bersedia dikenakan sanksi berupa sanksi administratif,
        sanksi pencantuman dalam Daftar Hitam, gugatan secara perdata, dan/atau pelaporan secara pidana kepada
        pihak berwenang sesuai dengan ketentuan peraturan perundang-undangan.
    </p>

    @include('documents.partials.signature-single', [
        'placeDate' => data_get($snapshot, 'document_date_numeric', ''),
        'signer' => [
            'title' => $s('name'),
            'name' => $s('director_name', ''),
            'subtitle' => $directorTitle,
        ],
    ])
</body>

</html>
