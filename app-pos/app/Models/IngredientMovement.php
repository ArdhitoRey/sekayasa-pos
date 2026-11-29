<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IngredientMovement extends Model
{
    protected $fillable = [
        'business_id',
        'outlet_id',
        'ingredient_id',
        'type',
        'quantity_before',
        'quantity_change',
        'quantity_after',
        'reason',
        'user_id',
        'reference_type',
        'reference_id',
    ];

    protected $casts = [
        'quantity_before' => 'decimal:3',
        'quantity_change' => 'decimal:3',
        'quantity_after' => 'decimal:3',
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

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
