<?php

use App\Models\ItemUnit;
use App\Models\ProcurementNegotiation;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\School;
use App\Models\Subsidiary;
use App\Models\User;
use App\Services\NotificationContentBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function createBuilderProcurementWithRelations(array $overrides = []): ProcurementRequest
{
    $school = School::factory()->create(['name' => 'SMP Negeri 1 Jakarta']);
    $subsidiary = Subsidiary::factory()->create(['name' => 'PT Anak Perusahaan Maju']);

    $pr = ProcurementRequest::factory()->create(array_merge([
        'school_id' => $school->id,
        'subsidiary_id' => $subsidiary->id,
    ], $overrides));

    return $pr;
}

test('buildSubmitted contains school name and category', function () {
    $pr = createBuilderProcurementWithRelations();

    ProcurementRequestItem::factory()->count(3)->create([
        'procurement_request_id' => $pr->id,
    ]);

    $message = NotificationContentBuilder::buildSubmitted($pr);

    expect($message)->toContain('SMP Negeri 1 Jakarta');
    expect($message)->toContain('Total item: 3');
    expect($message)->toContain('Pengajuan pengadaan baru telah diajukan');
});

test('buildVerified contains verification info', function () {
    $pr = createBuilderProcurementWithRelations();

    $message = NotificationContentBuilder::buildVerified($pr);

    expect($message)->toContain('SMP Negeri 1 Jakarta');
    expect($message)->toContain('telah diverifikasi oleh Admin');
    expect($message)->toContain('Admin Pusat akan menetapkan Anak Perusahaan');
});

test('buildRejected contains rejection reason', function () {
    $pr = createBuilderProcurementWithRelations();

    $message = NotificationContentBuilder::buildRejected($pr, 'Dokumen tidak lengkap');

    expect($message)->toContain('DITOLAK');
    expect($message)->toContain('Alasan: Dokumen tidak lengkap');
    expect($message)->toContain('Silakan perbaiki pengajuan');
});

test('buildSubsidiaryAssigned contains anak perusahaan info', function () {
    $pr = createBuilderProcurementWithRelations();

    $message = NotificationContentBuilder::buildSubsidiaryAssigned($pr);

    expect($message)->toContain('SMP Negeri 1 Jakarta');
    expect($message)->toContain('PT Anak Perusahaan Maju');
    expect($message)->toContain('Anak Perusahaan telah ditunjuk');
    expect($message)->toContain('Negosiasi harga dapat dimulai');
});

test('buildNegotiationOffer contains item and price info', function () {
    $pr = createBuilderProcurementWithRelations();
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $pr->id,
        'item_name' => 'Meja Guru',
        'official_price' => 500000,
    ]);
    $negotiation = ProcurementNegotiation::factory()->create([
        'procurement_request_item_id' => $item->id,
        'offered_price' => 450000,
        'round_number' => 1,
        'notes' => 'Harga promo',
    ]);

    $message = NotificationContentBuilder::buildNegotiationOffer($pr, $item, $negotiation);

    expect($message)->toContain('Meja Guru');
    expect($message)->toContain('500.000');
    expect($message)->toContain('Putaran: 1');
    expect($message)->toContain('Catatan: Harga promo');
});

test('buildNegotiationDecided accepted shows accepted status', function () {
    $pr = createBuilderProcurementWithRelations();
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $pr->id,
        'item_name' => 'Kursi Siswa',
    ]);
    $negotiation = ProcurementNegotiation::factory()->create([
        'procurement_request_item_id' => $item->id,
        'offered_price' => 300000,
    ]);

    $message = NotificationContentBuilder::buildNegotiationDecided($pr, $item, $negotiation, 'accepted');

    expect($message)->toContain('Kursi Siswa');
    expect($message)->toContain('300.000');
    expect($message)->toContain('DITERIMA');
    expect($message)->toContain('Harga resmi untuk item ini telah ditetapkan');
});

test('buildNegotiationDecided rejected shows rejected status with reason', function () {
    $pr = createBuilderProcurementWithRelations();
    $item = ProcurementRequestItem::factory()->create([
        'procurement_request_id' => $pr->id,
        'item_name' => 'Papan Tulis',
    ]);
    $negotiation = ProcurementNegotiation::factory()->create([
        'procurement_request_item_id' => $item->id,
        'offered_price' => 200000,
        'notes' => 'Harga terlalu tinggi',
    ]);

    $message = NotificationContentBuilder::buildNegotiationDecided($pr, $item, $negotiation, 'rejected');

    expect($message)->toContain('Papan Tulis');
    expect($message)->toContain('200.000');
    expect($message)->toContain('DITOLAK');
    expect($message)->toContain('Alasan: Harga terlalu tinggi');
});

test('buildItemsPrepared contains item count', function () {
    $pr = createBuilderProcurementWithRelations();

    ProcurementRequestItem::factory()->count(5)->create([
        'procurement_request_id' => $pr->id,
    ]);

    $message = NotificationContentBuilder::buildItemsPrepared($pr);

    expect($message)->toContain('SMP Negeri 1 Jakarta');
    expect($message)->toContain('PT Anak Perusahaan Maju');
    expect($message)->toContain('Total item: 5');
    expect($message)->toContain('Barang siap untuk dikirim');
});

test('buildReceiptVerified contains verification details', function () {
    $pr = createBuilderProcurementWithRelations([
        'status' => ProcurementRequest::STATUS_RECEIVED,
        'verified_at' => now(),
    ]);

    $message = NotificationContentBuilder::buildReceiptVerified($pr);

    expect($message)->toContain('SMP Negeri 1 Jakarta');
    expect($message)->toContain('Penerimaan barang telah diverifikasi');
    expect($message)->toContain('DITERIMA LENGKAP');
});

test('buildCompleted contains grand total', function () {
    $pr = createBuilderProcurementWithRelations([
        'grand_total' => 5000000,
    ]);

    $message = NotificationContentBuilder::buildCompleted($pr);

    expect($message)->toContain('SMP Negeri 1 Jakarta');
    expect($message)->toContain('PT Anak Perusahaan Maju');
    expect($message)->toContain('5.000.000');
    expect($message)->toContain('PENGADAAN SELESAI');
    expect($message)->not->toContain('PENGADUAN');
    expect($message)->not->toContain('#'.$pr->id);
    expect($message)->toContain('Terima kasih atas kepercayaan dan kerja samanya.');
});

test('buildCancelled contains reference, school, reason, and actor', function () {
    $pr = createBuilderProcurementWithRelations();
    $actor = User::factory()->create(['name' => 'Admin Pusat']);

    $message = NotificationContentBuilder::buildCancelled($pr, 'Anggaran dialihkan', $actor);

    expect($message)->toContain('DIBATALKAN');
    expect($message)->toContain('#'.$pr->id);
    expect($message)->toContain('SMP Negeri 1 Jakarta');
    expect($message)->toContain('Dibatalkan oleh: Admin Pusat');
    expect($message)->toContain('Alasan: Anggaran dialihkan');
});

test('buildDocumentGenerated contains school name and document count', function () {
    $pr = createBuilderProcurementWithRelations();

    $message = NotificationContentBuilder::buildDocumentGenerated($pr);

    expect($message)->toContain('SMP Negeri 1 Jakarta');
    expect($message)->toContain('Dokumen pengadaan telah tersedia');
    expect($message)->toContain('Silakan unduh melalui sistem pengadaan');
});

test('buildCompleted shows WIB date for payment_confirmed_at stored in UTC', function () {
    $school = School::factory()->create(['name' => 'SMP Negeri 1 Jakarta']);
    $subsidiary = Subsidiary::factory()->create(['name' => 'PT Anak Perusahaan Maju']);
    $pr = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'subsidiary_id' => $subsidiary->id,
        'grand_total' => 5000000,
    ]);
    $actor = User::factory()->create();

    $invoice = \App\Models\ProcurementInvoice::create([
        'procurement_request_id' => $pr->id,
        'invoice_number' => 'INV-1-20261220234020',
        'invoice_date' => '2026-12-20',
        'subtotal' => 5000000,
        'tax_amount' => 0,
        'total_amount' => 5000000,
        'tax_snapshot' => [],
        'price_snapshot' => [],
        'subsidiary_snapshot' => [],
        'processed_by' => $actor->id,
        'processed_at' => now(),
    ]);
    \App\Models\ProcurementPayment::create([
        'procurement_invoice_id' => $invoice->id,
        'amount' => 5000000,
        'method' => 'transfer',
        'reference' => 'REF-001',
        'paid_at' => '2026-12-20',
        'confirmed_at' => Carbon::create(2026, 12, 20, 23, 40, 20, 'UTC'),
    ]);

    $pr->loadMissing(['invoice.payment']);
    $message = NotificationContentBuilder::buildCompleted($pr);

    expect($message)->toContain('PENGADAAN SELESAI');
    expect($message)->toContain('21 Desember 2026');
    expect($message)->not->toContain('20 Desember 2026');
});

test('buildDeliveryRecorded converts UTC ISO string to WIB date', function () {
    $school = School::factory()->create(['name' => 'SMP Negeri 1 Jakarta']);
    $subsidiary = Subsidiary::factory()->create(['name' => 'PT Anak Perusahaan Maju']);
    $unit = ItemUnit::factory()->create(['name' => 'pcs']);
    $pr = ProcurementRequest::factory()->create([
        'school_id' => $school->id,
        'subsidiary_id' => $subsidiary->id,
    ]);
    $pr->items()->create([
        'line_number' => 1,
        'item_name' => 'pulpen',
        'unit_id' => $unit->id,
        'quantity' => 10,
    ]);
    $pr->load('items.unit');

    $message = NotificationContentBuilder::buildDeliveryRecorded($pr, [
        'delivery_id' => 5,
        'delivered_at' => '2026-12-20T23:39:00+00:00',
        'notes' => 'Harap diterima oleh gudang.',
    ]);

    expect($message)->toContain('PEMBERITAHUAN PENGIRIMAN BARANG');
    expect($message)->toContain('21 Desember 2026');
    expect($message)->not->toContain('20 Desember 2026');
    expect($message)->toContain("\n\n*Daftar Barang*\n• Pulpen — 10 pcs");
    expect($message)->toContain('*Catatan:* Harap diterima oleh gudang.');
});

test('buildDeliveryRecorded keeps date-only string in display timezone', function () {
    $school = School::factory()->create(['name' => 'SMP Negeri 1 Jakarta']);
    $pr = ProcurementRequest::factory()->create(['school_id' => $school->id]);
    $pr->items()->create([
        'line_number' => 1,
        'item_name' => 'ATK',
        'quantity' => 5,
    ]);

    $message = NotificationContentBuilder::buildDeliveryRecorded($pr, [
        'delivery_id' => 1,
        'delivered_at' => '2026-12-20',
    ]);

    expect($message)->toContain('20 Desember 2026');
    expect($message)->not->toContain('21 Desember 2026');
});
