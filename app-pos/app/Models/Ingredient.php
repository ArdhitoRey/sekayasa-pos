<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    protected $fillable = [
        'business_id',
        'name',
        'sku',
        'unit_name',
        'cost_per_unit',
        'min_stock_alert',
        'is_active',
    ];

    protected $casts = [
        'cost_per_unit' => 'decimal:4',
        'min_stock_alert' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function inventories()
    {
        return $this->hasMany(IngredientInventory::class);
    }

    public function recipeItems()
    {
        return $this->hasMany(ProductRecipe::class);
    }
}
