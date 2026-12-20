<?php

namespace App\Exports\Reports;

use Illuminate\Support\Collection;

/**
 * Sheet "Per Anak Perusahaan": rekap nilai pengadaan per Anak Perusahaan.
 * Transaksi yang Anak Perusahaan-nya belum ditentukan dikelompokkan ke baris
 * "Belum Ditetapkan Anak Perusahaan".
 */
class ProcurementBySubsidiaryExport extends ProcurementReportExport
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(private readonly Collection $rows) {}

    public function sheetTitle(): string
    {
        return 'Per Anak Perusahaan';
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
                'key'   => 'subsidiary_name',
                'label' => 'Anak Perusahaan',
                'type'  => 'text_wrap',
                'width' => 38,
                'align' => 'left',
                'wrap'  => true,
            ],
            [
                'key'   => 'total_transactions',
                'label' => 'Jumlah Transaksi',
                'type'  => 'integer',
                'width' => 20,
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
                'key'   => 'penghematan',
                'label' => 'Penghematan',
                'type'  => 'money',
                'width' => 26,
                'align' => 'center',
                'wrap'  => false,
            ],
            [
                'key'   => 'completed_count',
                'label' => 'Selesai',
                'type'  => 'integer',
                'width' => 16,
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

        return $rows->concat($this->rows->values()->map(function (array $r, int $index) {
            $estimated = (float) $r['total_estimated'];
            $official = (float) $r['total_official'];

            return [
                $index + 1,
                $this->sanitizeText((string) $r['subsidiary_name']),
                $this->integer($r['total_transactions']),
                $this->integer($r['total_quantity']),
                $this->money($estimated),
                $this->money($official),
                $this->money($estimated - $official),
                $this->integer($r['completed_count']),
            ];
        })->all());
    }
}
