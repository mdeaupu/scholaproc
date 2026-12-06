<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class ProcurementUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public int $procurementId,
        public ?int $schoolId,
        public string $status,
        public string $eventAction,
        public ?int $updatedBy = null,
        public ?string $broadcastChannel = null,
    ) {}

    public function broadcastOn(): array
    {
        // Saat broadcastChannel ditentukan, siarkan hanya ke channel tersebut
        // (dipakai oleh notifikasi in_app agar tidak double-render di frontend).
        if ($this->broadcastChannel !== null) {
            return [new PrivateChannel($this->broadcastChannel)];
        }

        $channels = [
            new PrivateChannel("procurement.{$this->procurementId}"),
            new PrivateChannel('procurement-list.admin'),
        ];

        if ($this->schoolId !== null) {
            $channels[] = new PrivateChannel("procurement-list.school.{$this->schoolId}");
        }

        return $channels;
    }

    public function broadcastWith(): array
    {
        return [
            'procurement_id' => $this->procurementId,
            'school_id' => $this->schoolId,
            'status' => $this->status,
            'event_action' => $this->eventAction,
            'updated_by' => $this->updatedBy,
        ];
    }
}
