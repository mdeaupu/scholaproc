<?php

use App\Livewire\Report\ReportViewer;
use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\Subsidiary;
use App\Models\User;
use App\Support\ReportFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function viewerUser(string $role): User
{
    Role::firstOrCreate(['name' => $role]);

    $user = User::factory()->create(['role' => $role])->assignRole($role);

    if ($role === 'school') {
        $user->school_id = School::factory()->create()->id;
        $user->save();
    }

    return $user;
}

describe('ReportViewer - akses', function () {

    it('hanya superadmin dan admin yang boleh membuka halaman laporan', function () {
        foreach (['superadmin', 'admin'] as $role) {
            $this->actingAs(viewerUser($role));

            Livewire::test(ReportViewer::class)->assertStatus(200);
        }

        $this->actingAs(viewerUser('school'));

        Livewire::test(ReportViewer::class)->assertForbidden();
    });

    it('route halaman laporan menolak pengguna sekolah', function () {
        $this->actingAs(viewerUser('school'))
            ->get(route('reports.index'))
            ->assertForbidden();
    });

});

describe('ReportViewer - ringkasan', function () {

    it('menampilkan seluruh bagian laporan', function () {
        ProcurementRequest::factory()->count(2)->create();

        $this->actingAs(viewerUser('admin'));

        Livewire::test(ReportViewer::class)
            ->assertViewHas('summary')
            ->assertViewHas('bySchool')
            ->assertViewHas('bySubsidiary')
            ->assertViewHas('byStatus')
            ->assertViewHas('transactions')
            ->assertSee('Laporan')
            ->assertSee('Total Transaksi')
            ->assertSee('Per Sekolah')
            ->assertSee('Per Anak Perusahaan');
    });

    it('jumlah transaksi pada ringkasan mengikuti data', function () {
        ProcurementRequest::factory()->count(3)->create();

        $this->actingAs(viewerUser('admin'));

        Livewire::test(ReportViewer::class)
            ->assertViewHas('summary', fn (array $summary) => $summary['total_transactions'] === 3);
    });

});

describe('ReportViewer - filter', function () {

    it('menyaring berdasarkan sekolah terpilih', function () {
        $included = ProcurementRequest::factory()->create();
        $excluded = ProcurementRequest::factory()->create();

        $this->actingAs(viewerUser('admin'));

        Livewire::test(ReportViewer::class)
            ->set('school_id', (string) $included->school_id)
            ->set('tab', 'transactions')
            ->assertViewHas('summary', fn (array $summary) => $summary['total_transactions'] === 1)
            ->assertViewHas('transactions', fn ($paginator) => $paginator->count() === 1)
            ->assertSee('PGN-' . $included->created_at->format('Y') . '-' . str_pad((string) $included->id, 4, '0', STR_PAD_LEFT))
            ->assertDontSee('PGN-' . $excluded->created_at->format('Y') . '-' . str_pad((string) $excluded->id, 4, '0', STR_PAD_LEFT));
    });

    it('menyaring berdasarkan status terpilih', function () {
        $completed = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_COMPLETED]);
        $draft = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_DRAFT]);

        $this->actingAs(viewerUser('admin'));

        Livewire::test(ReportViewer::class)
            ->set('status', ProcurementRequest::STATUS_COMPLETED)
            ->set('tab', 'transactions')
            ->assertViewHas('summary', fn (array $summary) => $summary['total_transactions'] === 1)
            ->assertSee('PGN-' . $completed->created_at->format('Y') . '-' . str_pad((string) $completed->id, 4, '0', STR_PAD_LEFT))
            ->assertDontSee('PGN-' . $draft->created_at->format('Y') . '-' . str_pad((string) $draft->id, 4, '0', STR_PAD_LEFT));
    });

    it('menyaring berdasarkan anak perusahaan terpilih', function () {
        $subsidiaryA = Subsidiary::factory()->create(['name' => 'CV A']);
        $subsidiaryB = Subsidiary::factory()->create(['name' => 'CV B']);

        $inA = ProcurementRequest::factory()->create(['subsidiary_id' => $subsidiaryA->id, 'status' => ProcurementRequest::STATUS_COMPLETED]);
        ProcurementRequest::factory()->create(['subsidiary_id' => $subsidiaryB->id, 'status' => ProcurementRequest::STATUS_COMPLETED]);

        $this->actingAs(viewerUser('admin'));

        Livewire::test(ReportViewer::class)
            ->set('subsidiary_id', (string) $subsidiaryA->id)
            ->set('tab', 'transactions')
            ->assertViewHas('summary', fn (array $summary) => $summary['total_transactions'] === 1)
            ->assertSee('PGN-' . $inA->created_at->format('Y') . '-' . str_pad((string) $inA->id, 4, '0', STR_PAD_LEFT));
    });

    it('menyaring berdasarkan sumber dana terpilih', function () {
        $fsA = \App\Models\FundingSource::factory()->create(['name' => 'BOS Reguler']);
        $fsB = \App\Models\FundingSource::factory()->create(['name' => 'BOS Kinerja']);

        $inA = ProcurementRequest::factory()->create(['funding_source_id' => $fsA->id, 'status' => ProcurementRequest::STATUS_COMPLETED]);
        ProcurementRequest::factory()->create(['funding_source_id' => $fsB->id, 'status' => ProcurementRequest::STATUS_COMPLETED]);

        $this->actingAs(viewerUser('admin'));

        Livewire::test(ReportViewer::class)
            ->set('funding_source_id', (string) $fsA->id)
            ->set('tab', 'transactions')
            ->assertViewHas('summary', fn (array $summary) => $summary['total_transactions'] === 1)
            ->assertSee('PGN-' . $inA->created_at->format('Y') . '-' . str_pad((string) $inA->id, 4, '0', STR_PAD_LEFT));
    });

    it('menyaring berdasarkan tahun anggaran terpilih', function () {
        $byA = \App\Models\BudgetYear::factory()->create([
            'name' => '2025/2026',
            'start_date' => '2025-01-01',
            'end_date' => '2025-12-31',
        ]);
        $byB = \App\Models\BudgetYear::factory()->create([
            'name' => '2026/2027',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        $inA = ProcurementRequest::factory()->create(['budget_year_id' => $byA->id, 'status' => ProcurementRequest::STATUS_COMPLETED]);
        ProcurementRequest::factory()->create(['budget_year_id' => $byB->id, 'status' => ProcurementRequest::STATUS_COMPLETED]);

        $this->actingAs(viewerUser('admin'));

        Livewire::test(ReportViewer::class)
            ->set('budget_year_id', (string) $byA->id)
            ->set('tab', 'transactions')
            ->assertViewHas('summary', fn (array $summary) => $summary['total_transactions'] === 1)
            ->assertSee('PGN-' . $inA->created_at->format('Y') . '-' . str_pad((string) $inA->id, 4, '0', STR_PAD_LEFT));
    });

    it('preset periode bulan ini menyaring transaksi lama', function () {
        ProcurementRequest::factory()->create([
            'requested_at' => now()->startOfMonth(),
        ]);
        ProcurementRequest::factory()->create([
            'requested_at' => now()->subMonths(3)->startOfMonth(),
        ]);

        $this->actingAs(viewerUser('admin'));

        Livewire::test(ReportViewer::class)
            ->set('period', ReportFilter::THIS_MONTH)
            ->assertViewHas('summary', fn (array $summary) => $summary['total_transactions'] === 1);
    });

    it('memakai rentang tanggal kustom', function () {
        ProcurementRequest::factory()->create(['requested_at' => '2026-02-10']);
        ProcurementRequest::factory()->create(['requested_at' => '2026-06-10']);

        $this->actingAs(viewerUser('admin'));

        Livewire::test(ReportViewer::class)
            ->set('period', ReportFilter::CUSTOM)
            ->set('date_from', '2026-02-01')
            ->set('date_to', '2026-02-28')
            ->assertViewHas('summary', fn (array $summary) => $summary['total_transactions'] === 1);
    });

    it('resetFilters mengembalikan laporan ke seluruh periode', function () {
        $school = ProcurementRequest::factory()->create()->school_id;

        $this->actingAs(viewerUser('admin'));

        Livewire::test(ReportViewer::class)
            ->set('school_id', (string) $school)
            ->call('resetFilters')
            ->assertSet('period', ReportFilter::ALL)
            ->assertSet('school_id', '')
            ->assertSet('status', '')
            ->assertViewHas('summary', fn (array $summary) => $summary['total_transactions'] === 1);
    });

});

describe('ReportViewer - url export', function () {

    it('membawa seluruh filter aktif ke url excel', function () {
        $subsidiary = Subsidiary::factory()->create();
        $school = ProcurementRequest::factory()->create()->school_id;

        $this->actingAs(viewerUser('admin'));

        $url = Livewire::test(ReportViewer::class)
            ->set('period', ReportFilter::THIS_YEAR)
            ->set('school_id', (string) $school)
            ->set('subsidiary_id', (string) $subsidiary->id)
            ->set('status', ProcurementRequest::STATUS_COMPLETED)
            ->call('filters')
            ->instance()
            ->exportUrl('excel');

        expect($url)->toContain('reports/export/excel')
            ->toContain('period=this_year')
            ->toContain('school_id='.$school)
            ->toContain('subsidiary_id='.$subsidiary->id)
            ->toContain('status%5B0%5D=completed');
    });

    it('tidak menyertakan filter kosong pada url pdf', function () {
        $this->actingAs(viewerUser('admin'));

        $url = Livewire::test(ReportViewer::class)
            ->call('filters')
            ->instance()
            ->exportUrl('pdf');

        expect($url)->toContain('reports/export/pdf')
            ->not->toContain('school_id')
            ->not->toContain('status');
    });

});

describe('ReportViewer - paginasi transaksi', function () {

    it('halaman berikutnya menampilkan transaksi berbeda', function () {
        ProcurementRequest::factory()->count(6)->create();

        $this->actingAs(viewerUser('admin'));

        $component = Livewire::test(ReportViewer::class);

        $firstPage = $component->viewData('transactions')->pluck('uuid')->all();
        $secondPage = Livewire::test(ReportViewer::class)
            ->set('perPage', 3)
            ->call('gotoPage', 2)
            ->viewData('transactions');

        expect($firstPage)->toHaveCount(6)
            ->and($secondPage->total())->toBe(6)
            ->and($secondPage->currentPage())->toBe(2)
            ->and($secondPage->pluck('uuid')->all())->toHaveCount(3);
    });

});

describe('ReportViewer - sorting transaksi', function () {

    it('mengurutkan Nomor Pengajuan secara ascending', function () {
        ProcurementRequest::factory()->create(['id' => 10]);
        ProcurementRequest::factory()->create(['id' => 2]);
        ProcurementRequest::factory()->create(['id' => 5]);

        $this->actingAs(viewerUser('admin'));

        $component = Livewire::test(ReportViewer::class)
            ->set('tab', 'transactions')
            ->set('sortBy', ['column' => 'number', 'direction' => 'asc']);

        $pg = $component->viewData('transactions')->pluck('id')->all();

        expect($pg)->toBe([2, 5, 10]);
    });

    it('mengurutkan Nomor Pengajuan secara descending', function () {
        ProcurementRequest::factory()->create(['id' => 10]);
        ProcurementRequest::factory()->create(['id' => 2]);
        ProcurementRequest::factory()->create(['id' => 5]);

        $this->actingAs(viewerUser('admin'));

        $component = Livewire::test(ReportViewer::class)
            ->set('tab', 'transactions')
            ->set('sortBy', ['column' => 'number', 'direction' => 'desc']);

        $pg = $component->viewData('transactions')->pluck('id')->all();

        expect($pg)->toBe([10, 5, 2]);
    });

    it('mengurutkan Resmi secara ascending dan descending menghasilkan urutan terbalik', function () {
        $low = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_COMPLETED]);
        \App\Models\ProcurementRequestItem::factory()->create([
            'procurement_request_id' => $low->id,
            'quantity' => 2,
            'estimated_price' => 50000,
        ]);
        $mid = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_COMPLETED]);
        \App\Models\ProcurementRequestItem::factory()->create([
            'procurement_request_id' => $mid->id,
            'quantity' => 2,
            'estimated_price' => 150000,
        ]);
        $high = ProcurementRequest::factory()->create(['status' => ProcurementRequest::STATUS_COMPLETED]);
        \App\Models\ProcurementRequestItem::factory()->create([
            'procurement_request_id' => $high->id,
            'quantity' => 2,
            'estimated_price' => 500000,
        ]);

        $this->actingAs(viewerUser('admin'));

        $asc = Livewire::test(ReportViewer::class)
            ->set('tab', 'transactions')
            ->set('sortBy', ['column' => 'total_official', 'direction' => 'asc'])
            ->viewData('transactions')->pluck('id')->all();

        $desc = Livewire::test(ReportViewer::class)
            ->set('tab', 'transactions')
            ->set('sortBy', ['column' => 'total_official', 'direction' => 'desc'])
            ->viewData('transactions')->pluck('id')->all();

        expect($desc)->toBe(array_values(array_reverse($asc)));
    });

    it('mengurutkan nama sekolah secara ascending (case-insensitive)', function () {
        $schoolZ = \App\Models\School::factory()->create(['name' => 'SMA Z']);
        $schoolA = \App\Models\School::factory()->create(['name' => 'sma A']);
        $schoolM = \App\Models\School::factory()->create(['name' => 'SMP M']);

        ProcurementRequest::factory()->create(['school_id' => $schoolZ->id]);
        ProcurementRequest::factory()->create(['school_id' => $schoolA->id]);
        ProcurementRequest::factory()->create(['school_id' => $schoolM->id]);

        $this->actingAs(viewerUser('admin'));

        $component = Livewire::test(ReportViewer::class)
            ->set('tab', 'schools')
            ->set('sortBy', ['column' => 'school_name', 'direction' => 'asc']);

        $names = $component->viewData('bySchool')->pluck('school_name')->all();

        expect($names)->toBe(['sma A', 'SMA Z', 'SMP M']);
    });

});

