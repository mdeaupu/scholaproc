<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\ProcurementRequest;
use App\Services\NotificationContentBuilder;
use Illuminate\Console\Command;

class SendSchoolProcurementReminders extends Command
{
    protected $signature = 'notifications:send-school-reminders';

    protected $description = 'Kirim pengingat harian via WhatsApp ke sekolah dengan notifikasi in_app unread > 24 jam';

    // Event yang masih menunggu aksi sekolah (layak pengingat)
    protected const WAITING_EVENTS = [
        'needs_revision',
        'negotiation_started',
        'negotiation_offer',
        'price_agreed',
        'delivery_recorded',
    ];

    // Status yang menandakan pengadaan sudah tidak aktif (dikecualikan dari pengingat)
    protected const INACTIVE_STATUSES = [
        ProcurementRequest::STATUS_COMPLETED,
        ProcurementRequest::STATUS_CANCELLED,
        ProcurementRequest::STATUS_REJECTED,
    ];

    public function handle(): int
    {
        if (! config('services.waha.enabled', false)) {
            $this->info('WhatsApp tidak aktif (services.waha.enabled = false). Perintah dilewati.');

            return 0;
        }

        $notifications = Notification::inApp()
            ->where('recipient', Notification::AUDIENCE_SCHOOL)
            ->whereNull('read_at')
            ->whereNull('reminded_at')
            ->where('created_at', '<=', now()->subHours(24))
            ->whereIn('event_type', self::WAITING_EVENTS)
            ->whereHas('procurementRequest', function ($q): void {
                $q->whereNotIn('status', self::INACTIVE_STATUSES);
            })
            ->with('procurementRequest')
            ->get();

        if ($notifications->isEmpty()) {
            $this->info('Tidak ada notifikasi in_app sekolah yang perlu pengingat.');

            return 0;
        }

        // Kelompokkan per school_id, dedup procurement_request_id
        $grouped = $notifications->groupBy(function ($n): string {
            return $n->procurementRequest->school_id;
        });

        $remindedCount = 0;
        $schoolCount = 0;

        foreach ($grouped as $schoolId => $notifs) {
            $school = $notifs->first()->procurementRequest->school;
            $phone = $school->phone_number ?? null;

            if (! $phone) {
                $this->warn("Sekolah ID {$schoolId} tidak memiliki nomor WA, dilewati.");

                continue;
            }

            // Dedup per procurement_request_id
            $deduped = $notifs->unique('procurement_request_id')->values();

            $message = NotificationContentBuilder::buildSchoolReminderDigest(
                $deduped->map(function ($n): array {
                    return [
                        'procurementRequest' => $n->procurementRequest,
                        'event_type' => $n->event_type,
                        'hours_overdue' => now()->diffInHours($n->created_at),
                    ];
                })->toArray()
            );

            // Buat record WA untuk sekolah
            Notification::create([
                'procurement_request_id' => null,
                'event_type' => 'school_reminder_digest',
                'triggered_by' => null,
                'channel' => Notification::CHANNEL_WHATSAPP,
                'recipient' => Notification::AUDIENCE_SCHOOL,
                'message_content' => $message,
                'status' => Notification::STATUS_PENDING,
                'meta' => [
                    'school_id' => $schoolId,
                    'digest_count' => $deduped->count(),
                ],
            ]);

            // Tandai reminded_at pada semua in_app sekolah yang dirangkum
            Notification::inApp()
                ->where('procurement_request_id', $deduped->pluck('procurement_request_id'))
                ->where('recipient', Notification::AUDIENCE_SCHOOL)
                ->whereNull('read_at')
                ->whereNull('reminded_at')
                ->update(['reminded_at' => now()]);

            $schoolCount++;
            $remindedCount += $deduped->count();

            $this->info("Pengingat dikirim ke sekolah ID {$schoolId} ({$deduped->count()} pengadaan).");
        }

        $this->info("Selesai: {$schoolCount} sekolah, {$remindedCount} pengadaan diingatkan.");

        return 0;
    }
}
