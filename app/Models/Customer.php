<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shopify_customer_id',
        'name',
        'email',
        'phone',
        'company_name',
        'tax_id',
        'payment_terms_days',
        'credit_limit',
        'billing_address',
    ];

    protected function casts(): array
    {
        return [
            'shopify_customer_id' => 'integer',
            'payment_terms_days' => 'integer',
            'credit_limit' => 'decimal:2',
            'billing_address' => 'array',
        ];
    }
    
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
    
    /**
     * Sum of open collectible balances across all unpaid/partial/overdue invoices.
     */
    public function openBalance(): string
    {
        $sum = $this->invoices()
            ->whereIn('status', [
                InvoiceStatus::UNPAID->value,
                InvoiceStatus::PARTIAL->value,
                InvoiceStatus::OVERDUE->value,
            ])
            ->sum('balance_due');

        return number_format((float) $sum, 2, '.', '');
    }
}
