<?php

namespace App\Livewire\Report;

use App\Models\BudgetYear;
use App\Models\FundingSource;
use App\Models\ProcurementRequest;
use App\Models\School;
use App\Models\Subsidiary;
use App\Support\ReportFilter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Mary\Traits\Toast;

/**
 * M13a — preview laporan yang bisa difilter tanpa reload halaman.
 *
 * Angka di layar disusun dari method statis ProcurementRequest yang sama dengan
 * ReportExportService, dan filter dinormalisasi ReportFilter yang sama dengan
 * ReportFilterRequest. Karena itu hasil download selalu identik dengan preview.
 */
class ReportViewer extends Component
{
    use Toast, WithPagination;

    public const TABS = [
        'summary' => 'Ringkasan',
        'transactions' => 'Transaksi',
        'schools' => 'Per Sekolah',
        'subsidiaries' => 'Per Anak Perusahaan',
        'statuses' => 'Per Status',
    ];

    public string $period = ReportFilter::ALL;

    public string $date_from = '';

    public string $date_to = '';

    public string $school_id = '';

    public string $subsidiary_id = '';

    public string $funding_source_id = '';

    public string $budget_year_id = '';

    /** @var string */
    public string $status = '';

    #[Url(as: 'tab')]
    public string $tab = 'summary';

    public int $perPage = 15;

    public array $sortBy = ['column' => null, 'direction' => 'desc'];

    private const SORTABLE_TRANSACTION_COLUMNS = [
        'number' => ['data_key' => 'id', 'type' => 'numeric'],
        'created_at' => ['data_key' => 'requested_at', 'type' => 'datetime'],
        'school_name' => ['data_key' => 'school_name', 'type' => 'text'],
        'subsidiary_name' => ['data_key' => 'subsidiary_name', 'type' => 'text'],
        'funding_source_name' => ['data_key' => 'funding_source_name', 'type' => 'text'],
        'budget_year_name' => ['data_key' => 'budget_year_name', 'type' => 'text'],
        'status_label' => ['data_key' => 'status_label', 'type' => 'text'],
        'total_quantity' => ['data_key' => 'total_quantity', 'type' => 'numeric'],
        'total_estimated' => ['data_key' => 'total_estimated', 'type' => 'numeric'],
        'total_official' => ['data_key' => 'total_official', 'type' => 'numeric'],
    ];

    private const SORTABLE_SCHOOL_COLUMNS = [
        'school_name' => ['data_key' => 'school_name', 'type' => 'text'],
        'school_npsn' => ['data_key' => 'school_npsn', 'type' => 'text'],
        'total_transactions' => ['data_key' => 'total_transactions', 'type' => 'numeric'],
        'total_quantity' => ['data_key' => 'total_quantity', 'type' => 'numeric'],
        'total_estimated' => ['data_key' => 'total_estimated', 'type' => 'numeric'],
        'total_official' => ['data_key' => 'total_official', 'type' => 'numeric'],
        'completed_count' => ['data_key' => 'completed_count', 'type' => 'numeric'],
    ];

    private const SORTABLE_SUBSIDIARY_COLUMNS = [
        'subsidiary_name' => ['data_key' => 'subsidiary_name', 'type' => 'text'],
        'total_transactions' => ['data_key' => 'total_transactions', 'type' => 'numeric'],
        'total_quantity' => ['data_key' => 'total_quantity', 'type' => 'numeric'],
        'total_estimated' => ['data_key' => 'total_estimated', 'type' => 'numeric'],
        'total_official' => ['data_key' => 'total_official', 'type' => 'numeric'],
        'completed_count' => ['data_key' => 'completed_count', 'type' => 'numeric'],
    ];

    private const SORTABLE_STATUS_COLUMNS = [
        'label' => ['data_key' => 'label', 'type' => 'text'],
        'total_transactions' => ['data_key' => 'total_transactions', 'type' => 'numeric'],
        'total_quantity' => ['data_key' => 'total_quantity', 'type' => 'numeric'],
        'total_estimated' => ['data_key' => 'total_estimated', 'type' => 'numeric'],
        'total_official' => ['data_key' => 'total_official', 'type' => 'numeric'],
    ];

    public function mount(): void
    {
        abort_unless(
            auth()->user()?->isSuperAdmin() || auth()->user()?->isAdmin(),
            403
        );

        $this->period = ReportFilter::isValidPeriod(request()->query('period'))
            ? (string) request()->query('period')
            : ReportFilter::defaultPeriod();

        if ($this->period === ReportFilter::CUSTOM) {
            $this->date_from = (string) request()->query('date_from', '');
            $this->date_to = (string) request()->query('date_to', '');
        }

        $this->school_id = (string) request()->query('school_id', '');
        $this->subsidiary_id = (string) request()->query('subsidiary_id', '');
        $this->funding_source_id = (string) request()->query('funding_source_id', '');
        $this->budget_year_id = (string) request()->query('budget_year_id', '');

        $status = request()->query('status', '');
        $status = is_array($status) ? ($status[0] ?? '') : (string) $status;
        $this->status = in_array($status, ProcurementRequest::reportStatuses(), true) ? $status : '';

        $this->tab = array_key_exists($this->tab, self::TABS) ? $this->tab : 'summary';
    }

    /**
     * Setiap perubahan filter mengembalikan ke halaman pertama & tab transaksi
     * yang paling sering dipakai setelah menyaring.
     */
    public function updated(string $property): void
    {
        if ($property === 'period') {
            $this->reset(['date_from', 'date_to']);
        }

        $this->resetPage();
    }

    public function updatingSortBy(): void
    {
        $this->resetPage();
    }

    public function updatedTab(): void
    {
        $this->sortBy = ['column' => null, 'direction' => 'desc'];
    }

    public function resetFilters(): void
    {
        $this->reset(['period', 'date_from', 'date_to', 'school_id', 'subsidiary_id', 'funding_source_id', 'budget_year_id', 'status']);
        $this->period = ReportFilter::defaultPeriod();
        $this->resetPage();
        $this->info('Filter laporan dikosongkan.');
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return ReportFilter::normalize([
            'period' => $this->period,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'school_id' => $this->school_id,
            'subsidiary_id' => $this->subsidiary_id,
            'funding_source_id' => $this->funding_source_id,
            'budget_year_id' => $this->budget_year_id,
            'status' => $this->status ? [$this->status] : [],
        ]);
    }

    /**
     * URL download yang membawa filter yang sedang aktif.
     */
    public function exportUrl(string $format): string
    {
        $query = array_filter([
            'period' => $this->period,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'school_id' => $this->school_id,
            'subsidiary_id' => $this->subsidiary_id,
            'funding_source_id' => $this->funding_source_id,
            'budget_year_id' => $this->budget_year_id,
            'status' => $this->status ? [$this->status] : [],
        ], fn ($value) => $value !== '' && $value !== [] && $value !== null);

        return route('reports.export.'.$format, $query);
    }

    public function periodLabel(): string
    {
        return ReportFilter::periodLabel($this->filters());
    }

    private function transactionHeaders(): array
    {
        return [
            ['key' => 'no', 'label' => 'No.', 'class' => 'w-14', 'sortable' => false],
            ['key' => 'number', 'label' => 'Nomor Pengajuan', 'sortable' => true],
            ['key' => 'created_at', 'label' => 'Tanggal', 'sortable' => true],
            ['key' => 'school_name', 'label' => 'Sekolah', 'sortable' => true],
            ['key' => 'subsidiary_name', 'label' => 'Anak Perusahaan', 'sortable' => true],
            ['key' => 'funding_source_name', 'label' => 'Sumber Dana', 'sortable' => true],
            ['key' => 'budget_year_name', 'label' => 'Tahun Anggaran', 'sortable' => true],
            ['key' => 'status_label', 'label' => 'Status', 'sortable' => true],
            ['key' => 'total_quantity', 'label' => 'Qty', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_estimated', 'label' => 'Estimasi', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_official', 'label' => 'Resmi', 'sortable' => true, 'class' => 'text-right'],
        ];
    }

    private function schoolHeaders(): array
    {
        return [
            ['key' => 'school_name', 'label' => 'Sekolah', 'sortable' => true],
            ['key' => 'school_npsn', 'label' => 'NPSN', 'sortable' => false],
            ['key' => 'total_transactions', 'label' => 'Transaksi', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_quantity', 'label' => 'Qty', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_estimated', 'label' => 'Estimasi', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_official', 'label' => 'Resmi', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'completed_count', 'label' => 'Selesai', 'sortable' => true, 'class' => 'text-right'],
        ];
    }

    private function subsidiaryHeaders(): array
    {
        return [
            ['key' => 'subsidiary_name', 'label' => 'Anak Perusahaan', 'sortable' => true],
            ['key' => 'total_transactions', 'label' => 'Transaksi', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_quantity', 'label' => 'Qty', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_estimated', 'label' => 'Estimasi', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_official', 'label' => 'Resmi', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'completed_count', 'label' => 'Selesai', 'sortable' => true, 'class' => 'text-right'],
        ];
    }

    private function statusHeaders(): array
    {
        return [
            ['key' => 'label', 'label' => 'Status', 'sortable' => true],
            ['key' => 'total_transactions', 'label' => 'Transaksi', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_quantity', 'label' => 'Qty', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_estimated', 'label' => 'Estimasi', 'sortable' => true, 'class' => 'text-right'],
            ['key' => 'total_official', 'label' => 'Resmi', 'sortable' => true, 'class' => 'text-right'],
        ];
    }

    public function render()
    {
        $filters = $this->filters();
        $summary = ProcurementRequest::reportSummary(ProcurementRequest::forReport($filters));

        $subsidiaryOptions = Subsidiary::orderBy('name')->get()->map(fn (Subsidiary $subsidiary): array => [
            'id' => (string) $subsidiary->id,
            'name' => $subsidiary->name.(! $subsidiary->isActive() ? ' (Nonaktif)' : ''),
        ])->values()->all();

        $sortColumn = $this->sortBy['column'] ?? null;
        $sortDirection = ($this->sortBy['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $bySchool = $this->sortCollection(
            ProcurementRequest::reportBySchool(ProcurementRequest::forReport($filters)),
            $sortColumn,
            $sortDirection,
            self::SORTABLE_SCHOOL_COLUMNS,
        );
        $bySubsidiary = $this->sortCollection(
            ProcurementRequest::reportBySubsidiary(ProcurementRequest::forReport($filters)),
            $sortColumn,
            $sortDirection,
            self::SORTABLE_SUBSIDIARY_COLUMNS,
        );
        $byStatus = $this->sortCollection(
            ProcurementRequest::reportByStatus(ProcurementRequest::forReport($filters)),
            $sortColumn,
            $sortDirection,
            self::SORTABLE_STATUS_COLUMNS,
        );

        return view('livewire.report.report-viewer', [
            'periodPresets' => collect(ReportFilter::periodPresets())
                ->map(fn ($label, $id) => ['id' => $id, 'name' => $label])
                ->values()->all(),
            'statusLabels' => collect(ProcurementRequest::statusLabels())
                ->map(fn ($label, $id) => ['id' => $id, 'name' => $label])
                ->values()->all(),
            'tabs' => self::TABS,
            'schools' => School::orderBy('name')->get()->map(fn ($s) => [
                'id' => (string) $s->id,
                'name' => $s->name,
            ])->values()->all(),
            'subsidiaries' => $subsidiaryOptions,
            'fundingSources' => FundingSource::orderBy('name')->get()->map(fn ($f) => [
                'id' => (string) $f->id,
                'name' => $f->name,
            ])->values()->all(),
            'budgetYears' => BudgetYear::orderByDesc('name')->get()->map(fn ($b) => [
                'id' => (string) $b->id,
                'name' => $b->name,
            ])->values()->all(),
            'summary' => $summary,
            'bySchool' => $bySchool,
            'bySubsidiary' => $bySubsidiary,
            'byStatus' => $byStatus,
            'transactions' => $this->paginateTransactions($filters, $summary),
            'sortBy' => $this->sortBy,
            'transactionHeaders' => $this->transactionHeaders(),
            'schoolHeaders' => $this->schoolHeaders(),
            'subsidiaryHeaders' => $this->subsidiaryHeaders(),
            'statusHeaders' => $this->statusHeaders(),
        ])->layout('layouts.app');
    }

    /**
     * Total baris memakai reportSummary() yang sudah dihitung untuk halaman ini,
     * sehingga tabel detail tidak memerlukan query COUNT kedua.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $summary
     * @return LengthAwarePaginator<int, Collection<int, array<string, mixed>>>
     */
    protected function paginateTransactions(array $filters, array $summary): LengthAwarePaginator
    {
        $page = (int) $this->getPage();
        $perPage = max($this->perPage, 1);
        $sortColumn = $this->sortBy['column'] ?? null;
        $sortDirection = ($this->sortBy['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $allTransactions = ProcurementRequest::reportTransactions(
            ProcurementRequest::forReport($filters),
            PHP_INT_MAX,
            0,
        );

        $allTransactions = collect($allTransactions)->map(function ($row) {
            if (! isset($row['id'])) {
                $row['id'] = $row['uuid'] ?? '';
            }

            return $row;
        })->values()->all();

        if ($sortColumn !== null && array_key_exists($sortColumn, self::SORTABLE_TRANSACTION_COLUMNS)) {
            $meta = self::SORTABLE_TRANSACTION_COLUMNS[$sortColumn];
            $dataKey = $meta['data_key'];
            $type = $meta['type'];
            $ascending = $sortDirection === 'asc';

            $allTransactions = collect($allTransactions)
                ->sortBy(function ($row) use ($dataKey, $type) {
                    $value = data_get($row, $dataKey);

                    return match ($type) {
                        'numeric' => (float) $value,
                        'text' => mb_strtolower((string) $value),
                        'datetime' => $value,
                        default => $value,
                    };
                }, SORT_REGULAR, !$ascending)
                ->values()
                ->all();
        }

        $offset = ($page - 1) * $perPage;
        $paginated = array_slice($allTransactions, $offset, $perPage);

        return new LengthAwarePaginator(
            $paginated,
            count($allTransactions),
            $perPage,
            $page,
            [
                'path' => $this->safePaginatorPath(Paginator::resolveCurrentPath()),
                'pageName' => 'page',
            ]
        );
    }

    /**
     * @param  Collection<int, array<string, mixed>>|array<int, array<string, mixed>>  $data
     * @param  string|null  $sortColumn
     * @param  string  $sortDirection
     * @param  array<string, array{data_key: string, type: string}>  $allowed
     * @return Collection<int, array<string, mixed>>
     */
    private function sortCollection($data, ?string $sortColumn, string $sortDirection, array $allowed): Collection
    {
        $collection = collect($data);

        if ($sortColumn !== null && array_key_exists($sortColumn, $allowed)) {
            $meta = $allowed[$sortColumn];
            $dataKey = $meta['data_key'];
            $type = $meta['type'];

            $collection = $collection->sortBy(function ($row) use ($dataKey, $type) {
                $value = data_get($row, $dataKey);

                return match ($type) {
                    'numeric' => (float) $value,
                    'text' => mb_strtolower((string) $value),
                    'datetime' => $value,
                    default => $value,
                };
            }, SORT_REGULAR, $sortDirection !== 'asc')->values();
        }

        return $collection;
    }

    private function safePaginatorPath(?string $path): string
    {
        if ($path === null || $path === ''
            || str_starts_with($path, 'http://')
            || str_starts_with($path, 'https://')
            || str_starts_with($path, '/')) {
            return $path ?? '/';
        }

        return '/'.$path;
    }
}
