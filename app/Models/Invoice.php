<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'order_id',
        'customer_id',
        'status',
        'currency',
        'total_amount',
        'amount_paid',
        'balance_due',
        'issued_date',
        'due_date',
        'paid_at',
        'statement_s3_path',
        'ai_collection_summary',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'issued_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'ai_collection_summary' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Invoices with an outstanding collectible balance.
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            InvoiceStatus::UNPAID->value,
            InvoiceStatus::PARTIAL->value,
            InvoiceStatus::OVERDUE->value,
        ])->where('balance_due', '>', 0);
    }

    /**
     * Filter open invoices by AR aging bucket: 'current', '0-30', '31-60', '60+'.
     */
    public function scopeAgingBucket(Builder $query, string $bucket): Builder
    {
        $query->open();

        return match ($bucket) {
            'current' => $query->whereDate('due_date', '>=', now()->toDateString()),
            '0-30' => $query->whereRaw('DATEDIFF(CURDATE(), due_date) BETWEEN 1 AND 30'),
            '31-60' => $query->whereRaw('DATEDIFF(CURDATE(), due_date) BETWEEN 31 AND 60'),
            '60+' => $query->whereRaw('DATEDIFF(CURDATE(), due_date) > 60'),
            default => $query,
        };
    }

    /**
     * Computed days past due (0 if paid, void, or not yet due).
     */
    public function daysOverdue(): int
    {
        if (! $this->status->isOpen() || $this->due_date->isFuture() || $this->due_date->isToday()) {
            return 0;
        }

        return (int) $this->due_date->diffInDays(now());
    }
}