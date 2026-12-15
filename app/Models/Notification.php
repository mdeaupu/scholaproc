<?php

namespace App\Models;

use App\Jobs\SendEmailNotification;
use App\Jobs\SendWhatsAppNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    public const CHANNEL_WHATSAPP = 'whatsapp';

    public const CHANNEL_EMAIL = 'email';

    public const CHANNEL_IN_APP = 'in_app';

    public const AUDIENCE_SCHOOL = 'school';

    public const AUDIENCE_INTERNAL = 'internal';

    public const STATUS_PENDING = 'pending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const SCHOOL_EVENTS = [
        'verified',
        'rejected',
        'needs_revision',
        'subsidiary_assigned',
        'negotiation_offer',
        'negotiation_accepted',
        'negotiation_rejected',
        'items_prepared',
        'receipt_verified',
        'record_payment',
        'confirm_payment',
        'completed',
        'document_generated',
        'processing_started',
        'delivery_recorded',
        'price_agreed',
        'receipt_issue_resolved',
        'cancelled',
    ];

    protected $fillable = [
        'procurement_request_id',
        'event_type',
        'triggered_by',
        'channel',
        'recipient',
        'message_content',
        'status',
        'error_message',
        'sent_at',
        'read_at',
        'reminded_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'read_at' => 'datetime',
            'reminded_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    // ─── Relationships ──────────────────────────────────────────────

    public function procurementRequest(): BelongsTo
    {
        return $this->belongsTo(ProcurementRequest::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    // ─── Scopes ─────────────────────────────────────────────────────

    public function scopeByChannel(Builder $query, string $channel): Builder
    {
        return $query->where('channel', $channel);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SENT);
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    public function scopeForProcurement(Builder $query, int $procurementRequestId): Builder
    {
        return $query->where('procurement_request_id', $procurementRequestId);
    }

    public function scopeByEventType(Builder $query, string $eventType): Builder
    {
        return $query->where('event_type', $eventType);
    }

    public function scopeInApp(Builder $query): Builder
    {
        return $query->where('channel', self::CHANNEL_IN_APP);
    }

    public function scopeForSchool(Builder $query, int $schoolId): Builder
    {
        return $query->inApp()
            ->where('recipient', self::AUDIENCE_SCHOOL)
            ->whereHas('procurementRequest', function (Builder $q) use ($schoolId): void {
                $q->where('school_id', $schoolId);
            });
    }

    public function scopeForInternal(Builder $query): Builder
    {
        return $query->inApp()
            ->where('recipient', self::AUDIENCE_INTERNAL);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeRead(Builder $query): Builder
    {
        return $query->whereNotNull('read_at');
    }

    // ─── Helper Methods ─────────────────────────────────────────────

    public function markSent(): void
    {
        $this->update([
            'status' => self::STATUS_SENT,
            'sent_at' => now(),
            'error_message' => null,
        ]);
    }

    public function markFailed(?string $error = null): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'error_message' => $error,
        ]);
    }

    public function retry(): void
    {
        if (! in_array($this->status, [self::STATUS_FAILED, self::STATUS_PENDING], true)) {
            return;
        }

        // in_app tidak perlu retry job (siaran langsung melalui observer).
        if ($this->channel === self::CHANNEL_IN_APP) {
            return;
        }

        $this->update([
            'status' => self::STATUS_PENDING,
            'error_message' => null,
        ]);

        // Re-dispatch the job
        if ($this->channel === self::CHANNEL_WHATSAPP) {
            if (! config('services.waha.enabled', true)) {
                return;
            }

            if (config('waha.sync', true)) {
                try {
                    SendWhatsAppNotification::dispatchSync($this);
                } catch (\Throwable $e) {
                    $this->markFailed($e->getMessage());
                }
            } else {
                SendWhatsAppNotification::dispatch($this)->onQueue('default');
            }
        } elseif ($this->channel === self::CHANNEL_EMAIL) {
            if (! config('mail.email_notifications_enabled', false)) {
                return;
            }

            if (! filter_var($this->recipient, FILTER_VALIDATE_EMAIL)) {
                $this->markFailed('Email penerima tidak tersedia atau tidak valid');

                return;
            }

            if (config('mail.sync', true)) {
                try {
                    SendEmailNotification::dispatchSync($this);
                } catch (\Throwable $e) {
                    $this->markFailed($e->getMessage());
                }
            } else {
                SendEmailNotification::dispatch($this)->onQueue('default');
            }
        }
    }

    public function markAsRead(): void
    {
        $this->update(['read_at' => now()]);
    }

    public function markAsUnread(): void
    {
        $this->update(['read_at' => null]);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isSent(): bool
    {
        return $this->status === self::STATUS_SENT;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function isWhatsapp(): bool
    {
        return $this->channel === self::CHANNEL_WHATSAPP;
    }

    public function isEmail(): bool
    {
        return $this->channel === self::CHANNEL_EMAIL;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu',
            self::STATUS_SENT => 'Terkirim',
            self::STATUS_FAILED => 'Gagal',
            default => $this->status,
        };
    }

    public function getChannelLabelAttribute(): string
    {
        return match ($this->channel) {
            self::CHANNEL_WHATSAPP => 'WhatsApp',
            self::CHANNEL_EMAIL => 'Email',
            default => $this->channel,
        };
    }
}
