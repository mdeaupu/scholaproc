<?php

namespace App\Livewire\Dashboard;

use App\Models\ProcurementNegotiation;
use App\Models\ProcurementRequest;
use Livewire\Component;

class AdminDashboard extends Component
{
    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public function resetFilters(): void
    {
        $this->reset(['dateFrom', 'dateTo']);
    }

    public function render()
    {
        $filteredRequests = fn () => ProcurementRequest::query()
            ->inPeriod($this->dateFrom, $this->dateTo);

        $pendingNegotiationsQuery = ProcurementNegotiation::pending()
            ->offeredBy(ProcurementNegotiation::OFFERED_BY_SCHOOL);

        $statusCounts = $filteredRequests()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('livewire.dashboard.admin-dashboard', [
            'pendingVerifications' => $filteredRequests()
                ->submitted()
                ->with('school')
                ->latest()
                ->limit(10)
                ->get(),
            'pendingVerificationCount' => (int) ($statusCounts[ProcurementRequest::STATUS_SUBMITTED] ?? 0),
            'totalActiveProcesses' => (int) $statusCounts->filter(fn ($v, $k) => in_array($k, ProcurementRequest::ACTIVE_STATUSES))->sum(),
            'pendingNegotiations' => (clone $pendingNegotiationsQuery)
                ->with(['procurementRequest.school', 'user'])
                ->latest()
                ->limit(5)
                ->get(),
            'pendingNegotiationCount' => (clone $pendingNegotiationsQuery)->count(),
            'processingCount' => (int) ($statusCounts[ProcurementRequest::STATUS_PROCESSING] ?? 0),
            'partiallyReceivedCount' => (int) ($statusCounts[ProcurementRequest::STATUS_PARTIALLY_RECEIVED] ?? 0),
            'receivedCount' => (int) ($statusCounts[ProcurementRequest::STATUS_RECEIVED] ?? 0),
            'invoicedCount' => (int) ($statusCounts[ProcurementRequest::STATUS_INVOICED] ?? 0),
            'paymentPendingCount' => (int) ($statusCounts[ProcurementRequest::STATUS_PAYMENT_PENDING] ?? 0),
            'disputedCount' => (int) ($statusCounts[ProcurementRequest::STATUS_DISPUTED] ?? 0),
        ])->layout('layouts.app');
    }
}
