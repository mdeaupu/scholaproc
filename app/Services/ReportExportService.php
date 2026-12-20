<?php

namespace App\Services;

use App\Exports\Reports\ProcurementBySchoolExport;
use App\Exports\Reports\ProcurementByStatusExport;
use App\Exports\Reports\ProcurementBySubsidiaryExport;
use App\Exports\Reports\ProcurementReportExport;
use App\Exports\Reports\ProcurementSummaryExport;
use App\Exports\Reports\ProcurementTransactionExport;
use App\Models\ProcurementRequest;
use App\Support\ReportFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Satu-satunya tempat yang menyusun data laporan, dipakai bersama oleh preview
 * Livewire, export PDF, dan export Excel. Filter dinormalisasi ReportFilter
 * sehingga angka di layar selalu sama dengan angka di file.
 */
class ReportExportService
{
    /**
     * Batas baris detail untuk PDF & Excel supaya file tidak membebani memori.
     */
    public const TRANSACTION_LIMIT = 5000;

    /**
     * Nama instansi untuk kop laporan.
     */
    public const INSTANSI = 'CV MEGA SETIA ABADI';

    /**
     * Judul laporan.
     */
    public const JUDUL_LAPORAN = 'Laporan Pengadaan Barang & Jasa';

    /**
     * Baris kop (1-4) + baris kosong (5), header tabel di baris 6.
     */
    public const BARIS_HEADER_TABEL = 6;

    /**
     * Jumlah baris kop sebelum header tabel.
     */
    public const JUMLAH_BARIS_KOP = 5;

    /**
     * Kumpulkan seluruh data laporan untuk satu set filter.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function collectData(array $filters, ?int $transactionLimit = null): array
    {
        $filters = ReportFilter::normalize($filters);

        $filters['status_labels'] = ProcurementRequest::statusLabels();
        $filters['school_name'] = $this->relationName('schools', $filters['school_id'] ?? null, 'name');
        $filters['subsidiary_name'] = $this->relationName('subsidiaries', $filters['subsidiary_id'] ?? null, 'name');
        $filters['funding_source_name'] = $this->relationName('funding_sources', $filters['funding_source_id'] ?? null, 'name');
        $filters['budget_year_name'] = $this->relationName('budget_years', $filters['budget_year_id'] ?? null, 'name');
        $filters['filter_description'] = ReportFilter::describe($filters);

        $summary = ProcurementRequest::reportSummary(ProcurementRequest::forReport($filters));

        $transactions = ProcurementRequest::reportTransactions(
            ProcurementRequest::forReport($filters),
            $transactionLimit ?? self::TRANSACTION_LIMIT
        );

        $displayed = $transactions->count();
        $total = (int) $summary['total_transactions'];

        return [
            'filters' => $filters,
            'period_label' => ReportFilter::periodLabel($filters),
            'filter_description' => $filters['filter_description'],
            'summary' => $summary,
            'by_school' => ProcurementRequest::reportBySchool(ProcurementRequest::forReport($filters)),
            'by_subsidiary' => ProcurementRequest::reportBySubsidiary(ProcurementRequest::forReport($filters)),
            'by_status' => ProcurementRequest::reportByStatus(ProcurementRequest::forReport($filters)),
            'transactions' => $transactions,
            'transactions_displayed' => $displayed,
            'transactions_truncated' => $displayed < $total,
            'generated_at' => now(),
            'generated_by' => Auth::user()?->name ?? '-',
        ];
    }

    /**
     * Kelima export sheet laporan dalam satu file .xlsx multitab.
     *
     * @return list<ProcurementReportExport>
     */
    public function exports(array $data): array
    {
        return [
            new ProcurementSummaryExport($data['summary']),
            new ProcurementTransactionExport($data['transactions'], (int) $data['summary']['total_transactions']),
            new ProcurementBySchoolExport($data['by_school']),
            new ProcurementBySubsidiaryExport($data['by_subsidiary']),
            new ProcurementByStatusExport($data['by_status']),
        ];
    }

    /**
     * Bangun workbook PhpSpreadsheet dengan styling lengkap, kop laporan,
     * print setup, dan formula grand total.
     *
     * @param  array<string, mixed>  $data
     * @param  string|null  $generatedBy  Nama pengguna yang mencetak (fallback ke data)
     * @return Spreadsheet
     */
    public function buildWorkbook(array $data, ?string $generatedBy = null): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $generatedBy = $generatedBy ?? $data['generated_by'] ?? '-';
        $generatedAt = $data['generated_at'] ?? now();
        $filterDescription = $data['filter_description'] ?? '-';
        $periodeLabel = $data['period_label'] ?? '-';

        foreach ($this->exports($data) as $index => $export) {
            $sheet = new Worksheet($spreadsheet, $export->sheetTitle());
            $spreadsheet->addSheet($sheet);

            $this->buildSheet(
                $sheet,
                $export,
                $periodeLabel,
                $filterDescription,
                $generatedAt,
                $generatedBy,
            );
        }

        // Set sheet pertama sebagai aktif
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  string|null  $generatedBy
     */
    public function exportExcel(array $filters, ?int $transactionLimit = null, ?string $generatedBy = null): StreamedResponse
    {
        $data = $this->collectData($filters, $transactionLimit);

        $spreadsheet = $this->buildWorkbook($data, $generatedBy);

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$this->filename('xlsx', $data['filters']).'"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportPdf(array $filters, ?int $transactionLimit = null): Response
    {
        $data = $this->collectData($filters, $transactionLimit);

        $pdf = Pdf::loadView('reports.pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download($this->filename('pdf', $data['filters']));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function filename(string $format, array $filters): string
    {
        $suffix = ReportFilter::filenameSuffix($filters);

        return 'Laporan-Pengadaan-'.$suffix.'-'.now()->format('Ymd-His').'.'.$format;
    }

    /**
     * Bangun satu worksheet dengan kop, header, data, styling, dan print setup.
     *
     * @param  array<string, mixed>  $filters
     */
    private function buildSheet(
        Worksheet $sheet,
        ProcurementReportExport $export,
        string $periodeLabel,
        string $filterDescription,
        \DateTimeInterface $generatedAt,
        string $generatedBy,
    ): void {
        $columns = $export->columns();
        $columnCount = count($columns);
        $lastCol = $this->columnLetter($columnCount);
        $lastColRef = $lastCol.$this::BARIS_HEADER_TABEL;

        // === Baris 1: Nama instansi ===
        $sheet->mergeCells('A1:'.$lastCol.'1');
        $cell = $sheet->getCell('A1');
        $cell->setValue(self::INSTANSI);
        $this->styleKopRow($sheet, 'A1:'.$lastCol.'1', 14, true);

        // === Baris 2: Judul laporan ===
        $sheet->mergeCells('A2:'.$lastCol.'2');
        $cell = $sheet->getCell('A2');
        $cell->setValue(self::JUDUL_LAPORAN.' — '.$export->sheetTitle());
        $this->styleKopRow($sheet, 'A2:'.$lastCol.'2', 12, true);

        // === Baris 3: Periode / filter ===
        $sheet->mergeCells('A3:'.$lastCol.'3');
        $cell = $sheet->getCell('A3');
        // filterDescription sudah mengandung "Periode: ..." dari ReportFilter::describe(),
        // jangan duplikasi "Periode:" lagi di sini.
        $cell->setValue($filterDescription);
        $this->styleKopRow($sheet, 'A3:'.$lastCol.'3', 10, false);

        // === Baris 4: Dicetak pada / oleh ===
        $sheet->mergeCells('A4:'.$lastCol.'4');
        $cell = $sheet->getCell('A4');
        $cell->setValue(
            'Dicetak pada: '.$generatedAt->format('d/m/Y H:i').' WIB · Dicetak oleh: '.$generatedBy,
        );
        $this->styleKopRow($sheet, 'A4:'.$lastCol.'4', 9, false);

        // === Baris 5: kosong ===
        $sheet->getRowDimension(5)->setRowHeight(6);

        // === Baris 6: Header tabel ===
        $headerRow = $this::BARIS_HEADER_TABEL;
        $hasAutoFilter = $export->sheetTitle() !== 'Ringkasan';
        foreach ($columns as $colIndex => $column) {
            $colLetter = $this->columnLetter($colIndex + 1);
            $cellRef = $colLetter.$headerRow;
            $cell = $sheet->getCell($cellRef);
            $cell->setValue($column['label']);
            $this->styleHeaderCell($sheet, $cellRef, $column, $hasAutoFilter);
            $sheet->getColumnDimension($colLetter)->setWidth($column['width']);
        }
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        // === Baris 7+: Data ===
        $dataStartRow = $headerRow + 1;
        $rows = $export->rows();

        // Skip header row (baris pertama dari rows() adalah label header)
        $dataRows = $rows->slice(1);

        $currentRow = $dataStartRow;
        foreach ($dataRows as $rowIndex => $rowData) {
            $maxLines = 1;
            foreach ($columns as $colIndex => $column) {
                $colLetter = $this->columnLetter($colIndex + 1);
                $cellRef = $colLetter.$currentRow;
                $value = $rowData[$colIndex] ?? null;
                $this->writeCell($sheet, $cellRef, $value, $column, $export->rowValueFormat($rowIndex));

                // Hitung tinggi baris berdasarkan wrapping teks terpanjang
                if ($column['wrap'] ?? false) {
                    $text = $value !== null ? (string) $value : '';
                    if ($text !== '' && $text !== '-') {
                        $colWidth = $column['width'] ?? 10;
                        $charsPerLine = max(8, (int) ($colWidth - 2));
                        $lines = (int) ceil(mb_strlen($text) / $charsPerLine);
                        // Hitung baris baru eksplisit (\n)
                        $explicitLines = substr_count($text, "\n") + 1;
                        $maxLines = max($maxLines, $lines, $explicitLines);
                    }
                }
            }
            $sheet->getRowDimension($currentRow)->setRowHeight(max(20, ($maxLines * 15) + 8));
            $currentRow++;
        }

        $lastDataRow = $currentRow - 1;

        // === Baris Grand Total (hanya sheet detail, bukan Ringkasan) ===
        $hasGrandTotal = $export->sheetTitle() !== 'Ringkasan' && $dataRows->count() > 0;
        if ($hasGrandTotal) {
            $this->writeGrandTotal($sheet, $export, $columns, $currentRow, $lastDataRow);
            $currentRow++;
        }

        // === Baris info truncation (jika ada) ===
        if ($export instanceof ProcurementTransactionExport && $export->isTruncated()) {
            $sheet->mergeCells('A'.$currentRow.':'.$lastCol.$currentRow);
            $cell = $sheet->getCell('A'.$currentRow);
            $cell->setValue($export->truncationNote());
            $sheet->getStyle('A'.$currentRow)->getFont()->setSize(9)->setItalic(true);
            $sheet->getStyle('A'.$currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getRowDimension($currentRow)->setRowHeight(16);
            $currentRow++;
        }

        // === Freeze pane di bawah header ===
        $sheet->freezePane('A'.($headerRow + 1));

        // === AutoFilter pada header (hanya sheet detail, bukan Ringkasan) ===
        if ($hasAutoFilter && $dataRows->count() > 0) {
            $sheet->setAutoFilter('A'.$headerRow.':'.$lastColRef);
        }

        // === Print setup ===
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.75);
        $sheet->getPageMargins()->setBottom(0.75);
        $sheet->getPageMargins()->setLeft(0.5);
        $sheet->getPageMargins()->setRight(0.5);
        $sheet->getPageMargins()->setHeader(0.3);
        $sheet->getPageMargins()->setFooter(0.3);

        // Repeat header rows saat mencetak ke halaman berikutnya
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);
    }

    /**
     * Styling baris kop (nama instansi, judul, periode, dicetak oleh).
     */
    private function styleKopRow(Worksheet $sheet, string $range, int $fontSize, bool $bold): void
    {
        $sheet->getStyle($range)->getFont()->setSize($fontSize)->setBold($bold);
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        if ($fontSize >= 12) {
            $sheet->getRowDimension($this->extractRow($range))->setRowHeight($fontSize + 6);
        }
    }

    /**
     * Styling sel header tabel.
     *
     * @param  bool  $hasAutoFilter  Jika true, jangan gunakan perataan RIGHT pada header
     *                               agar teks tidak terdorong ke bawah ikon panah filter.
     */
    private function styleHeaderCell(Worksheet $sheet, string $cellRef, array $column, bool $hasAutoFilter = false): void
    {
        $style = $sheet->getStyle($cellRef);
        $style->getFont()->setBold(true)->setSize(10)->setColor(new Color('1F2937'));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE5E7EB');
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('9CA3AF'));

        $align = $column['align'];
        if ($hasAutoFilter && $align === 'right') {
            $align = 'center';
        }

        $style->getAlignment()->setHorizontal($this->alignToPhpSpreadsheet($align))
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
    }

    /**
     * Tulis nilai ke sel sesuai tipe kolom, dengan format dan tipe data yang benar.
     *
     * @param  string|null  $formatOverride  numberFormat kode Excel untuk override per sel
     */
    private function writeCell(
        Worksheet $sheet,
        string $cellRef,
        mixed $value,
        array $column,
        ?string $formatOverride = null,
    ): void {
        $cell = $sheet->getCell($cellRef);
        $style = $cell->getStyle();
        $align = $this->alignToPhpSpreadsheet($column['align']);
        $style->getAlignment()
            ->setHorizontal($align)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText($column['wrap'] ?? false);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('D1D5DB'));

        $type = $column['type'];

        if ($type === 'date' && $value instanceof Carbon) {
            $cell->setValueExplicit(Date::PHPToExcel($value), DataType::TYPE_NUMERIC);
            $style->getNumberFormat()->setFormatCode($formatOverride ?? 'dd/mm/yyyy');
            return;
        }

        if ($type === 'money' && is_numeric($value)) {
            $cell->setValueExplicit((float) $value, DataType::TYPE_NUMERIC);
            $style->getNumberFormat()->setFormatCode($formatOverride ?? '"Rp "#,##0');
            return;
        }

        if ($type === 'integer' && is_numeric($value)) {
            $cell->setValueExplicit((int) $value, DataType::TYPE_NUMERIC);
            $style->getNumberFormat()->setFormatCode($formatOverride ?? '#,##0');
            return;
        }

        if ($type === 'percent' && is_numeric($value)) {
            // Jika formatOverride disediakan (Ringkasan), nilai sudah berupa rasio 0–1.
            // Jika tidak (Per Status), nilai berupa skala 0–100, bagi 100.
            $numericValue = $formatOverride !== null ? (float) $value : ((float) $value / 100.0);
            $cell->setValueExplicit($numericValue, DataType::TYPE_NUMERIC);
            $style->getNumberFormat()->setFormatCode($formatOverride ?? '0.0%');
            return;
        }

        if ($type === 'string') {
            $cell->setValueExplicit($value ?? '', DataType::TYPE_STRING);
            $style->getNumberFormat()->setFormatCode($formatOverride ?? '@');
            return;
        }

        // text_wrap dan fallback
        $cell->setValueExplicit($value ?? '', DataType::TYPE_STRING);
    }

    /**
     * Tulis baris grand total dengan formula SUM untuk kolom numerik.
     */
    private function writeGrandTotal(
        Worksheet $sheet,
        ProcurementReportExport $export,
        array $columns,
        int $totalRow,
        int $lastDataRow,
    ): void {
        $sheet->getStyle('A'.$totalRow.':'.$this->columnLetter(count($columns)).$totalRow)
            ->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('A'.$totalRow.':'.$this->columnLetter(count($columns)).$totalRow)
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9E2F3');
        $sheet->getStyle('A'.$totalRow.':'.$this->columnLetter(count($columns)).$totalRow)
            ->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->setColor(new Color('1F2937'));
        $sheet->getStyle('A'.$totalRow.':'.$this->columnLetter(count($columns)).$totalRow)
            ->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->setColor(new Color('1F2937'));
        $sheet->getRowDimension($totalRow)->setRowHeight(20);

        $firstDataRow = $this::BARIS_HEADER_TABEL + 1;
        $labelCol = $columns[0]['key'];
        $isTruncated = $export instanceof ProcurementTransactionExport && $export->isTruncated();

        foreach ($columns as $colIndex => $column) {
            $colLetter = $this->columnLetter($colIndex + 1);
            $cellRef = $colLetter.$totalRow;
            $style = $sheet->getStyle($cellRef);
            $style->getAlignment()
                ->setHorizontal($this->alignToPhpSpreadsheet($column['align']))
                ->setVertical(Alignment::VERTICAL_CENTER);

            if ($colIndex === 0) {
                $label = $isTruncated ? 'TOTAL BARIS DITAMPILKAN' : 'TOTAL';
                $sheet->getCell($cellRef)->setValueExplicit($label, DataType::TYPE_STRING);
                continue;
            }

            $type = $column['type'];
            if (in_array($type, ['money', 'integer'], true)) {
                $range = $colLetter.$firstDataRow.':'.$colLetter.$lastDataRow;
                $sheet->getCell($cellRef)->setValue('=SUM('.$range.')');
                $style->getNumberFormat()->setFormatCode(
                    $type === 'money' ? '"Rp "#,##0' : '#,##0',
                );
            } elseif ($type === 'percent') {
                $range = $colLetter.$firstDataRow.':'.$colLetter.$lastDataRow;
                $count = $lastDataRow - $firstDataRow + 1;
                $sheet->getCell($cellRef)->setValue('=IF('.$count.'=0,0,AVERAGE('.$range.'))');
                $style->getNumberFormat()->setFormatCode('0.0%');
            } else {
                // Kolom non-numerik dikosongkan (tidak diisi "-")
                $sheet->getCell($cellRef)->setValueExplicit('', DataType::TYPE_STRING);
            }
        }
    }

    /**
     * Konversi indeks kolom (1-based) menjadi huruf kolom Excel (A, B, ..., Z, AA, ...).
     */
    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)).$letter;
            $index = (int) ($index / 26);
        }

        return $letter;
    }

    /**
     * Ekstrak nomor baris dari range seperti "A1:J1" atau "A1".
     */
    private function extractRow(string $range): int
    {
        preg_match('/(\d+)/', $range, $matches);

        return (int) ($matches[1] ?? 1);
    }

    /**
     * Map perataan kolom ke konstanta PhpSpreadsheet.
     */
    private function alignToPhpSpreadsheet(string $align): string
    {
        return match ($align) {
            'right' => Alignment::HORIZONTAL_RIGHT,
            'center' => Alignment::HORIZONTAL_CENTER,
            default => Alignment::HORIZONTAL_LEFT,
        };
    }

    private function relationName(string $table, mixed $id, string $column): ?string
    {
        if (! is_numeric($id) || (int) $id <= 0) {
            return null;
        }

        return DB::table($table)->where('id', (int) $id)->value($column);
    }
}
