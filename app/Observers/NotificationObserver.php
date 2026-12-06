<?php

namespace App\Observers;

use App\Events\ProcurementUpdated;
use App\Jobs\SendEmailNotification;
use App\Jobs\SendWhatsAppNotification;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class NotificationObserver
{
    public function created(Notification $notification): void
    {
        if ($notification->procurement_request_id && in_array($notification->event_type, Notification::SCHOOL_EVENTS, true)) {
            $procurement = $notification->procurementRequest;

            if ($procurement) {
                try {
                    ProcurementUpdated::dispatch(
                        procurementId: $notification->procurement_request_id,
                        schoolId: $procurement->school_id,
                        status: $notification->event_type,
                        eventAction: 'notification_created',
                        updatedBy: $notification->triggered_by,
                    );
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim broadcast notifikasi baru', [
                        'notification_id' => $notification->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        if ($notification->status !== Notification::STATUS_PENDING) {
            return;
        }

        if ($notification->channel === Notification::CHANNEL_WHATSAPP) {
            if (config('waha.sync', true)) {
                try {
                    SendWhatsAppNotification::dispatchSync($notification);
                } catch (\Throwable $e) {
                    $notification->markFailed($e->getMessage());
                }
            } else {
                SendWhatsAppNotification::dispatch($notification)->onQueue('default');
            }
        } elseif ($notification->channel === Notification::CHANNEL_EMAIL) {
            if (config('mail.sync', true)) {
                try {
                    SendEmailNotification::dispatchSync($notification);
                } catch (\Throwable $e) {
                    $notification->markFailed($e->getMessage());
                }
            } else {
                SendEmailNotification::dispatch($notification)->onQueue('default');
            }
        }
    }
}
