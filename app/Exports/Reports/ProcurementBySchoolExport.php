<?php

namespace App\Exports\Reports;

use Illuminate\Support\Collection;

/**
 * Sheet "Per Sekolah": rekap nilai pengadaan per sekolah, urut dari nilai
 * resmi terbesar.
 */
class ProcurementBySchoolExport extends ProcurementReportExport
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(private readonly Collection $rows) {}

    public function sheetTitle(): string
    {
        return 'Per Sekolah';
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
                'key'   => 'school_name',
                'label' => 'Sekolah',
                'type'  => 'text_wrap',
                'width' => 38,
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
            [
                'key'   => 'rejected_count',
                'label' => 'Ditolak',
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
                $this->sanitizeText((string) $r['school_name']),
                $this->sanitizeText((string) $r['school_npsn']),
                $this->integer($r['total_transactions']),
                $this->integer($r['total_quantity']),
                $this->money($estimated),
                $this->money($official),
                $this->money($estimated - $official),
                $this->integer($r['completed_count']),
                $this->integer($r['rejected_count']),
            ];
        })->all());
    }
}
