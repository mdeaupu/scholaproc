<?php

namespace App\Observers;

use App\Events\ProcurementUpdated;
use App\Models\ProcurementRequest;
use Illuminate\Support\Facades\Log;

class ProcurementRequestObserver
{
    public function created(ProcurementRequest $request): void
    {
        try {
            ProcurementUpdated::dispatch(
                procurementId: $request->id,
                schoolId: $request->school_id,
                status: $request->status,
                eventAction: 'draft_saved',
                updatedBy: null,
            );
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim broadcast draft_saved', [
                'request_id' => $request->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function updated(ProcurementRequest $request): void
    {
        if (! $request->isDirty(['status', 'subsidiary_id', 'payment_confirmed_at'])) {
            return;
        }

        try {
            ProcurementUpdated::dispatch(
                procurementId: $request->id,
                schoolId: $request->school_id,
                status: $request->status,
                eventAction: 'status_changed',
                updatedBy: null,
            );
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim broadcast status_changed', [
                'request_id' => $request->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
