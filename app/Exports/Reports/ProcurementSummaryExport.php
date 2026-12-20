<?php

namespace App\Exports\Reports;

use Illuminate\Support\Collection;

/**
 * Sheet "Ringkasan": angka-angka agregat beserta nilai turunan (rata-rata,
 * penghematan, proporsi status).
 */
class ProcurementSummaryExport extends ProcurementReportExport
{
    /**
     * @param  array<string, mixed>  $summary
     */
    public function __construct(private readonly array $summary) {}

    public function sheetTitle(): string
    {
        return 'Ringkasan';
    }

    public function columns(): array
    {
        return [
            [
                'key'   => 'keterangan',
                'label' => 'Keterangan',
                'type'  => 'text_wrap',
                'width' => 46,
                'align' => 'left',
                'wrap'  => true,
            ],
            [
                'key'   => 'nilai',
                'label' => 'Nilai',
                'type'  => 'money',
                'width' => 26,
                'align' => 'right',
                'wrap'  => false,
            ],
        ];
    }

    /**
     * Indeks baris data (0-based, tidak termasuk header) dan format yang
     * harus diterapkan pada kolom Nilai.
     */
    public function rowValueFormat(int $dataRowIndex): ?string
    {
        return match ($dataRowIndex) {
            0, 1, 2, 7, 8, 11, 12 => '#,##0',
            3, 4, 5, 6 => '"Rp "#,##0',
            9, 10 => '0.0%',
            default => null,
        };
    }

    public function rows(): Collection
    {
        $s = $this->summary;
        $total = max((int) $s['total_transactions'], 1);

        $data = [
            ['Keterangan', 'Nilai'],
            ['Jumlah Transaksi', $this->integer($s['total_transactions'])],
            ['Jumlah Item', $this->integer($s['total_item_types'])],
            ['Total Kuantitas', $this->integer($s['total_quantity'])],
            ['Total Estimasi', $this->money($s['total_estimated'])],
            ['Total Resmi', $this->money($s['total_official'])],
            ['Rata-rata Nilai per Transaksi', $this->money($s['average_value'])],
            ['Penghematan (Estimasi - Resmi)', $this->money($s['saving_amount'])],
            ['Transaksi Selesai', $this->integer($s['completed_count'])],
            ['Transaksi Ditolak', $this->integer($s['rejected_count'])],
            // Persentase disimpan sebagai rasio 0–1 agar format 0.0% tampil benar
            ['Transaksi Selesai (%)', $total > 0 ? round($s['completed_count'] / $total, 4) : 0.0],
            ['Transaksi Ditolak (%)', $total > 0 ? round($s['rejected_count'] / $total, 4) : 0.0],
            ['Total Snapshot Terkunci', $this->integer($s['locked_count'])],
            ['Belum Ditetapkan Anak Perusahaan', $this->integer($s['unsubsidiaried_count'])],
        ];

        return collect($data);
    }
}
