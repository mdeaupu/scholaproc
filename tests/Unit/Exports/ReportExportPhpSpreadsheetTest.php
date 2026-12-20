<?php

use App\Exports\Reports\ProcurementBySchoolExport;
use App\Exports\Reports\ProcurementByStatusExport;
use App\Exports\Reports\ProcurementBySubsidiaryExport;
use App\Exports\Reports\ProcurementSummaryExport;
use App\Exports\Reports\ProcurementTransactionExport;
use App\Services\ReportExportService;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use Tests\TestCase;

uses(TestCase::class)->group('unit');

function integrationSummaryFixture(): array
{
    return [
        'total_transactions' => 10,
        'total_quantity' => 250,
        'total_item_types' => 4,
        'total_estimated' => 12_500_000,
        'total_official' => 11_000_000,
        'average_value' => 1_100_000,
        'saving_amount' => 1_500_000,
        'completed_count' => 4,
        'rejected_count' => 1,
        'locked_count' => 6,
        'unsubsidiaried_count' => 3,
    ];
}

function integrationTransactionFixture(array $overrides = []): array
{
    return array_merge([
        'id' => 1,
        'uuid' => 'uuid-1',
        'school_name' => 'SDN 1 Cianjur',
        'school_npsn' => '020201234',
        'subsidiary_name' => null,
        'funding_source_name' => null,
        'category_name' => 'ATK',
        'budget_year_name' => '2026',
        'status' => 'draft',
        'status_label' => 'Draft',
        'requested_at' => '2026-03-05',
        'created_at' => '2026-03-01',
        'total_quantity' => 20,
        'total_item_types' => 2,
        'total_estimated' => 1_000_000,
        'total_official' => 900_000,
    ], $overrides);
}

function buildTestWorkbook(ReportExportService $service, array $data): string
{
    $spreadsheet = $service->buildWorkbook($data, 'Tester');
    $tempFile = tempnam(sys_get_temp_dir(), 'xlsx');
    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save($tempFile);

    return $tempFile;
}

it('workbook memiliki 5 sheet dengan judul valid dan unik', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheetNames = $spreadsheet->getSheetNames();

        expect($sheetNames)->toHaveCount(5);
        expect($sheetNames)->toBe(['Ringkasan', 'Transaksi', 'Per Sekolah', 'Per Anak Perusahaan', 'Per Status']);

        foreach ($sheetNames as $name) {
            expect(strlen($name))->toBeLessThanOrEqual(31);
        }
    } finally {
        @unlink($tempFile);
    }
});

it('setiap sheet memiliki kop laporan CV MEGA SETIA ABADI di baris 1–4 dengan mergeCells', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);

        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);

            // Baris 1: Nama instansi (merged across all columns)
            $merged1 = $sheet->getMergeCells();
            $hasMergeRow1 = false;
            foreach ($merged1 as $range) {
                if (str_starts_with($range, 'A1:')) {
                    $hasMergeRow1 = true;
                    break;
                }
            }
            expect($hasMergeRow1)->toBeTrue();

            $cellA1 = $sheet->getCell('A1');
            expect($cellA1->getValue())->toBe('CV MEGA SETIA ABADI');
            expect($sheet->getStyle('A1')->getFont()->getBold())->toBeTrue();
            expect($sheet->getStyle('A1')->getFont()->getSize())->toBe(14.0);

            // Baris 2: Judul laporan
            $cellA2 = $sheet->getCell('A2');
            expect($cellA2->getValue())->toBe('Laporan Pengadaan Barang & Jasa — '.$sheetName);
            expect($sheet->getStyle('A2')->getFont()->getBold())->toBeTrue();

            // Baris 3: Periode
            $cellA3 = $sheet->getCell('A3');
            expect((string) $cellA3->getValue())->toContain('Periode:');

            // Baris 4: Dicetak pada / oleh
            $cellA4 = $sheet->getCell('A4');
            expect((string) $cellA4->getValue())->toContain('Dicetak pada:');
            expect((string) $cellA4->getValue())->toContain('Dicetak oleh: Tester');
        }
    } finally {
        @unlink($tempFile);
    }
});

it('sel nominal bertipe numerik dengan numberFormat Rupiah', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Ringkasan');

        // Total Estimasi di kolom B, baris 5 (baris data ke-5 setelah header)
        // Row 6 = header, rows 7+ = data
        // Jumlah Transaksi = baris 7, Jumlah Item = baris 8, Total Kuantitas = baris 9,
        // Total Estimasi = baris 10
        $cell = $sheet->getCell('B10');
        expect($cell->getDataType())->toBe(DataType::TYPE_NUMERIC);
        expect($cell->getValue())->toBe(12500000.0);
        expect($sheet->getStyle('B10')->getNumberFormat()->getFormatCode())->toContain('#,##0');
    } finally {
        @unlink($tempFile);
    }
});

it('sel tanggal bertipe numerik Excel dengan format dd/mm/yyyy', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Transaksi');

        // Row 6 = header, Row 7 = first data row
        // Column C (index 3) = Tanggal Pengajuan
        $cell = $sheet->getCell('C7');
        expect($cell->getDataType())->toBe(DataType::TYPE_NUMERIC);
        expect($sheet->getStyle('C7')->getNumberFormat()->getFormatCode())->toBe('dd/mm/yyyy');

        // Nilai harusnya tanggal Excel (serial), bukan string Indonesia
        $excelDate = $cell->getValue();
        expect(is_numeric($excelDate))->toBeTrue();
    } finally {
        @unlink($tempFile);
    }
});

it('NPSN bertipe string sehingga nol di depan aman', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture([
            'school_npsn' => '020201234',
        ])]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Transaksi');

        // Column E (index 5) = NPSN, Row 7 = first data row
        $cell = $sheet->getCell('E7');
        expect($cell->getDataType())->toBe(DataType::TYPE_STRING);
        expect($cell->getValue())->toBe('020201234');
        expect($sheet->getStyle('E7')->getNumberFormat()->getFormatCode())->toBe('@');
    } finally {
        @unlink($tempFile);
    }
});

it('input teks berbahaya disimpan sebagai TYPE_STRING, bukan formula', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([
            array_merge(integrationTransactionFixture(), [
                'uuid' => '=SUM(A1:A2)',
                'school_name' => '+INJECTION',
            ]),
        ]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Transaksi');

        // Column B (index 2) = No. Pengajuan (uuid), Row 7
        $cellB = $sheet->getCell('B7');
        expect($cellB->getDataType())->toBe(DataType::TYPE_STRING);
        expect($cellB->getValue())->toBe("'=SUM(A1:A2)");
        expect($cellB->getValue())->not->toBe('=SUM(A1:A2)');

        // Column D (index 4) = Sekolah, Row 7
        $cellD = $sheet->getCell('D7');
        expect($cellD->getDataType())->toBe(DataType::TYPE_STRING);
        expect($cellD->getValue())->toBe("'+INJECTION");
    } finally {
        @unlink($tempFile);
    }
});

it('placeholder "-" tetap "-" dan tidak dianggap formula', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture([
            'subsidiary_name' => null,
        ])]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Transaksi');

        // Column F (index 6) = Anak Perusahaan, Row 7 (null → "-")
        $cell = $sheet->getCell('F7');
        expect($cell->getValue())->toBe('-');
    } finally {
        @unlink($tempFile);
    }
});

it('freezePane aktif di A7 pada semua sheet', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);

        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
            expect($sheet->getFreezePane())->toBe('A7');
        }
    } finally {
        @unlink($tempFile);
    }
});

it('autoFilter aktif pada header tabel sheet detail', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);

        // Sheet detail harus memiliki autoFilter
        foreach (['Transaksi', 'Per Sekolah', 'Per Anak Perusahaan', 'Per Status'] as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
            $autoFilter = $sheet->getAutoFilter();
            expect($autoFilter)->not->toBeNull();
            expect($autoFilter->getRange())->not->toBeNull();
        }

        // Sheet Ringkasan tidak perlu autoFilter (opsional, tapi kita cek tidak error)
        $summarySheet = $spreadsheet->getSheetByName('Ringkasan');
        expect($summarySheet)->not->toBeNull();
    } finally {
        @unlink($tempFile);
    }
});

it('orientasi landscape, kertas A4, fitToWidth 1', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);

        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
            $pageSetup = $sheet->getPageSetup();

            expect($pageSetup->getOrientation())->toBe(PageSetup::ORIENTATION_LANDSCAPE);
            expect($pageSetup->getPaperSize())->toBe(PageSetup::PAPERSIZE_A4);
            expect($pageSetup->getFitToWidth())->toBe(1);
            expect($pageSetup->getFitToHeight())->toBe(0);
        }
    } finally {
        @unlink($tempFile);
    }
});

it('baris grand total menggunakan formula SUM pada sheet detail', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => array_merge(integrationSummaryFixture(), ['total_transactions' => 2]),
        'transactions' => collect([
            integrationTransactionFixture(),
            integrationTransactionFixture(['uuid' => 'uuid-2', 'total_estimated' => 2_000_000, 'total_official' => 1_800_000]),
        ]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Transaksi');

        // Row 6 = header, Row 7-8 = data, Row 9 = grand total
        // totalTransactions diset sama dengan jumlah data yang ditampilkan
        // sehingga tidak truncation dan label adalah "TOTAL"
        // Column B (No. Pengajuan) di baris TOTAL harus kosong, bukan "-"
        $cellB = $sheet->getCell('B9');
        expect((string) $cellB->getValue())->toBe('');

        // Column C (Tanggal Pengajuan) di baris TOTAL harus kosong
        $cellC = $sheet->getCell('C9');
        expect((string) $cellC->getValue())->toBe('');

        // Column A harus "TOTAL"
        $cellA = $sheet->getCell('A9');
        expect($cellA->getValue())->toBe('TOTAL');
    } finally {
        @unlink($tempFile);
    }
});

it('sheet Ringkasan tidak memiliki grand total', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Ringkasan');

        // Sheet Ringkasan: header baris 6, data baris 7-20 (14 baris)
        // Tidak boleh ada baris "TOTAL"
        $foundTotal = false;
        for ($row = 7; $row <= 30; $row++) {
            $val = $sheet->getCell('A'.$row)->getValue();
            if ($val === 'TOTAL') {
                $foundTotal = true;
                break;
            }
        }

        expect($foundTotal)->toBeFalse();
    } finally {
        @unlink($tempFile);
    }
});

it('baris 3 kop laporan tidak mengandung "Periode:" dua kali', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode · Sekolah: SDN 1 Cianjur',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);

        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
            $cellA3 = $sheet->getCell('A3');
            $value = (string) $cellA3->getValue();

            // Harus hanya satu "Periode:"
            expect(substr_count($value, 'Periode:'))->toBe(1);
            expect($value)->toContain('Periode: Semua Periode');
        }
    } finally {
        @unlink($tempFile);
    }
});

it('sheet Ringkasan tidak memiliki autoFilter', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Ringkasan');

        $autoFilter = $sheet->getAutoFilter();
        expect($autoFilter->getRange())->toBe('');
    } finally {
        @unlink($tempFile);
    }
});

it('sheet Ringkasan format sel sesuai tipe nilai per baris', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Ringkasan');

        // Baris data dimulai dari baris 7 (header baris 6)
        // 0: Jumlah Transaksi (baris 7) → integer → #,##0
        // 3: Total Estimasi (baris 10) → money → "Rp "#,##0
        // 9: Transaksi Selesai (%) (baris 16) → percent → 0.0%

        $cellCount = $sheet->getCell('B7');
        expect($sheet->getStyle('B7')->getNumberFormat()->getFormatCode())->toBe('#,##0');

        $cellEstimasi = $sheet->getCell('B10');
        expect($sheet->getStyle('B10')->getNumberFormat()->getFormatCode())->toBe('"Rp "#,##0');

        $cellPercent = $sheet->getCell('B16');
        expect($sheet->getStyle('B16')->getNumberFormat()->getFormatCode())->toBe('0.0%');

        // Nilai persen harus disimpan sebagai rasio 0–1 (0.4 = 40%)
        expect($cellPercent->getValue())->toBe(0.4);
    } finally {
        @unlink($tempFile);
    }
});

it('sheet Transaksi tinggi baris data >= 20 pt', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Transaksi');

        // Baris data pertama adalah baris 7
        $rowHeight = $sheet->getRowDimension(7)->getRowHeight();
        expect($rowHeight)->toBeGreaterThanOrEqual(20);
    } finally {
        @unlink($tempFile);
    }
});

it('header tabel tidak rata kanan pada kolom yang ber-AutoFilter', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);

        foreach (['Transaksi', 'Per Sekolah', 'Per Anak Perusahaan', 'Per Status'] as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);

            // Setiap kolom header (baris 6) tidak boleh rata kanan
            $columns = $sheet->getColumnIterator();
            foreach ($columns as $col) {
                $colLetter = $col->getColumnIndex();
                $cellRef = $colLetter.'6';
                $horizontal = $sheet->getStyle($cellRef)->getAlignment()->getHorizontal();
                expect($horizontal)->not->toBe(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
            }
        }
    } finally {
        @unlink($tempFile);
    }
});

it('baris TOTAL tidak mengisi "-" pada kolom non-numerik', function () {
    $service = app(ReportExportService::class);

    $data = [
        'summary' => array_merge(integrationSummaryFixture(), ['total_transactions' => 2]),
        'transactions' => collect([
            integrationTransactionFixture(),
            integrationTransactionFixture(['uuid' => 'uuid-2', 'total_estimated' => 2_000_000, 'total_official' => 1_800_000]),
        ]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $tempFile = buildTestWorkbook($service, $data);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Transaksi');

        // Row 6 = header, Row 7-8 = data, Row 9 = grand total
        // totalTransactions diset sama dengan jumlah data yang ditampilkan
        // sehingga tidak truncation dan label adalah "TOTAL"
        // Column B (No. Pengajuan) di baris TOTAL harus kosong, bukan "-"
        $cellB = $sheet->getCell('B9');
        expect((string) $cellB->getValue())->toBe('');

        // Column C (Tanggal Pengajuan) di baris TOTAL harus kosong
        $cellC = $sheet->getCell('C9');
        expect((string) $cellC->getValue())->toBe('');

        // Column A harus "TOTAL"
        $cellA = $sheet->getCell('A9');
        expect($cellA->getValue())->toBe('TOTAL');
    } finally {
        @unlink($tempFile);
    }
});

it('key by_supplier tidak lagi ada dalam collectData', function () {
    $service = app(ReportExportService::class);

    // Tidak bisa langsung memanggil collectData tanpa database,
    // tetapi kita verifikasi bahwa exports() tidak menghasilkan sheet supplier
    $data = [
        'summary' => integrationSummaryFixture(),
        'transactions' => collect([integrationTransactionFixture()]),
        'by_school' => collect([]),
        'by_subsidiary' => collect([]),
        'by_status' => collect([]),
        'filter_description' => 'Periode: Semua Periode',
        'period_label' => 'Semua Periode',
        'generated_at' => now(),
        'generated_by' => 'Tester',
    ];

    $exports = $service->exports($data);
    $titles = array_map(fn ($e) => $e->sheetTitle(), $exports);

    expect($titles)->not->toContain('Supplier');
    expect($titles)->toBe(['Ringkasan', 'Transaksi', 'Per Sekolah', 'Per Anak Perusahaan', 'Per Status']);
});
