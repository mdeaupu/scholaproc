<?php

namespace Database\Seeders;

use App\Models\BudgetYear;
use App\Models\FundingSource;
use App\Models\ItemUnit;
use App\Models\PackageCategory;
use App\Models\TaxRule;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Belanja Alat Tulis Kantor',
            'Belanja Bahan Habis Pakai',
            'Belanja Peralatan Elektronik & TIK',
            'Belanja Cetak & Penggandaan',
        ] as $name) {
            PackageCategory::updateOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }

        foreach (['Buah', 'Rim', 'Pak', 'Dus', 'Unit', 'Set', 'Lembar'] as $name) {
            ItemUnit::updateOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }

        foreach (['BOSP', 'BOS Reguler', 'BOS Daerah'] as $name) {
            FundingSource::updateOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }

        BudgetYear::updateOrCreate(
            ['name' => '2026'],
            [
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'is_active' => true,
            ]
        );

        BudgetYear::updateOrCreate(
            ['name' => '2025'],
            [
                'start_date' => '2025-01-01',
                'end_date' => '2025-12-31',
                'is_active' => false,
            ]
        );

        TaxRule::updateOrCreate(
            ['tax_type' => TaxRule::TAX_PPN, 'name' => 'PPN 11%'],
            [
                'version' => 1,
                'status' => TaxRule::STATUS_ACTIVE,
                'rate' => 11,
                'calculation_method' => 'percentage',
                'legal_basis' => 'Undang-Undang Pajak Pertambahan Nilai',
                'effective_from' => '2026-01-01',
                'effective_to' => null,
                'dpp_method' => 'subtotal',
                'approved_by' => null,
                'approved_at' => null,
                'verified_by' => null,
                'verified_at' => null,
            ]
        );
    }
}
