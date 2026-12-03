<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'seller_id',
        'product_id',
        'product_item_id',
        'discount_id',
        'price_paid',
        'discount_amount',
        'platform_fee',
        'seller_earnings',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price_paid' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'platform_fee' => 'decimal:2',
            'seller_earnings' => 'decimal:2',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id')->withTrashed();
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id')->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class, 'product_item_id')->withTrashed();
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }
}
