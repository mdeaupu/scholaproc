<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementPayment extends Model
{
    public const METHOD_CASH = 'cash';

    public const METHOD_TRANSFER = 'transfer';

    public const METHODS = [
        self::METHOD_CASH => 'Cash',
        self::METHOD_TRANSFER => 'Transfer',
    ];

    protected $fillable = [
        'procurement_invoice_id',
        'amount',
        'method',
        'reference',
        'paid_at',
        'confirmed_by',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'date',
            'confirmed_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(ProcurementInvoice::class, 'procurement_invoice_id');
    }

    protected function methodLabel(): Attribute
    {
        return Attribute::make(
            get: fn (): string => self::METHODS[$this->method] ?? $this->method,
        );
    }
}
