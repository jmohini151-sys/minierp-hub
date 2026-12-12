<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'shopify_product_id',
        'shopify_variant_id',
        'sku',
        'title',
        'unit_price',
        'stock_quantity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'shopify_product_id' => 'integer',
            'shopify_variant_id' => 'integer',
            'unit_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}