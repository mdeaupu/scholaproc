<?php

namespace App\Livewire\Procurement;

use App\Models\BudgetYear;
use App\Models\FundingSource;
use App\Models\ProcurementRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class ProcurementRequestList extends Component
{
    use Toast, WithPagination;

    public string $search = '';

    public string $filterStatus = '';

    public string $filterBudgetYear = '';

    public string $filterFundingSource = '';

    public bool $confirmingDeleteDraft = false;

    public ?int $targetDraftId = null;

    public string $targetDraftNumber = '';

    private const SORTABLE_COLUMNS = [
        'procurement_requests.id',
        'procurement_requests.created_at',
        'package_categories.name',
        'funding_sources.name',
        'budget_years.name',
        'procurement_requests.status',
        'procurement_requests.grand_total',
    ];

    public array $sortBy = ['column' => 'created_at', 'direction' => 'desc'];

    public function mount(): void
    {
        if (session()->has('toast_success')) {
            $this->success(
                title: 'Berhasil!',
                description: session('toast_success'),
                position: 'toast-top toast-end',
                icon: 'o-check-circle',
                css: 'alert-success'
            );
        }
    }

    protected function getListeners(): array
    {
        $user = auth()->user();
        $channels = [];

        if ($user?->isAdmin() || $user?->isSuperAdmin()) {
            $channels['echo-private:procurement-list.admin,ProcurementUpdated'] = 'refreshList';
        } elseif ($user?->isSchool() && $user->school_id) {
            $channels["echo-private:procurement-list.school.{$user->school_id},ProcurementUpdated"] = 'refreshList';
        }

        return array_merge(parent::getListeners(), $channels);
    }

    public function refreshList(): void
    {
        // Sengaja kosong: pemanggilan method Livewire otomatis memicu re-render query terbaru
        // tanpa mereset halaman paginasi maupun filter yang sedang dipilih user.
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterBudgetYear(): void
    {
        $this->resetPage();
    }

    public function updatingFilterFundingSource(): void
    {
        $this->resetPage();
    }

    public function updatingSortBy(): void
    {
        $this->resetPage();
    }

    public function confirmDeleteDraft(int $id): void
    {
        $user = auth()->user();
        abort_unless($user->isSchool(), 403);

        $request = $this->schoolRequests()
            ->where('procurement_requests.status', ProcurementRequest::STATUS_DRAFT)
            ->findOrFail($id);

        $this->targetDraftId = $request->id;
        $this->targetDraftNumber = 'PGN-'.$request->created_at->format('Y').'-'
            .str_pad((string) $request->id, 4, '0', STR_PAD_LEFT);
        $this->confirmingDeleteDraft = true;
    }

    public function deleteConfirmed(): void
    {
        abort_unless($this->targetDraftId !== null, 404);

        $this->delete($this->targetDraftId);
    }

    public function delete(int $id): void
    {
        $user = auth()->user();
        abort_unless($user->isSchool(), 403);

        $request = $this->schoolRequests()
            ->where('procurement_requests.status', ProcurementRequest::STATUS_DRAFT)
            ->findOrFail($id);

        DB::transaction(function () use ($request): void {
            $request->items->each(fn ($item) => $item->delete());
            $request->delete();
        });

        $this->confirmingDeleteDraft = false;
        $this->targetDraftId = null;
        $this->targetDraftNumber = '';
        $this->success('Draft pengajuan berhasil dihapus.');
    }

    public function render()
    {
        $baseQuery = $this->visibleRequests();
        $statusCounts = (clone $baseQuery)
            ->selectRaw('procurement_requests.status, COUNT(*) as aggregate')
            ->groupBy('procurement_requests.status')
            ->pluck('aggregate', 'procurement_requests.status');

        $rawColumn = $this->sortBy['column'] ?? null;
        $sortColumn = $rawColumn === 'number'
            ? 'procurement_requests.id'
            : ($rawColumn === 'created_at'
                ? 'procurement_requests.created_at'
                : (in_array($rawColumn, self::SORTABLE_COLUMNS, true) ? $rawColumn : 'procurement_requests.created_at'));
        $sortDirection = ($this->sortBy['direction'] ?? null) === 'asc' ? 'asc' : 'desc';

        $requests = (clone $baseQuery)
            ->select('procurement_requests.*')
            ->with(['packageCategory', 'fundingSource', 'budgetYear'])
            ->withSum('items as estimated_subtotal', DB::raw('quantity * estimated_price'))
            ->when($this->filterStatus !== '', fn (Builder $query) => $query->where('procurement_requests.status', $this->filterStatus))
            ->when($this->filterBudgetYear !== '', fn (Builder $query) => $query->where('budget_year_id', $this->filterBudgetYear))
            ->when($this->filterFundingSource !== '', fn (Builder $query) => $query->where('funding_source_id', $this->filterFundingSource))
            ->when($this->search !== '', function (Builder $query): void {
                $raw = trim($this->search);
                // Bersihkan awalan '#' dan spasi jika user menempel format nomor seperti '#PGN-2026-0016'.
                $term = ltrim($raw, '# ');

                // Jika input hanya '#' atau kosong setelah dibersihkan, abaikan filter pencarian.
                if ($term === '') {
                    return;
                }

                $escaped = addcslashes($term, '%_\\');
                $query->where(function (Builder $q) use ($escaped): void {
                    $q->where($q->qualifyColumn('uuid'), 'like', '%'.$escaped.'%')
                        ->orWhere($q->qualifyColumn('schools.name'), 'like', '%'.$escaped.'%')
                        ->orWhereHas('packageCategory', fn (Builder $categoryQuery) => $categoryQuery->where('name', 'like', '%'.$escaped.'%'));

                    // Format nomor pengadaan secara parsial: PGN-YYYY-NNNN (dibentuk dari created_at dan id)
                    $createdAtCol = $q->qualifyColumn('created_at');
                    $idCol = $q->qualifyColumn('id');
                    $pgnExpression = DB::getDriverName() === 'sqlite'
                        ? "('PGN-' || strftime('%Y', {$createdAtCol}) || '-' || printf('%04d', {$idCol}))"
                        : "CONCAT('PGN-', YEAR({$createdAtCol}), '-', LPAD({$idCol}, 4, '0'))";
                    $q->orWhereRaw("{$pgnExpression} LIKE ?", ['%'.$escaped.'%']);

                    // Input angka murni: cocokkan ID secara langsung
                    if (ctype_digit($escaped)) {
                        $q->orWhere($idCol, (int) $escaped);
                    }
                });
            })
            ->orderBy($sortColumn, $sortDirection)
            ->paginate(10);

        $firstItem = $requests->firstItem();
        if ($firstItem !== null) {
            $requests->getCollection()->each(function ($request, int $index) use ($firstItem) {
                $request->setAttribute('row_no', $firstItem + $index);
            });
        }

        return view('livewire.procurement.procurement-request-list', [
            'requests' => $requests,
            'stats' => [
                'total' => $statusCounts->sum(),
                'draft' => (int) ($statusCounts[ProcurementRequest::STATUS_DRAFT] ?? 0),
                'submitted' => (int) ($statusCounts[ProcurementRequest::STATUS_SUBMITTED] ?? 0),
                'needs_revision' => (int) ($statusCounts[ProcurementRequest::STATUS_NEEDS_REVISION] ?? 0),
                'price_agreed' => (int) ($statusCounts[ProcurementRequest::STATUS_PRICE_AGREED] ?? 0),
                'completed' => (int) ($statusCounts[ProcurementRequest::STATUS_COMPLETED] ?? 0),
            ],
            'statusOptions' => ProcurementRequest::STATUS_LABELS,
            'budgetYears' => BudgetYear::query()->orderByDesc('start_date')->get(['id', 'name']),
            'fundingSources' => FundingSource::query()->orderBy('name')->get(['id', 'name']),
        ])->layout('layouts.app');
    }

    private function visibleRequests(): Builder
    {
        $user = auth()->user();
        $query = ProcurementRequest::query()
            ->leftJoin('schools', 'schools.id', '=', 'procurement_requests.school_id')
            ->leftJoin('package_categories', 'package_categories.id', '=', 'procurement_requests.package_category_id')
            ->leftJoin('funding_sources', 'funding_sources.id', '=', 'procurement_requests.funding_source_id')
            ->leftJoin('budget_years', 'budget_years.id', '=', 'procurement_requests.budget_year_id');

        if ($user->isSchool()) {
            $schoolId = auth()->user()->school_id;

            return $query->when($schoolId, fn (Builder $query) => $query->where('school_id', $schoolId))
                ->when(! $schoolId, fn (Builder $query) => $query->whereRaw('1 = 0'));
        }

        return $query;
    }

    private function schoolRequests(): Builder
    {
        $schoolId = auth()->user()->school_id;

        return ProcurementRequest::query()
            ->leftJoin('schools', 'schools.id', '=', 'procurement_requests.school_id')
            ->leftJoin('package_categories', 'package_categories.id', '=', 'procurement_requests.package_category_id')
            ->leftJoin('funding_sources', 'funding_sources.id', '=', 'procurement_requests.funding_source_id')
            ->leftJoin('budget_years', 'budget_years.id', '=', 'procurement_requests.budget_year_id')
            ->select('procurement_requests.*')
            ->when($schoolId, fn (Builder $query) => $query->where('school_id', $schoolId))
            ->when(! $schoolId, fn (Builder $query) => $query->whereRaw('1 = 0'));
    }
}
