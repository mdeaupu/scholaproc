<?php

namespace App\Livewire\Dashboard;

use App\Models\Notification;
use App\Models\ProcurementDocument;
use App\Models\PackageCategory;
use App\Models\ProcurementNegotiation;
use App\Models\ProcurementRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class SchoolDashboard extends Component
{
    private const CATEGORY_COLORS = [
        '#2563EB',
        '#F97316',
        '#38BDF8',
        '#14B8A6',
        '#8B5CF6',
        '#FACC15',
        '#F472B6',
        '#94A3B8',
    ];

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    /** @var array<string, mixed> Pengaturan chart tren (Chart.js) untuk x-mary-chart. */
    public array $trendChart = [];

    /** @var array<string, mixed> Pengaturan chart donut kategori (Chart.js) untuk x-mary-chart. */
    public array $categoryChart = [];

    public function resetFilters(): void
    {
        $this->reset(['dateFrom', 'dateTo']);
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $school = $user->school;

        $schoolRequests = $school
            ? $school->procurementRequests()->inPeriod($this->dateFrom, $this->dateTo)
            : ProcurementRequest::whereKey(-1);

        $inProcessStatuses = [
            ProcurementRequest::STATUS_PRICE_AGREED,
            ProcurementRequest::STATUS_PROCESSING,
            ProcurementRequest::STATUS_PARTIALLY_RECEIVED,
            ProcurementRequest::STATUS_RECEIVED,
            ProcurementRequest::STATUS_INVOICED,
            ProcurementRequest::STATUS_PAYMENT_PENDING,
        ];

        $statusCounts = (clone $schoolRequests)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        if ($school) {
            $negotiationBase = ProcurementNegotiation::pending()
                ->offeredBy(ProcurementNegotiation::OFFERED_BY_CV)
                ->whereHas('procurementRequest', fn ($query) => $query->where('school_id', $school->id));

            $pendingNegotiationCount = $negotiationBase->count();
            $pendingNegotiationItems = $negotiationBase
                ->with(['procurementRequestItem', 'procurementRequest.subsidiary'])
                ->latest()
                ->take(5)
                ->get();
        } else {
            $pendingNegotiationCount = 0;
            $pendingNegotiationItems = collect();
        }
        $trendLabels = [];
        $trendCounts = [];
        $trendAmounts = [];

        $trendStart = Carbon::now()->subMonthsNoOverflow(5)->startOfMonth();
        $trendEnd = Carbon::now()->endOfMonth();

        $trendRows = collect();
        if ($school) {
            $driver = DB::connection()->getDriverName();
            $createdAt = $schoolRequests->getQuery()->qualifyColumn('created_at');
            $dateExpr = $driver === 'sqlite'
                ? "strftime('%Y-%m', {$createdAt})"
                : "DATE_FORMAT({$createdAt}, '%Y-%m')";

            $trendRows = (clone $schoolRequests)
                ->selectRaw(
                    "{$dateExpr} as ym, ".
                    'COUNT(DISTINCT procurement_requests.id) as cnt, '.
                    "SUM(CASE WHEN procurement_requests.status NOT IN ('draft','rejected','cancelled') ".
                    'THEN COALESCE(procurement_request_items.quantity, 0) * COALESCE(procurement_request_items.estimated_price, 0) '.
                    'ELSE 0 END) as est_total'
                )
                ->join(
                    'procurement_request_items',
                    'procurement_request_items.procurement_request_id',
                    '=',
                    'procurement_requests.id',
                    'left'
                )
                ->whereBetween('procurement_requests.created_at', [
                    $trendStart->toDateTimeString(),
                    $trendEnd->toDateTimeString(),
                ])
                ->groupBy('ym')
                ->get()
                ->keyBy('ym');
        }

        foreach (range(5, 0) as $monthsAgo) {
            $monthStart = Carbon::now()->subMonthsNoOverflow($monthsAgo)->startOfMonth();
            $ym = $monthStart->format('Y-m');

            $trendLabels[] = $monthStart->copy()->locale('id')->isoFormat('MMM YYYY');

            $row = $trendRows->get($ym);
            $trendCounts[] = (int) ($row->cnt ?? 0);
            $trendAmounts[] = (float) ($row->est_total ?? 0);
        }

        // Pengelompokan per kategori paket (null → Lainnya).
        $categoryTotals = (clone $schoolRequests)
            ->selectRaw('COALESCE(package_category_id, 0) AS category_id, COUNT(*) AS total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $categoryNames = PackageCategory::pluck('name', 'id');
        $categoryGrandTotal = (int) $categoryTotals->sum();
        $categoryDivisor = max(1, $categoryGrandTotal);

        $categoryBreakdown = $categoryTotals
            ->map(fn ($total, $categoryId) => [
                'name' => $categoryNames[$categoryId] ?? 'Lainnya',
                'count' => (int) $total,
                'percentage' => round(((int) $total / $categoryDivisor) * 100, 1),
            ])
            ->sortByDesc('count')
            ->values();

        $categoryColors = [];
        foreach ($categoryBreakdown as $index => $category) {
            $categoryColors[] = self::CATEGORY_COLORS[$index % count(self::CATEGORY_COLORS)];
        }

        $this->trendChart = [
            'type' => 'bar',
            'data' => [
                'labels' => $trendLabels,
                'datasets' => [
                    [
                        'type' => 'bar',
                        'label' => 'Jumlah Pengadaan',
                        'data' => $trendCounts,
                        'backgroundColor' => '#93C5FD',
                        'borderRadius' => 6,
                        'yAxisID' => 'y',
                        'order' => 2,
                    ],
                    [
                        'type' => 'line',
                        'label' => 'Total Nilai (Rp juta)',
                        'data' => array_map(fn ($amount) => round($amount / 1_000_000, 1), $trendAmounts),
                        'borderColor' => '#2563EB',
                        'backgroundColor' => '#2563EB',
                        'yAxisID' => 'y1',
                        'tension' => 0.35,
                        'pointRadius' => 3,
                        'order' => 1,
                    ],
                ],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'interaction' => ['mode' => 'index', 'intersect' => false],
                'plugins' => ['legend' => ['display' => false]],
                'scales' => [
                    'y' => [
                        'position' => 'left',
                        'ticks' => ['precision' => 0, 'color' => '#6B7280'],
                        'grid' => ['color' => '#F3F4F6'],
                    ],
                    'y1' => [
                        'position' => 'right',
                        'ticks' => ['color' => '#6B7280'],
                        'grid' => ['drawOnChartArea' => false],
                    ],
                    'x' => ['ticks' => ['color' => '#6B7280']],
                ],
            ],
        ];

        $this->categoryChart = [
            'type' => 'doughnut',
            'data' => [
                'labels' => $categoryBreakdown->pluck('name')->all(),
                'datasets' => [[
                    'data' => $categoryBreakdown->pluck('count')->all(),
                    'backgroundColor' => $categoryColors,
                    'borderWidth' => 0,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'cutout' => '72%',
                'plugins' => ['legend' => ['display' => false]],
            ],
        ];

        return view('livewire.dashboard.school-dashboard', [
            'schoolName' => $school?->name ?? 'Sekolah Belum Terpilih',
            'activeCount' => (int) $statusCounts->filter(fn ($v, $k) => in_array($k, ProcurementRequest::ACTIVE_STATUSES))->sum(),
            'completedCount' => (int) ($statusCounts[ProcurementRequest::STATUS_COMPLETED] ?? 0),
            'pendingNegotiationCount' => $pendingNegotiationCount,
            'paymentPendingCount' => (int) (($statusCounts[ProcurementRequest::STATUS_INVOICED] ?? 0) + ($statusCounts[ProcurementRequest::STATUS_PAYMENT_PENDING] ?? 0)),
            'recentRequests' => (clone $schoolRequests)->with(['items', 'packageCategory'])->latest()->take(5)->get(),
            'recentDocuments' => $school
                ? ProcurementDocument::whereHas('procurementRequest', fn ($query) => $query->where('school_id', $school->id))
                    ->with('procurementRequest')
                    ->whereNotNull('issued_at')
                    ->latest('issued_at')
                    ->take(5)
                    ->get()
                : collect(),
            'recentNotifications' => $school
                ? Notification::whereHas('procurementRequest', fn ($query) => $query->where('school_id', $school->id))
                    ->latest()
                    ->take(5)
                    ->get()
                : collect(),
            'totalRequests' => (int) $statusCounts->sum(),
            'negotiationWaitingCount' => (int) ($statusCounts[ProcurementRequest::STATUS_NEGOTIATION] ?? 0),
            'inProcessCount' => (int) $statusCounts->filter(fn ($v, $k) => in_array($k, $inProcessStatuses))->sum(),
            'trendLabels' => $trendLabels,
            'trendCounts' => $trendCounts,
            'trendAmounts' => $trendAmounts,
            'categoryBreakdown' => $categoryBreakdown,
            'categoryColors' => $categoryColors,
            'categoryGrandTotal' => $categoryGrandTotal,
            'pendingNegotiationItems' => $pendingNegotiationItems,
            'todayLabel' => Carbon::now()->locale('id')->isoFormat('dddd, D MMMM YYYY'),
        ])->layout('layouts.app');
    }
}
