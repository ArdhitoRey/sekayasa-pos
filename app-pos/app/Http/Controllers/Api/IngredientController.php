<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Ingredient;
use App\Models\IngredientInventory;
use App\Models\IngredientMovement;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\ProductRecipe;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IngredientController extends Controller
{
    private function authorizeIngredientModule(Request $request, bool $requireManage = true): array
    {
        $user = $request->user();
        if (!$user || !$user->business_id || !$user->business) {
            return [null, response()->json(['status' => 'error', 'message' => 'Modul bahan baku hanya tersedia untuk akun bisnis.'], 403)];
        }
        if ($requireManage && !$user->canManageOperations()) {
            return [null, response()->json(['status' => 'error', 'message' => 'Hanya Owner atau Admin Toko yang dapat mengelola bahan baku dan resep.'], 403)];
        }

        $business = $user->business;
        if ($business->resolvedFocusMode() === 'service') {
            return [null, response()->json(['status' => 'error', 'message' => 'Mode fokus bisnis saat ini adalah Jasa Saja. Ubah fokus ke Produk atau Keduanya untuk menggunakan modul bahan baku.'], 403)];
        }

        $settings = $business->resolvedFeatureSettings();
        if (empty($settings['feature_bom_recipes'])) {
            return [null, response()->json(['status' => 'error', 'message' => 'Pemilik bisnis menonaktifkan modul Bahan Baku & Resep (BoM) di Pengaturan Fitur.'], 403)];
        }

        if ($requireManage && $user->role === 'admin' && empty($settings['admin_manage_ingredients'])) {
            return [null, response()->json(['status' => 'error', 'message' => 'Pemilik bisnis menonaktifkan akses kelola bahan baku & resep untuk Admin.'], 403)];
        }

        return [$user, null];
    }

    public function index(Request $request)
    {
        [$user, $err] = $this->authorizeIngredientModule($request, true);
        if ($err) {
            return $err;
        }

        $outletId = $request->query('outlet_id', $user->outlet_id);
        if ($outletId) {
            Outlet::where('business_id', $user->business_id)->findOrFail($outletId);
        }

        $ingredients = Ingredient::where('business_id', $user->business_id)
            ->where('is_active', true)
            ->withCount('recipeItems')
            ->orderBy('name')
            ->get()
            ->map(function (Ingredient $ing) use ($outletId, $user) {
                $stock = 0.0;
                if ($outletId) {
                    $inv = IngredientInventory::where('outlet_id', $outletId)
                        ->where('ingredient_id', $ing->id)
                        ->first();
                    $stock = $inv ? (float) $inv->stock_quantity : 0.0;
                }
                $ing->current_stock = round($stock, 3);
                $ing->is_low_stock = $stock <= (float) $ing->min_stock_alert;
                if ($user->role !== 'owner') {
                    $ing->makeHidden('cost_per_unit');
                }
                return $ing;
            });

        return response()->json([
            'status' => 'success',
            'data' => $ingredients,
        ]);
    }

    public function store(Request $request)
    {
        [$user, $err] = $this->authorizeIngredientModule($request, true);
        if ($err) {
            return $err;
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:50',
            'unit_name' => 'required|string|max:30',
            'cost_per_unit' => ($user->role === 'owner' ? 'required|numeric|min:0' : 'nullable|numeric|min:0'),
            'min_stock_alert' => 'nullable|numeric|min:0',
            'initial_stock' => 'nullable|numeric|min:0',
            'outlet_id' => 'nullable|exists:outlets,id',
        ]);

        if (!empty($validated['outlet_id'])) {
            Outlet::where('business_id', $user->business_id)->findOrFail($validated['outlet_id']);
        }

        return DB::transaction(function () use ($user, $validated, $request) {
            $ing = Ingredient::create([
                'business_id' => $user->business_id,
                'name' => trim($validated['name']),
                'sku' => !empty($validated['sku']) ? trim($validated['sku']) : null,
                'unit_name' => trim($validated['unit_name']),
                'cost_per_unit' => $user->role === 'owner' ? round((float) $validated['cost_per_unit'], 4) : 0,
                'min_stock_alert' => round((float) ($validated['min_stock_alert'] ?? 0), 3),
                'is_active' => true,
            ]);

            $outletId = $validated['outlet_id'] ?? $user->outlet_id;
            $initQty = round((float) ($validated['initial_stock'] ?? 0), 3);
            if ($outletId && $initQty > 0) {
                IngredientInventory::create([
                    'business_id' => $user->business_id,
                    'outlet_id' => $outletId,
                    'ingredient_id' => $ing->id,
                    'stock_quantity' => $initQty,
                ]);

                IngredientMovement::create([
                    'business_id' => $user->business_id,
                    'outlet_id' => $outletId,
                    'ingredient_id' => $ing->id,
                    'type' => 'adjustment_add',
                    'quantity_before' => 0,
                    'quantity_change' => $initQty,
                    'quantity_after' => $initQty,
                    'reason' => 'Stok Awal Bahan Baku',
                    'user_id' => $user->id,
                ]);
            }

            ActivityLog::record(
                $user->business_id,
                $user->id,
                'ingredient_created',
                'Ingredient',
                $ing->id,
                ['name' => $ing->name, 'unit_name' => $ing->unit_name],
                $request->ip()
            );

            if ($user->role !== 'owner') {
                $ing->makeHidden('cost_per_unit');
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Bahan baku berhasil ditambahkan.',
                'data' => $ing,
            ], 201);
        });
    }

    public function update(Request $request, $id)
    {
        [$user, $err] = $this->authorizeIngredientModule($request, true);
        if ($err) {
            return $err;
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'sku' => 'nullable|string|max:50',
            'unit_name' => 'sometimes|required|string|max:30',
            'cost_per_unit' => 'sometimes|nullable|numeric|min:0',
            'min_stock_alert' => 'nullable|numeric|min:0',
        ]);

        return DB::transaction(function () use ($user, $id, $validated) {
            $ing = Ingredient::where('business_id', $user->business_id)->lockForUpdate()->findOrFail($id);
            $data = collect($validated)->only(['name', 'sku', 'unit_name', 'min_stock_alert'])->toArray();
            if ($user->role === 'owner' && array_key_exists('cost_per_unit', $validated) && $validated['cost_per_unit'] !== null) {
                $data['cost_per_unit'] = round((float) $validated['cost_per_unit'], 4);
            }
            $ing->update($data);

            // Recalculate buy_price on all active recipe products using this ingredient when Owner changes cost
            if ($user->role === 'owner' && array_key_exists('cost_per_unit', $data)) {
                $linkedProductIds = ProductRecipe::where('business_id', $user->business_id)
                    ->where('ingredient_id', $ing->id)
                    ->pluck('product_id');
                if ($linkedProductIds->isNotEmpty()) {
                    Product::where('business_id', $user->business_id)
                        ->where('uses_recipe', true)
                        ->whereIn('id', $linkedProductIds)
                        ->get()
                        ->each->syncBuyPriceFromRecipe();
                }
            }

            if ($user->role !== 'owner') {
                $ing->makeHidden('cost_per_unit');
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Data bahan baku berhasil diperbarui.',
                'data' => $ing,
            ]);
        });
    }

    public function destroy(Request $request, $id)
    {
        [$user, $err] = $this->authorizeIngredientModule($request, true);
        if ($err) {
            return $err;
        }

        $ing = Ingredient::where('business_id', $user->business_id)->findOrFail($id);
        $usedInActiveRecipe = ProductRecipe::where('business_id', $user->business_id)
            ->where('ingredient_id', $ing->id)
            ->whereHas('product', fn ($q) => $q->where('is_active', true)->where('uses_recipe', true))
            ->exists();

        if ($usedInActiveRecipe) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bahan baku masih dipakai pada resep produk aktif. Lepaskan dari resep produk terlebih dahulu sebelum mengarsipkan.',
            ], 422);
        }

        $ing->update(['is_active' => false]);

        return response()->json([
            'status' => 'success',
            'message' => 'Bahan baku berhasil diarsipkan.',
        ]);
    }

    public function adjustStock(Request $request)
    {
        [$user, $err] = $this->authorizeIngredientModule($request, true);
        if ($err) {
            return $err;
        }

        $validated = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'ingredient_id' => 'required|exists:ingredients,id',
            'type' => 'required|in:adjustment_add,adjustment_sub,waste',
            'quantity' => 'required|numeric|gt:0',
            'reason' => 'required|string|min:3|max:255',
        ]);

        $outlet = Outlet::where('business_id', $user->business_id)->findOrFail($validated['outlet_id']);
        if (!$outlet->is_active) {
            return response()->json(['status' => 'error', 'message' => 'Outlet tujuan sedang dinonaktifkan.'], 422);
        }
        $ing = Ingredient::where('business_id', $user->business_id)->where('is_active', true)->findOrFail($validated['ingredient_id']);

        return DB::transaction(function () use ($user, $validated, $outlet, $ing, $request) {
            $inv = IngredientInventory::where('outlet_id', $outlet->id)
                ->where('ingredient_id', $ing->id)
                ->lockForUpdate()
                ->first();

            if (!$inv) {
                try {
                    IngredientInventory::create([
                        'business_id' => $user->business_id,
                        'outlet_id' => $outlet->id,
                        'ingredient_id' => $ing->id,
                        'stock_quantity' => 0,
                    ]);
                } catch (QueryException $e) {
                    // Concurrent worker created row first; fall through to lock
                }
                $inv = IngredientInventory::where('outlet_id', $outlet->id)
                    ->where('ingredient_id', $ing->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $before = round((float) $inv->stock_quantity, 3);
            $qty = round((float) $validated['quantity'], 3);
            if ($validated['type'] === 'adjustment_add') {
                $after = round($before + $qty, 3);
            } else {
                $after = round(max(0, $before - $qty), 3);
            }
            $change = round($after - $before, 3);

            $inv->update(['stock_quantity' => $after]);

            $movement = IngredientMovement::create([
                'business_id' => $user->business_id,
                'outlet_id' => $outlet->id,
                'ingredient_id' => $ing->id,
                'type' => $validated['type'],
                'quantity_before' => $before,
                'quantity_change' => $change,
                'quantity_after' => $after,
                'reason' => $validated['reason'],
                'user_id' => $user->id,
            ]);

            ActivityLog::record(
                $user->business_id,
                $user->id,
                'ingredient_stock_adjusted',
                'IngredientMovement',
                $movement->id,
                [
                    'outlet_id' => $outlet->id,
                    'ingredient_id' => $ing->id,
                    'type' => $validated['type'],
                    'before' => $before,
                    'change' => $change,
                    'after' => $after,
                ],
                $request->ip()
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Penyesuaian stok bahan baku berhasil disimpan.',
                'data' => [
                    'inventory' => $inv,
                    'movement' => $movement,
                ],
            ]);
        });
    }

    public function movements(Request $request)
    {
        [$user, $err] = $this->authorizeIngredientModule($request, true);
        if ($err) {
            return $err;
        }

        $outletId = $request->query('outlet_id');
        if ($outletId) {
            Outlet::where('business_id', $user->business_id)->findOrFail($outletId);
        }

        $query = IngredientMovement::where('business_id', $user->business_id)
            ->with(['ingredient', 'outlet', 'user:id,name,role'])
            ->latest();

        if ($outletId) {
            $query->where('outlet_id', $outletId);
        }
        if ($ingredientId = $request->query('ingredient_id')) {
            $query->where('ingredient_id', $ingredientId);
        }

        $movements = $query->paginate(200);
        if ($user->role !== 'owner') {
            $movements->getCollection()->each(function ($mv) {
                if ($mv->ingredient) {
                    $mv->ingredient->makeHidden('cost_per_unit');
                }
            });
        }

        return response()->json([
            'status' => 'success',
            'data' => $movements,
        ]);
    }

    public function getRecipe(Request $request, $productId)
    {
        [$user, $err] = $this->authorizeIngredientModule($request, true);
        if ($err) {
            return $err;
        }

        $product = Product::where('business_id', $user->business_id)->findOrFail($productId);
        $outletId = $request->query('outlet_id', $user->outlet_id);
        if ($outletId) {
            Outlet::where('business_id', $user->business_id)->findOrFail($outletId);
        }

        $recipeRows = $product->recipes()->with('ingredient')->get()->map(function ($row) use ($outletId, $user) {
            $ing = $row->ingredient;
            $stock = 0.0;
            if ($outletId && $ing) {
                $inv = IngredientInventory::where('outlet_id', $outletId)->where('ingredient_id', $ing->id)->first();
                $stock = $inv ? (float) $inv->stock_quantity : 0.0;
            }
            $req = (float) $row->quantity_required;
            $item = [
                'ingredient_id' => $row->ingredient_id,
                'ingredient_name' => $ing?->name ?? 'Bahan Dihapus',
                'unit_name' => $ing?->unit_name ?? 'unit',
                'quantity_required' => round($req, 3),
                'current_stock' => round($stock, 3),
                'max_portions' => $req > 0 ? (int) floor(($stock + 0.00001) / $req) : 0,
            ];
            if ($user->role === 'owner' && $ing) {
                $unitCost = (float) $ing->cost_per_unit;
                $item['cost_per_unit'] = round($unitCost, 4);
                $item['line_cost'] = round($req * $unitCost, 2);
            }
            return $item;
        })->values();

        if ($user->role !== 'owner') {
            $product->makeHidden('buy_price');
        }

        $data = [
            'product' => $product,
            'uses_recipe' => (bool) $product->uses_recipe,
            'estimated_portions' => $product->estimateRecipePortionsForOutlet($outletId ? (int) $outletId : null),
            'items' => $recipeRows,
        ];
        if ($user->role === 'owner') {
            $data['calculated_hpp'] = $product->calculateRecipeCost();
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function saveRecipe(Request $request, $productId)
    {
        [$user, $err] = $this->authorizeIngredientModule($request, true);
        if ($err) {
            return $err;
        }

        $validated = $request->validate([
            'uses_recipe' => 'required|boolean',
            'sync_buy_price' => 'nullable|boolean',
            'items' => 'nullable|array',
            'items.*.ingredient_id' => 'required|integer',
            'items.*.quantity_required' => 'required|numeric|gt:0',
        ]);

        $product = Product::where('business_id', $user->business_id)->findOrFail($productId);
        if ($product->isService()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Item bertipe Jasa Non-Stok tidak dapat memakai resep bahan baku.',
            ], 422);
        }

        $items = collect($validated['items'] ?? []);
        if ($validated['uses_recipe'] && $items->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tambahkan minimal 1 bahan baku ketika mengaktifkan resep bedah bahan pada produk ini.',
            ], 422);
        }

        $uniqueByIngredient = [];
        foreach ($items as $entry) {
            $iid = (int) $entry['ingredient_id'];
            $uniqueByIngredient[$iid] = round(($uniqueByIngredient[$iid] ?? 0.0) + (float) $entry['quantity_required'], 3);
        }

        if (!empty($uniqueByIngredient)) {
            $validCount = Ingredient::where('business_id', $user->business_id)
                ->where('is_active', true)
                ->whereIn('id', array_keys($uniqueByIngredient))
                ->count();
            if ($validCount !== count($uniqueByIngredient)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Terdapat bahan baku yang tidak valid atau sudah diarsipkan.',
                ], 422);
            }
        }

        return DB::transaction(function () use ($user, $product, $validated, $uniqueByIngredient, $request) {
            ProductRecipe::where('product_id', $product->id)->delete();

            foreach ($uniqueByIngredient as $iid => $qtyReq) {
                ProductRecipe::create([
                    'business_id' => $user->business_id,
                    'product_id' => $product->id,
                    'ingredient_id' => $iid,
                    'quantity_required' => $qtyReq,
                ]);
            }

            $product->update(['uses_recipe' => (bool) $validated['uses_recipe']]);

            if ($user->role === 'owner' && ($validated['sync_buy_price'] ?? true) && $validated['uses_recipe']) {
                $product->syncBuyPriceFromRecipe();
            }

            ActivityLog::record(
                $user->business_id,
                $user->id,
                'product_recipe_updated',
                'Product',
                $product->id,
                ['uses_recipe' => (bool) $validated['uses_recipe'], 'ingredients_count' => count($uniqueByIngredient)],
                $request->ip()
            );

            $fresh = $product->fresh(['category', 'unit']);
            if ($user->role !== 'owner') {
                $fresh->makeHidden('buy_price');
            }

            return response()->json([
                'status' => 'success',
                'message' => $validated['uses_recipe']
                    ? 'Resep bedah bahan baku berhasil disimpan dan HPP diperbarui.'
                    : 'Mode resep dinonaktifkan untuk produk ini.',
                'data' => [
                    'product' => $fresh,
                    'calculated_hpp' => $user->role === 'owner' ? $fresh->calculateRecipeCost() : null,
                ],
            ]);
        });
    }
}
