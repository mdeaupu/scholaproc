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
        // in_app: langsung broadcast ProcurementUpdated, tanpa dispatch job WA/Email.
        if ($notification->channel === Notification::CHANNEL_IN_APP) {
            $procurement = $notification->procurementRequest;

            if ($procurement) {
                $schoolId = $procurement->school_id;
                $broadcastChannel = $notification->recipient === Notification::AUDIENCE_SCHOOL
                    ? "procurement-list.school.{$schoolId}"
                    : 'procurement-list.admin';

                try {
                    ProcurementUpdated::dispatch(
                        procurementId: $notification->procurement_request_id,
                        schoolId: $schoolId,
                        status: $notification->event_type,
                        eventAction: 'notification_created',
                        updatedBy: $notification->triggered_by,
                        broadcastChannel: $broadcastChannel,
                    );
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim broadcast notifikasi baru', [
                        'notification_id' => $notification->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return;
        }

        // WhatsApp: dispatch job hanya jika waha.enabled, tanpa broadcast ganda,
        // dengan jeda ringan agar tidak menembak bersamaan ke WAHA (anti-spam).
        if ($notification->channel === Notification::CHANNEL_WHATSAPP) {
            if (config('services.waha.enabled', true)) {
                if (config('waha.sync', true)) {
                    try {
                        SendWhatsAppNotification::dispatchSync($notification);
                    } catch (\Throwable $e) {
                        $notification->markFailed($e->getMessage());
                    }
                } else {
                    SendWhatsAppNotification::dispatch($notification)
                        ->onQueue('default')
                        ->delay(now()->addSeconds(random_int(3, 6)));
                }
            }

            return;
        }

        // Email: dispatch job hanya jika flag email notifications aktif.
        if ($notification->channel === Notification::CHANNEL_EMAIL) {
            if (config('mail.email_notifications_enabled', false)) {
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

            return;
        }
    }
}
