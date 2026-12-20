<?php

namespace App\Exports\Reports;

use Illuminate\Support\Collection;

/**
 * Sheet "Transaksi": daftar transaksi hasil filter beserta nilai estimasi dan
 * nilai resmi yang sudah konsisten dengan ringkasan.
 */
class ProcurementTransactionExport extends ProcurementReportExport
{
    /**
     * @param  Collection<int, array<string, mixed>>  $transactions
     * @param  int|null  $totalTransactions  total transaksi tanpa batas baris,
     *                                       untuk menandai sheet bila detail dipotong
     */
    public function __construct(
        private readonly Collection $transactions,
        private readonly ?int $totalTransactions = null,
    ) {}

    public function sheetTitle(): string
    {
        return 'Transaksi';
    }

    public function columns(): array
    {
        return [
            [
                'key'   => 'no',
                'label' => 'No.',
                'type'  => 'integer',
                'width' => 13,
                'align' => 'center',
                'wrap'  => false,
            ],
            [
                'key'   => 'number',
                'label' => 'No. Pengajuan',
                'type'  => 'text_wrap',
                'width' => 40,
                'align' => 'left',
                'wrap'  => true,
            ],
            [
                'key'   => 'created_at',
                'label' => 'Tanggal Pengajuan',
                'type'  => 'date',
                'width' => 22,
                'align' => 'center',
                'wrap'  => false,
            ],
            [
                'key'   => 'school_name',
                'label' => 'Sekolah',
                'type'  => 'text_wrap',
                'width' => 36,
                'align' => 'left',
                'wrap'  => true,
            ],
            [
                'key'   => 'school_npsn',
                'label' => 'NPSN',
                'type'  => 'string',
                'width' => 21,
                'align' => 'center',
                'wrap'  => false,
            ],
            [
                'key'   => 'subsidiary_name',
                'label' => 'Anak Perusahaan',
                'type'  => 'text_wrap',
                'width' => 31,
                'align' => 'left',
                'wrap'  => true,
            ],
            [
                'key'   => 'funding_source_name',
                'label' => 'Sumber Dana',
                'type'  => 'text_wrap',
                'width' => 31,
                'align' => 'left',
                'wrap'  => true,
            ],
            [
                'key'   => 'category_name',
                'label' => 'Kategori',
                'type'  => 'text_wrap',
                'width' => 30,
                'align' => 'left',
                'wrap'  => true,
            ],
            [
                'key'   => 'budget_year_name',
                'label' => 'Tahun Anggaran',
                'type'  => 'string',
                'width' => 22,
                'align' => 'center',
                'wrap'  => false,
            ],
            [
                'key'   => 'status_label',
                'label' => 'Status',
                'type'  => 'text_wrap',
                'width' => 22,
                'align' => 'left',
                'wrap'  => true,
            ],
            [
                'key'   => 'total_item_types',
                'label' => 'Jumlah Item',
                'type'  => 'integer',
                'width' => 18,
                'align' => 'center',
                'wrap'  => false,
            ],
            [
                'key'   => 'total_quantity',
                'label' => 'Total Kuantitas',
                'type'  => 'integer',
                'width' => 21,
                'align' => 'center',
                'wrap'  => false,
            ],
            [
                'key'   => 'total_estimated',
                'label' => 'Estimasi',
                'type'  => 'money',
                'width' => 26,
                'align' => 'center',
                'wrap'  => false,
            ],
            [
                'key'   => 'total_official',
                'label' => 'Resmi',
                'type'  => 'money',
                'width' => 26,
                'align' => 'center',
                'wrap'  => false,
            ],
            [
                'key'   => 'selisih',
                'label' => 'Selisih',
                'type'  => 'money',
                'width' => 26,
                'align' => 'center',
                'wrap'  => false,
            ],
        ];
    }

    public function rows(): Collection
    {
        $rows = collect([
            array_map(fn (array $col) => $col['label'], $this->columns()),
        ]);

        $rows = $rows->concat($this->transactions->values()->map(function (array $t, int $index) {
            $estimated = (float) $t['total_estimated'];
            $official = (float) $t['total_official'];

            return [
                $index + 1,
                $this->sanitizeText((string) $t['uuid']),
                $this->date($t['requested_at'] ?? $t['created_at']),
                $this->sanitizeText((string) $t['school_name']),
                $this->sanitizeText((string) $t['school_npsn']),
                $this->sanitizeText($this->dash($t['subsidiary_name'])),
                $this->sanitizeText($this->dash($t['funding_source_name'])),
                $this->sanitizeText((string) $t['category_name']),
                $this->sanitizeText((string) $t['budget_year_name']),
                $this->sanitizeText((string) $t['status_label']),
                $this->integer($t['total_item_types']),
                $this->integer($t['total_quantity']),
                $this->money($estimated),
                $this->money($official),
                $this->money($estimated - $official),
            ];
        })->all());

        // Catatan truncation dipindahkan ke baris info terpisah oleh ReportExportService,
        // bukan sebagai baris data biasa dengan kolom kosong.

        return $rows;
    }

    /**
     * Apakah detail transaksi terpotong (lebih banyak data dari yang ditampilkan).
     */
    public function isTruncated(): bool
    {
        return $this->totalTransactions !== null
            && $this->transactions->count() < $this->totalTransactions;
    }

    /**
     * Teks catatan truncation untuk baris info di bawah tabel.
     */
    public function truncationNote(): ?string
    {
        if (! $this->isTruncated()) {
            return null;
        }

        return 'Catatan: menampilkan '.$this->transactions->count().' dari '.$this->totalTransactions
            .' transaksi detail; rekap & ringkasan mencakup seluruh data.';
    }

    /**
     * Jumlah baris data (tidak termasuk header dan baris info).
     */
    public function dataRowCount(): int
    {
        return $this->transactions->count();
    }
}
