<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'business_id',
        'category_id',
        'unit_id',
        'name',
        'item_type',
        'uses_recipe',
        'sku',
        'barcode',
        'buy_price',
        'sell_price',
        'min_stock_alert',
        'image_path',
        'is_active',
    ];

    protected $appends = [
        'image_url',
    ];

    protected $casts = [
        'buy_price' => 'decimal:2',
        'sell_price' => 'decimal:2',
        'min_stock_alert' => 'integer',
        'uses_recipe' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function getImageUrlAttribute(): string
    {
        $path = trim((string) ($this->image_path ?? ''));
        if ($path === '') {
            return '/assets/products/default-product.svg';
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }
        return '/storage/' . ltrim($path, '/');
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function inventory()
    {
        return $this->hasMany(Inventory::class);
    }

    public function stockForOutlet($outletId)
    {
        return $this->hasOne(Inventory::class)->where('outlet_id', $outletId);
    }

    public function recipes()
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function wholesaleTiers()
    {
        return $this->hasMany(ProductWholesaleTier::class)->orderBy('min_qty');
    }

    public function resolveEffectiveSellPrice(int $quantity): array
    {
        $basePrice = (float) $this->sell_price;
        if ($quantity <= 0) {
            return ['price' => $basePrice, 'wholesale_applied' => false];
        }

        $tiers = $this->relationLoaded('wholesaleTiers')
            ? $this->wholesaleTiers
            : $this->wholesaleTiers()->get();

        $matched = $tiers
            ->filter(fn ($t) => (int) $t->min_qty <= $quantity)
            ->sortByDesc('min_qty')
            ->first();

        if ($matched) {
            return [
                'price' => (float) $matched->unit_price,
                'wholesale_applied' => true,
            ];
        }

        return ['price' => $basePrice, 'wholesale_applied' => false];
    }

    public function isService(): bool
    {
        return ($this->item_type ?? 'product') === 'service';
    }

    /**
     * Calculate unit COGS (HPP) from active linked ingredients.
     */
    public function calculateRecipeCost(): float
    {
        $rows = $this->recipes()->with('ingredient')->get();
        $total = 0.0;
        foreach ($rows as $row) {
            if ($row->ingredient && $row->ingredient->is_active) {
                $total += ((float) $row->quantity_required) * ((float) $row->ingredient->cost_per_unit);
            }
        }
        return round($total, 2);
    }

    public function syncBuyPriceFromRecipe(): float
    {
        $cost = $this->calculateRecipeCost();
        $this->update(['buy_price' => $cost]);
        return $cost;
    }

    /**
     * Estimate how many whole portions of this recipe product can be produced at an outlet.
     */
    public function estimateRecipePortionsForOutlet(?int $outletId): int
    {
        if (!$outletId) {
            return 0;
        }
        $rows = $this->relationLoaded('recipes') ? $this->recipes : $this->recipes()->with('ingredient')->get();
        $activeRows = $rows->filter(fn ($r) => $r->ingredient && $r->ingredient->is_active && (float) $r->quantity_required > 0);
        if ($activeRows->isEmpty()) {
            return 0;
        }

        $stocks = IngredientInventory::where('outlet_id', $outletId)
            ->whereIn('ingredient_id', $activeRows->pluck('ingredient_id'))
            ->pluck('stock_quantity', 'ingredient_id');

        $minPortions = null;
        foreach ($activeRows as $r) {
            $avail = (float) ($stocks[$r->ingredient_id] ?? 0);
            $req = (float) $r->quantity_required;
            $portions = $req > 0 ? (int) floor(($avail + 0.00001) / $req) : 0;
            $minPortions = $minPortions === null ? $portions : min($minPortions, $portions);
        }

        return max(0, (int) ($minPortions ?? 0));
    }
}
