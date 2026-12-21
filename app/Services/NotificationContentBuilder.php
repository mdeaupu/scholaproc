<?php

namespace App\Services;

use App\Models\ProcurementNegotiation;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\User;
use Illuminate\Support\Carbon;

class NotificationContentBuilder
{
    private static function formatDateId(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            $displayTz = config('report.timezone', 'Asia/Jakarta');
            $storageTz = config('app.timezone', 'UTC');

            $carbon = match (true) {
                $value instanceof Carbon => $value,
                $value instanceof \DateTimeInterface => Carbon::instance($value),
                is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) => Carbon::parse($value, $displayTz),
                default => Carbon::parse($value, $storageTz),
            };

            return $carbon->setTimezone($displayTz)->locale('id')->translatedFormat('j F Y');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function formatItemName(string $name): string
    {
        if ($name === '') {
            return $name;
        }

        if (mb_strtoupper($name) === $name && mb_strlen($name) > 1) {
            return $name;
        }

        $first = mb_substr($name, 0, 1);
        $rest = mb_substr($name, 1);

        return mb_strtoupper($first).mb_strtolower($rest);
    }

    private static function formatItemWithUnit(string $name, int $quantity, ?object $unit = null): string
    {
        $label = self::formatItemName($name);

        if ($unit !== null && filled($unit->name ?? null)) {
            return "{$label} — {$quantity} {$unit->name}";
        }

        return "{$label} — {$quantity}";
    }

    private static function formatRupiah(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    public static function buildSubmitted(ProcurementRequest $request): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $categoryName = $request->packageCategory->name ?? '-';
        $itemCount = $request->items()->count();

        return "Pengajuan pengadaan baru telah diajukan.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Kategori: {$categoryName}\n"
            ."Total item: {$itemCount}\n\n"
            .'Silakan verifikasi pengajuan ini.';
    }

    public static function buildVerified(ProcurementRequest $request): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $categoryName = $request->packageCategory->name ?? '-';

        return "Pengajuan pengadaan telah diverifikasi oleh Admin.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Kategori: {$categoryName}\n\n"
            .'Admin Pusat akan menetapkan Anak Perusahaan untuk proses penawaran.';
    }

    public static function buildRejected(ProcurementRequest $request, string $reason): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $categoryName = $request->packageCategory->name ?? '-';

        return "Pengajuan pengadaan DITOLAK.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Kategori: {$categoryName}\n"
            ."Alasan: {$reason}\n\n"
            .'Silakan perbaiki pengajuan dan submit ulang.';
    }

    public static function buildNeedsRevision(ProcurementRequest $request, string $reason): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $categoryName = $request->packageCategory->name ?? '-';

        return "Pengajuan pengadaan perlu REVISI.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Kategori: {$categoryName}\n"
            ."Alasan: {$reason}\n\n"
            .'Silakan perbaiki dan ajukan kembali.';
    }

    public static function buildSubsidiaryAssigned(ProcurementRequest $request): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $subsidiaryName = $request->subsidiary?->name ?? 'Anak Perusahaan';
        $categoryName = $request->packageCategory->name ?? '-';

        return "Anak Perusahaan telah ditunjuk untuk pengadaan.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Anak Perusahaan: {$subsidiaryName}\n"
            ."Kategori: {$categoryName}\n\n"
            .'Negosiasi harga dapat dimulai.';
    }

    public static function buildNegotiationStarted(ProcurementRequest $request): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $subsidiaryName = $request->subsidiary?->name ?? 'Anak Perusahaan';

        return "Negosiasi harga telah dimulai.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Anak Perusahaan: {$subsidiaryName}\n\n"
            .'Tawaran harga dapat diajukan oleh pihak yang berwenang.';
    }

    public static function buildNegotiationOffer(
        ProcurementRequest $request,
        ProcurementRequestItem $item,
        ProcurementNegotiation $negotiation
    ): string {
        $itemName = $item->item_name;
        $price = number_format($item->official_price ?? $negotiation->offered_price, 0, ',', '.');
        $round = $negotiation->round_number;
        $notes = $negotiation->notes ?: '-';

        return "Tawaran harga baru untuk item pengadaan.\n\n"
            ."Item: {$itemName}\n"
            ."Harga yang ditawarkan: Rp {$price}\n"
            ."Putaran: {$round}\n"
            ."Catatan: {$notes}\n\n"
            .'Silakan tinjau tawaran ini.';
    }

    public static function buildNegotiationDecided(
        ProcurementRequest $request,
        ProcurementRequestItem $item,
        ProcurementNegotiation $negotiation,
        string $action
    ): string {
        $itemName = $item->item_name;
        $price = number_format($negotiation->offered_price, 0, ',', '.');
        $statusText = $action === 'accepted' ? 'DITERIMA' : 'DITOLAK';

        $message = "Keputusan negosiasi harga.\n\n"
            ."Item: {$itemName}\n"
            ."Harga: Rp {$price}\n"
            ."Status: {$statusText}\n";

        if ($action === 'accepted') {
            $message .= "\nHarga resmi untuk item ini telah ditetapkan.";
        } else {
            $reason = $negotiation->notes ?: 'Tidak ada alasan spesifik';
            $message .= "Alasan: {$reason}\n";
        }

        return $message;
    }

    public static function buildItemsPrepared(ProcurementRequest $request): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $subsidiaryName = $request->subsidiary?->name ?? 'Anak Perusahaan';
        $itemCount = $request->items()->count();

        return "Barang pengadaan telah disiapkan oleh Anak Perusahaan.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Anak Perusahaan: {$subsidiaryName}\n"
            ."Total item: {$itemCount}\n\n"
            .'Barang siap untuk dikirim.';
    }

    public static function buildReceiptVerified(ProcurementRequest $request, array $context = []): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $status = $context['status'] ?? $request->status;
        $hasIssues = $context['has_issues'] ?? false;
        $isFullyReceived = $context['is_fully_received'] ?? false;

        $statusLabels = [
            ProcurementRequest::STATUS_RECEIVED => 'DITERIMA LENGKAP',
            ProcurementRequest::STATUS_PARTIALLY_RECEIVED => 'DITERIMA SEBAGIAN',
            ProcurementRequest::STATUS_DISPUTED => 'DISPUTED (ADA KENDALA)',
        ];

        $statusText = $statusLabels[$status] ?? $status;

        return "Penerimaan barang telah diverifikasi.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Hasil Verifikasi: {$statusText}\n\n"
            .($hasIssues ? 'Ada kendala yang perlu diselesaikan.' : 'Semua barang diterima dengan baik.')
            ."\nSilakan lanjutkan proses administrasi.";
    }

    public static function buildCompleted(ProcurementRequest $request): string
    {
        $request->loadMissing(['school', 'subsidiary', 'invoice.payment']);

        $schoolName = $request->school->name ?? 'Sekolah';
        $poNumber = $request->documents()
            ->where('document_type', 'purchase_order')
            ->whereNotNull('issued_at')
            ->latest('version')
            ->first()?->document_number ?? '-';
        $categoryName = $request->packageCategory->name ?? '-';
        $grandTotal = $request->grand_total ? number_format($request->grand_total, 0, ',', '.') : '-';
        $subsidiaryName = $request->subsidiary?->name ?? null;
        $invoiceNumber = $request->invoice?->invoice_number ?? null;
        $paymentConfirmedAt = $request->invoice?->payment?->confirmed_at ?? null;
        $paidAtFormatted = self::formatDateId($paymentConfirmedAt);
        $link = route('procurement.show', ['procurementRequest' => $request->id]);

        $subsidiaryLine = $subsidiaryName ? "\n*Penyedia:* {$subsidiaryName}" : '';
        $invoiceLine = $invoiceNumber ? "\n*No. Invoice:* {$invoiceNumber}" : '';
        $paidAtLine = $paidAtFormatted ? "\n*Tanggal Lunas:* {$paidAtFormatted}" : '';

        return "*PEMBERITAHUAN PENGADAAN SELESAI*\n"
            .'CV Mega Setia Abadi'
            ."\n\n"
            ."Yth. *{$schoolName}*,\n"
            .'Proses pengadaan berikut telah selesai seluruhnya:'
            ."\n\n"
            ."*Kode Pengadaan:* {$poNumber}"
            ."\n*Keperluan:* {$categoryName}"
            .$subsidiaryLine
            .$invoiceLine
            ."\n*Total Transaksi:* Rp {$grandTotal}"
            .$paidAtLine
            ."\n*Status:* Selesai"
            ."\n\n"
            .'Pengiriman, verifikasi penerimaan, dan administrasi telah tuntas. Seluruh arsip dokumen pengadaan dapat dilihat maupun diunduh melalui tautan berikut:'
            ."\n{$link}"
            ."\n\n"
            .'Terima kasih atas kepercayaan dan kerja samanya.'
            ."\n"
            .'_Pesan otomatis sistem Scholaproc — CV Mega Setia Abadi_';
    }

    public static function buildSchoolReminderDigest(array $notifications): string
    {
        if (empty($notifications)) {
            return 'Tidak ada pengingat pengadaan untuk hari ini.';
        }

        $lines = ['PENGINGAT PENGADAAN', '', 'Berikut daftar pengadaan yang belum ditindaklanjuti lebih dari 24 jam:', ''];

        foreach ($notifications as $i => $n) {
            $pr = $n['procurementRequest'];
            $reference = '#'.$pr->id;
            $poNumber = $pr->documents()
                ->where('document_type', 'purchase_order')
                ->whereNotNull('issued_at')
                ->latest('version')
                ->first()?->document_number ?? '-';
            $categoryName = $pr->packageCategory->name ?? '-';
            $hours = $n['hours_overdue'] ?? 0;

            $actionLabel = match ($n['event_type']) {
                'needs_revision' => 'Menunggu revisi pengajuan dari sekolah',
                'negotiation_started' => 'Negosiasi harga dimulai — tawaran menunggu tanggapan',
                'negotiation_offer' => 'Tawaran harga menunggu persetujuan atau penawaran balik',
                'price_agreed' => 'Harga disepakati — silakan terbitkan Surat Pesanan (PO)',
                'delivery_recorded' => 'Barang sudah dikirim — mohon konfirmasi penerimaan',
                default => 'Menunggu tindak lanjut sekolah',
            };

            $lines[] = "{$i}. {$reference} — {$categoryName}";
            $lines[] = "   Kode: {$poNumber} | Tertunda: {$hours} jam";
            $lines[] = "   Tindakan: {$actionLabel}";
            $lines[] = '   '.route('procurement.show', ['procurementRequest' => $pr->id]);
            $lines[] = '';
        }

        $lines[] = 'Segera lanjutkan melalui sistem pengadaan.';

        return implode("\n", $lines);
    }

    public static function buildDocumentGenerated(ProcurementRequest $request): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $categoryName = $request->packageCategory->name ?? '-';
        $documentCount = $request->documents()->active()->count();

        return "Dokumen pengadaan telah tersedia untuk diunduh.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Kategori: {$categoryName}\n"
            ."Total dokumen: {$documentCount}\n\n"
            .'Silakan unduh melalui sistem pengadaan.';
    }

    public static function buildPaymentRecorded(
        ProcurementRequest $request,
        float $amount,
        string $method,
        string $reference,
        string $paidAt
    ): string {
        $schoolName = $request->school->name ?? 'Sekolah';
        $formattedAmount = number_format($amount, 0, ',', '.');

        return "Pembayaran pengadaan telah dicatat.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Jumlah: Rp {$formattedAmount}\n"
            ."Metode: {$method}\n"
            ."Referensi: {$reference}\n"
            ."Tanggal: ".(self::formatDateId($paidAt) ?? '-')."\n\n"
            .'Pembayaran menunggu konfirmasi dari Admin Pusat.';
    }

    public static function buildPaymentConfirmed(
        ProcurementRequest $request,
        float $amount,
        ?string $receiptNumber = null
    ): string {
        $schoolName = $request->school->name ?? 'Sekolah';
        $formattedAmount = number_format($amount, 0, ',', '.');
        $receiptLine = $receiptNumber ? "\nNomor Kuitansi: {$receiptNumber}" : '';

        return "Pembayaran pengadaan telah dikonfirmasi.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Jumlah: Rp {$formattedAmount}{$receiptLine}\n\n"
            .'Kuitansi pembayaran telah tersedia untuk diunduh.';
    }

    public static function buildProcessingStarted(ProcurementRequest $request): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $categoryName = $request->packageCategory->name ?? '-';
        $subsidiaryName = $request->subsidiary->name ?? 'Anak Perusahaan';
        $poNumber = $request->documents()
            ->where('document_type', 'purchase_order')
            ->whereNotNull('issued_at')
            ->latest('version')
            ->first()?->document_number ?? '-';

        return "Pemrosesan pengadaan telah dimulai.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Kategori: {$categoryName}\n"
            ."Anak Perusahaan: {$subsidiaryName}\n"
            ."Surat Pesanan: {$poNumber}\n\n"
            .'Anak Perusahaan akan menyiapkan barang sesuai pesanan.';
    }

    public static function buildDeliveryRecorded(ProcurementRequest $request, array $context): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $poNumber = $request->documents()
            ->where('document_type', 'purchase_order')
            ->whereNotNull('issued_at')
            ->latest('version')
            ->first()?->document_number ?? '-';
        $categoryName = $request->packageCategory->name ?? '-';
        $deliveredAt = self::formatDateId($context['delivered_at'] ?? '-');
        $notes = $context['notes'] ?? null;
        $subsidiaryName = $request->subsidiary?->name ?? null;
        $link = route('procurement.show', ['procurementRequest' => $request->id]);

        $items = $request->items()->with('unit')->get();
        $itemLines = [];
        foreach ($items as $item) {
            $itemLines[] = '• '.self::formatItemWithUnit(
                $item->item_name,
                (int) $item->quantity,
                $item->unit
            );
        }
        $itemList = $itemLines ? implode("\n", $itemLines) : '';

        $subsidiaryLine = $subsidiaryName ? "\n*Penyedia:* {$subsidiaryName}" : '';
        $notesLine = $notes ? "\n*Catatan:* {$notes}" : '';

        return "*PEMBERITAHUAN PENGIRIMAN BARANG*\n"
            .'CV Mega Setia Abadi'
            ."\n\n"
            ."Yth. *{$schoolName}*,\n"
            .'Pesanan pengadaan Anda sedang dalam proses pengiriman dengan rincian berikut:'
            ."\n\n"
            ."*Kode Pengadaan:* {$poNumber}"
            ."\n*Keperluan:* {$categoryName}"
            .$subsidiaryLine
            ."\n*Tanggal Kirim:* ".($deliveredAt ?? '-')
            .($itemList ? "\n\n*Daftar Barang*\n".$itemList : '')
            .$notesLine
            ."\n\n"
            ."*Tindak Lanjut*\n"
            .'Mohon menyiapkan penerimaan barang di lokasi. Setelah barang diperiksa, silakan lakukan konfirmasi penerimaan melalui sistem Scholaproc pada tautan berikut:'
            ."\n{$link}"
            ."\n\n"
            .'Terima kasih atas kerja samanya.'
            ."\n"
            .'_Pesan otomatis sistem Scholaproc — CV Mega Setia Abadi_';
    }

    public static function buildReceiptRecorded(ProcurementRequest $request, array $context): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $receivedAt = self::formatDateId($context['received_at'] ?? '-');
        $hasIssues = $context['has_issues'] ?? false;
        $isPartial = $context['is_partial'] ?? false;

        $statusText = $hasIssues ? 'ADA KENDALA' : ($isPartial ? 'SEBAGIAN' : 'LENGKAP');

        return "Penerimaan barang dicatat oleh sekolah.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Tanggal Terima: ".($receivedAt ?? '-')."\n"
            ."Status: {$statusText}\n\n"
            .'Mohon verifikasi penerimaan ini.';
    }

    public static function buildReceiptIssueResolved(ProcurementRequest $request, array $context): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $resolution = $context['resolution'] ?? '-';

        return "Kendala penerimaan telah diselesaikan.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Penyelesaian: {$resolution}\n\n"
            .'Proses pengadaan dapat dilanjutkan.';
    }

    public static function buildPriceAgreed(ProcurementRequest $request): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $subsidiaryName = $request->subsidiary->name ?? 'Anak Perusahaan';
        $grandTotal = $request->grand_total ? number_format($request->grand_total, 0, ',', '.') : '-';

        return "Harga pengadaan telah disepakati kedua pihak.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Anak Perusahaan: {$subsidiaryName}\n"
            ."Total Transaksi: Rp {$grandTotal}\n\n"
            .'Dokumen negosiasi tersedia. Proses ke tahap pemrosesan.';
    }

    public static function buildInvoiced(ProcurementRequest $request): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $invoiceNumber = $request->invoice?->invoice_number ?? '-';
        $grandTotal = $request->grand_total ? number_format($request->grand_total, 0, ',', '.') : '-';

        return "Invoice pengadaan telah diproses.\n\n"
            ."Sekolah: {$schoolName}\n"
            ."Nomor Invoice: {$invoiceNumber}\n"
            ."Total: Rp {$grandTotal}\n\n"
            .'Silakan lakukan pembayaran sesuai invoice.';
    }

    public static function buildCancelled(ProcurementRequest $request, string $reason, ?User $actor = null): string
    {
        $schoolName = $request->school->name ?? 'Sekolah';
        $reference = '#'.$request->id;
        $cancelledBy = $actor?->name ?? 'Pengguna';

        return "Pengajuan pengadaan DIBATALKAN.\n\n"
            ."Nomor Referensi: {$reference}\n"
            ."Sekolah: {$schoolName}\n"
            ."Dibatalkan oleh: {$cancelledBy}\n"
            ."Alasan: {$reason}\n\n"
            .'Pengajuan ini tidak dapat dilanjutkan.';
    }
}
