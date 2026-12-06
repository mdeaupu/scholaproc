<?php

namespace App\Console\Commands;

use App\Jobs\SendEmailNotification;
use App\Jobs\SendWhatsAppNotification;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class RecoverStuckNotifications extends Command
{
    protected $signature = 'notifications:recover {--minutes=10 : Consider notifications stuck after this many minutes} {--max-retries=3 : Max retry attempts before marking as failed}';

    protected $description = 'Retry atau force-fail notifikasi yang stuck di status pending';

    public function handle(): int
    {
        $minutes = (int) $this->option('minutes');
        $maxRetries = (int) $this->option('max-retries');
        $cutoff = now()->subMinutes($minutes);

        $stuckNotifications = Notification::pending()
            ->where('created_at', '<', $cutoff)
            ->with('procurementRequest')
            ->get();

        $retried = 0;
        $failed = 0;

        foreach ($stuckNotifications as $notification) {
            // in_app tidak pernah direcover melalui command ini
            if ($notification->channel === Notification::CHANNEL_IN_APP) {
                continue;
            }

            if ($notification->channel === Notification::CHANNEL_WHATSAPP) {
                $isValidAudience = $notification->recipient === Notification::AUDIENCE_SCHOOL
                    || $notification->procurementRequest?->school?->phone_number === $notification->recipient;
                $isValidEvent = in_array(
                    $notification->event_type,
                    [...NotificationService::WHATSAPP_REALTIME_EVENTS, 'school_reminder_digest'],
                    true
                );

                // Kebijakan anti-ban: WA hanya untuk sekolah dan event yang diizinkan
                if (! $isValidAudience || ! $isValidEvent) {
                    $notification->markFailed('Dibatalkan otomatis: tidak memenuhi kebijakan pengiriman WhatsApp sekolah.');
                    $failed++;

                    continue;
                }

                $retryCount = $notification->meta['retry_count'] ?? 0;
                if ($retryCount >= $maxRetries) {
                    $notification->markFailed('Auto-failed: exceeded max retries after being stuck');
                    $failed++;

                    continue;
                }

                $notification->update([
                    'meta' => array_merge($notification->meta ?? [], ['retry_count' => $retryCount + 1]),
                ]);

                if (config('services.waha.enabled', false)) {
                    SendWhatsAppNotification::dispatch($notification)
                        ->delay(now()->addSeconds(random_int(3, 6)));
                }

                $retried++;
            } elseif ($notification->channel === Notification::CHANNEL_EMAIL) {
                $retryCount = $notification->meta['retry_count'] ?? 0;
                if ($retryCount >= $maxRetries) {
                    $notification->markFailed('Auto-failed: exceeded max retries after being stuck');
                    $failed++;

                    continue;
                }

                $notification->update([
                    'meta' => array_merge($notification->meta ?? [], ['retry_count' => $retryCount + 1]),
                ]);

                if (config('mail.email_notifications_enabled', false)) {
                    SendEmailNotification::dispatch($notification);
                }

                $retried++;
            }
        }

        $this->info("Recovery selesai: {$retried} notifikasi diretry, {$failed} notifikasi di-force-fail.");

        return Command::SUCCESS;
    }
}
