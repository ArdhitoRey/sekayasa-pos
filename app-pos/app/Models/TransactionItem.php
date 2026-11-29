<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionItem extends Model
{
    protected $fillable = [
        'transaction_id',
        'product_id',
        'performed_by_user_id',
        'commission_rate',
        'commission_amount',
        'wholesale_applied',
        'product_name',
        'item_type',
        'buy_price',
        'sell_price',
        'quantity',
        'discount_amount',
        'subtotal',
        'recipe_snapshot',
    ];

    protected $casts = [
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'wholesale_applied' => 'boolean',
        'buy_price' => 'decimal:2',
        'sell_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'quantity' => 'integer',
        'recipe_snapshot' => 'array',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by_user_id');
    }
}
