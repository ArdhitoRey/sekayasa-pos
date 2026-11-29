<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductWholesaleTier extends Model
{
    protected $fillable = [
        'business_id',
        'product_id',
        'min_qty',
        'unit_price',
    ];

    protected $casts = [
        'min_qty' => 'integer',
        'unit_price' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
