<?php

namespace App\Observers;

use App\Events\ProcurementUpdated;
use App\Models\ProcurementNegotiation;
use Illuminate\Support\Facades\Log;

class ProcurementNegotiationObserver
{
    public function created(ProcurementNegotiation $negotiation): void
    {
        \Log::info('Negotiation offer created', [
            'item_id' => $negotiation->procurement_request_item_id,
            'round' => $negotiation->round_number,
            'offered_by' => $negotiation->offered_by,
            'price' => $negotiation->offered_price,
            'user_id' => $negotiation->user_id,
        ]);

        $procurementRequest = $negotiation->procurementRequestItem->procurementRequest;

        if ($procurementRequest) {
            $procurementRequest->notifyNegotiationOffer(
                $negotiation->procurementRequestItem,
                $negotiation
            );
        }

        $this->broadcastNegotiation($negotiation, 'negotiation_offer');
    }

    public function updated(ProcurementNegotiation $negotiation): void
    {
        if ($negotiation->isDirty('status') && $negotiation->isSettled()) {
            \Log::info('Negotiation settled', [
                'item_id' => $negotiation->procurement_request_item_id,
                'round' => $negotiation->round_number,
                'status' => $negotiation->status,
                'price' => $negotiation->offered_price,
            ]);

            $procurementRequest = $negotiation->procurementRequestItem->procurementRequest;

            if ($procurementRequest) {
                $action = $negotiation->status === ProcurementNegotiation::STATUS_ACCEPTED
                    ? 'accepted'
                    : 'rejected';

                $procurementRequest->notifyNegotiationDecided(
                    $negotiation->procurementRequestItem,
                    $negotiation,
                    $action
                );
            }

            $this->broadcastNegotiation($negotiation, 'negotiation_settled');
        }
    }

    private function broadcastNegotiation(ProcurementNegotiation $negotiation, string $eventAction): void
    {
        $procurementRequest = $negotiation->procurementRequestItem->procurementRequest;

        if (! $procurementRequest) {
            return;
        }

        try {
            \App\Events\ProcurementUpdated::dispatch(
                procurementId: $procurementRequest->id,
                schoolId: $procurementRequest->school_id,
                status: $procurementRequest->status,
                eventAction: $eventAction,
                updatedBy: $negotiation->user_id,
            );
        } catch (\Throwable $e) {
            \Log::warning('Gagal mengirim broadcast negosiasi', [
                'request_id' => $procurementRequest->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
