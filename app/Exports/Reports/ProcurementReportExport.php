<?php

namespace App\Exports\Reports;

use App\Support\ReportFilter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Basis semua sheet laporan (M13).
 *
 * Tiap subclass hanya menyediakan judul sheet, skema kolom, dan baris datanya.
 * Penyatuan kelima sheet menjadi satu file .xlsx multitab ditangani
 * {@see ReportExportService} memakai PhpSpreadsheet, sehingga setiap sheet
 * tetap bisa diuji secara terpisah.
 */
abstract class ProcurementReportExport
{
    /**
     * Nama tab di file Excel. Batas 31 karakter dan tanpa karakter \ / * ? : [ ].
     */
    abstract public function sheetTitle(): string;

    /**
     * Skema kolom sheet. Setiap entri mendefinisikan tipe, lebar, dan perataan
     * agar PhpSpreadsheet dapat menghasilkan sel dengan format yang benar.
     *
     * @return array<int, array{
     *     key: string,
     *     label: string,
     *     type: 'string'|'money'|'integer'|'percent'|'date'|'text_wrap',
     *     width: int,
     *     align: 'left'|'center'|'right',
     *     wrap: bool,
     * }>
     */
    abstract public function columns(): array;

    /**
     * Baris data sheet. Baris pertama adalah header label.
     *
     * @return Collection<int, array<int, string|int|float|\Carbon\Carbon|null>>
     */
    abstract public function rows(): Collection;

    /**
     * Nama file export (tanpa ekstensi).
     */
    public function filename(): string
    {
        return 'Laporan-Pengadaan-'.$this->sheetTitle();
    }

    /**
     * @return array<string, string|int|float>
     */
    protected function emptyRow(): array
    {
        return [];
    }

    /**
     * Nilai uang sebagai numerik murni (float), bukan string terformat.
     * Formatting Rupiah ditangani lewat numberFormat di worksheet.
     */
    protected function money(float|int|null $value): float
    {
        return (float) ($value ?? 0);
    }

    /**
     * Nilai bulat sebagai int murni.
     */
    protected function integer(int|float|null $value): int
    {
        return (int) ($value ?? 0);
    }

    /**
     * Tanggal sebagai objek Carbon agar dapat dikonversi ke serial tanggal
     * Excel lewat PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel().
     * Mengembalikan null bila tidak ada nilai.
     */
    protected function date(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value);
    }

    /**
     * Placeholder teks untuk nilai kosong.
     */
    protected function dash(?string $value): string
    {
        return ($value === null || $value === '') ? '-' : $value;
    }

    /**
     * Sanitasi teks input pengguna agar tidak dieksekusi sebagai formula
     * Excel (awalan =, +, -, @, tab, carriage return). Placeholder "-" dan
     * nilai numerik tidak disentuh.
     */
    protected function sanitizeText(string $value): string
    {
        if ($value === '-') {
            return $value;
        }

        $first = $value[0] ?? '';
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Label periode dari filter aktif untuk kop laporan.
     */
    protected function periodLabel(array $filters): string
    {
        return ReportFilter::periodLabel($filters);
    }

    /**
     * Format sel untuk baris data tertentu (indeks 0-based terhadap baris data,
     * bukan termasuk header). Mengembalikan numberFormat kode Excel, atau null
     * untuk memakai format default dari skema kolom.
     *
     * Digunakan terutama di sheet Ringkasan di mana kolom "Nilai" butuh format
     * yang berbeda per baris (uang, hitungan, persen).
     */
    public function rowValueFormat(int $dataRowIndex): ?string
    {
        return null;
    }
}
