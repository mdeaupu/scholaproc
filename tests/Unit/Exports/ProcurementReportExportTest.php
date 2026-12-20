<?php

use App\Exports\Reports\ProcurementBySchoolExport;
use App\Exports\Reports\ProcurementByStatusExport;
use App\Exports\Reports\ProcurementBySubsidiaryExport;
use App\Exports\Reports\ProcurementSummaryExport;
use App\Exports\Reports\ProcurementTransactionExport;
use Illuminate\Support\Carbon;

uses()->group('unit');

function summaryFixture(): array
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

function transactionFixture(array $overrides = []): array
{
    return array_merge([
        'id' => 1,
        'uuid' => 'uuid-1',
        'school_name' => 'SDN 1 Cianjur',
        'school_npsn' => '20201234',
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

it('sheet ringkasan menaruh sumber di kolom pertama dan nilai di kolom kedua', function () {
    $rows = (new ProcurementSummaryExport(summaryFixture()))->rows();

    expect($rows->first())->toBe(['Keterangan', 'Nilai']);

    $values = $rows->pluck(1, 0);

    expect($values['Jumlah Transaksi'])->toBe(10)
        ->and($values['Total Estimasi'])->toBe(12500000.0)
        ->and($values['Total Resmi'])->toBe(11000000.0)
        ->and($values['Penghematan (Estimasi - Resmi)'])->toBe(1500000.0)
        ->and($values['Rata-rata Nilai per Transaksi'])->toBe(1100000.0)
        ->and($values['Transaksi Selesai (%)'])->toBe(0.4)
        ->and($values['Transaksi Ditolak (%)'])->toBe(0.1);
});

it('sheet ringkasan tidak membagi dengan nol saat tidak ada transaksi', function () {
    $empty = array_merge(summaryFixture(), [
        'total_transactions' => 0,
        'completed_count' => 0,
        'rejected_count' => 0,
    ]);

    $values = (new ProcurementSummaryExport($empty))->rows()->pluck(1, 0);

    expect($values['Transaksi Selesai (%)'])->toBe(0.0)
        ->and($values['Transaksi Ditolak (%)'])->toBe(0.0);
});

it('sheet transaksi memberi nomor urut, mengurutkan tanggal, dan menghitung selisih', function () {
    $rows = (new ProcurementTransactionExport(collect([
        transactionFixture(),
        transactionFixture([
            'uuid' => 'uuid-2',
            'requested_at' => '2026-04-10',
            'subsidiary_name' => 'PT Sinar Jaya',
        ]),
    ])))->rows();

    $body = $rows->skip(1);

    expect($rows->first()[1])->toBe('No. Pengajuan')
        ->and($body->first()[0])->toBe(1)
        ->and($body->last()[0])->toBe(2)
        ->and($body->first()[2])->toBeInstanceOf(Carbon::class)
        ->and($body->first()[2]->format('d/m/Y'))->toBe('05/03/2026')
        ->and($body->last()[2]->format('d/m/Y'))->toBe('10/04/2026')
        ->and($body->first()[5])->toBe('-')
        ->and($body->last()[5])->toBe('PT Sinar Jaya')
        ->and($body->first()[12])->toBe(1000000.0)
        ->and($body->first()[13])->toBe(900000.0)
        ->and($body->first()[14])->toBe(100000.0);
});

it('sheet transaksi memakai tanggal dibuat saat tanggal pengajuan kosong', function () {
    $rows = (new ProcurementTransactionExport(collect([
        transactionFixture(['requested_at' => null]),
    ])))->rows();

    expect($rows->get(1)[2])->toBeInstanceOf(Carbon::class)
        ->and($rows->get(1)[2]->format('d/m/Y'))->toBe('01/03/2026');
});

it('sheet transaksi kembali null bila tanggal kosong', function () {
    $rows = (new ProcurementTransactionExport(collect([
        transactionFixture(['requested_at' => null, 'created_at' => null]),
    ])))->rows();

    expect($rows->get(1)[2])->toBeNull();
});

it('sheet transaksi tetap menulis header walau tidak ada data', function () {
    $rows = (new ProcurementTransactionExport(collect()))->rows();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()[0])->toBe('No.');
});

it('sheet transaksi menandai truncation via isTruncated dan truncationNote', function () {
    $export = new ProcurementTransactionExport(collect([
        transactionFixture(),
    ]), 3);

    expect($export->isTruncated())->toBeTrue();
    expect($export->truncationNote())->toContain('menampilkan 1 dari 3 transaksi detail');
    expect($export->dataRowCount())->toBe(1);
});

it('sheet transaksi tidak truncation ketika seluruh baris ditampilkan', function () {
    $export = new ProcurementTransactionExport(collect([
        transactionFixture(),
    ]), 1);

    expect($export->isTruncated())->toBeFalse();
    expect($export->truncationNote())->toBeNull();
    expect($export->dataRowCount())->toBe(1);
});

it('sheet per sekolah menambahkan penghematan dan urut dari data model', function () {
    $rows = (new ProcurementBySchoolExport(collect([
        [
            'school_id' => 1,
            'school_name' => 'SDN 1 Cianjur',
            'school_npsn' => '20201234',
            'total_transactions' => 3,
            'total_quantity' => 60,
            'total_estimated' => 3_000_000,
            'total_official' => 2_700_000,
            'completed_count' => 2,
            'rejected_count' => 0,
        ],
    ])))->rows();

    expect($rows->first()[1])->toBe('Sekolah')
        ->and($rows->get(1)[0])->toBe(1)
        ->and($rows->get(1)[4])->toBe(60)
        ->and($rows->get(1)[5])->toBe(3000000.0)
        ->and($rows->get(1)[6])->toBe(2700000.0)
        ->and($rows->get(1)[7])->toBe(300000.0);
});

it('sheet per subsidiary memakai nama perusahaan dan jumlah selesai', function () {
    $rows = (new ProcurementBySubsidiaryExport(collect([
        [
            'subsidiary_id' => 5,
            'subsidiary_name' => 'PT Sinar Jaya',
            'total_transactions' => 2,
            'total_quantity' => 40,
            'total_estimated' => 1_000_000,
            'total_official' => 950_000,
            'completed_count' => 1,
        ],
    ])))->rows();

    expect($rows->first()[1])->toBe('Anak Perusahaan')
        ->and($rows->get(1)[1])->toBe('PT Sinar Jaya')
        ->and($rows->get(1)[6])->toBe(50000.0)
        ->and($rows->get(1)[7])->toBe(1);
});

it('sheet per status menghitung persentase sebagai rasio 0-1', function () {
    $rows = (new ProcurementByStatusExport(collect([
        ['status' => 'draft', 'label' => 'Draft', 'total_transactions' => 2, 'total_quantity' => 10, 'total_estimated' => 100_000, 'total_official' => 90_000],
        ['status' => 'completed', 'label' => 'Selesai', 'total_transactions' => 3, 'total_quantity' => 30, 'total_estimated' => 300_000, 'total_official' => 280_000],
        ['status' => 'verified', 'label' => 'Diverifikasi', 'total_transactions' => 0, 'total_quantity' => 0, 'total_estimated' => 0, 'total_official' => 0],
    ])))->rows();

    expect($rows->first()[1])->toBe('Status')
        ->and($rows->get(1)[3])->toBe(2)
        ->and($rows->get(1)[4])->toBe(40.0)
        ->and($rows->get(2)[4])->toBe(60.0)
        ->and($rows->get(3)[3])->toBe(0)
        ->and($rows->get(3)[6])->toBe(0.0);
});

it('sheet per status tidak membagi dengan nol saat belum ada transaksi', function () {
    $rows = (new ProcurementByStatusExport(collect([
        ['status' => 'draft', 'label' => 'Draft', 'total_transactions' => 0, 'total_quantity' => 0, 'total_estimated' => 0, 'total_official' => 0],
    ])))->rows();

    expect($rows->get(1)[4])->toBe(0.0);
});

it('sanitizeText melindungi placeholder "-" dari diubah', function () {
    $export = new ProcurementSummaryExport(summaryFixture());
    $ref = new ReflectionMethod($export, 'sanitizeText');
    $ref->setAccessible(true);

    expect($ref->invoke($export, '-'))->toBe('-');
    expect($ref->invoke($export, 'normal text'))->toBe('normal text');
    expect($ref->invoke($export, '=SUM(A1:A2)'))->toBe("'=SUM(A1:A2)");
    expect($ref->invoke($export, '+123'))->toBe("'+123");
    expect($ref->invoke($export, '-100'))->toBe("'-100");
    expect($ref->invoke($export, '@D2'))->toBe("'@D2");
    expect($ref->invoke($export, "\tinjection"))->toBe("'\tinjection");
    expect($ref->invoke($export, "\rinjection"))->toBe("'\rinjection");
});

it('setiap export memberi judul tab yang singkat dan unik', function () {
    $titles = [
        (new ProcurementSummaryExport(summaryFixture()))->sheetTitle(),
        (new ProcurementTransactionExport(collect()))->sheetTitle(),
        (new ProcurementBySchoolExport(collect()))->sheetTitle(),
        (new ProcurementBySubsidiaryExport(collect()))->sheetTitle(),
        (new ProcurementByStatusExport(collect()))->sheetTitle(),
    ];

    expect($titles)->toBe(['Ringkasan', 'Transaksi', 'Per Sekolah', 'Per Anak Perusahaan', 'Per Status'])
        ->and(array_unique($titles))->toHaveCount(5);

    foreach ($titles as $title) {
        expect(strlen($title))->toBeLessThanOrEqual(31);
    }
});

it('setiap export memiliki skema kolom yang valid', function () {
    $exports = [
        new ProcurementSummaryExport(summaryFixture()),
        new ProcurementTransactionExport(collect()),
        new ProcurementBySchoolExport(collect()),
        new ProcurementBySubsidiaryExport(collect()),
        new ProcurementByStatusExport(collect()),
    ];

    foreach ($exports as $export) {
        $columns = $export->columns();
        expect($columns)->not->toBeEmpty();

        foreach ($columns as $column) {
            expect($column)->toHaveKeys(['key', 'label', 'type', 'width', 'align', 'wrap']);
            expect(in_array($column['type'], ['string', 'money', 'integer', 'percent', 'date', 'text_wrap'], true))->toBeTrue();
            expect(in_array($column['align'], ['left', 'center', 'right'], true))->toBeTrue();
        }

        // Header baris harus cocok dengan jumlah kolom
        $rows = $export->rows();
        expect($rows->first())->toHaveCount(count($columns));
    }
});
