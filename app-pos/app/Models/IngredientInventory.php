<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IngredientInventory extends Model
{
    protected $fillable = [
        'business_id',
        'outlet_id',
        'ingredient_id',
        'stock_quantity',
    ];

    protected $casts = [
        'stock_quantity' => 'decimal:3',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }
}
