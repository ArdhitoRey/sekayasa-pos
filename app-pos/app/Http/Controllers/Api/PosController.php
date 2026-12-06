<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Business;
use App\Models\CashierShift;
use App\Models\Customer;
use App\Models\IngredientInventory;
use App\Models\IngredientMovement;
use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PosController extends Controller
{
    private function ensureCashier(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'cashier') {
            return response()->json([
                'status' => 'error',
                'code' => 'CASHIER_ROLE_REQUIRED',
                'message' => 'Transaksi kasir (Checkout / Hold / Void) hanya dapat dilakukan oleh akun Kasir (Cashier). Akun Owner hanya dapat membuka Mode Preview (Read-Only).',
            ], 403);
        }

        return null;
    }

    /**
     * Resolve and authorize target outlet within caller's business, locking cashiers strictly to their assigned branch.
     */
    private function resolveAuthorizedOutlet(User $user, mixed $requestedOutletId, bool $requireOutlet = true): array
    {
        $hasRequested = $requestedOutletId !== null && $requestedOutletId !== '';

        if ($user->role === 'cashier') {
            if ($hasRequested) {
                $requestedOutlet = Outlet::where('business_id', $user->business_id)->findOrFail($requestedOutletId);
                if (!$user->outlet_id || (int) $requestedOutlet->id !== (int) $user->outlet_id) {
                    return [null, response()->json([
                        'status' => 'error',
                        'code' => 'OUTLET_ACCESS_DENIED',
                        'message' => 'Anda hanya dapat beroperasi pada outlet tempat Anda ditugaskan.',
                    ], 403)];
                }

                return [$requestedOutlet, null];
            }

            if (!$user->outlet_id) {
                return [null, response()->json([
                    'status' => 'error',
                    'code' => 'OUTLET_ACCESS_DENIED',
                    'message' => 'Akun kasir belum ditetapkan ke outlet mana pun.',
                ], 403)];
            }

            return [Outlet::where('business_id', $user->business_id)->findOrFail($user->outlet_id), null];
        }

        $targetId = $hasRequested ? $requestedOutletId : ($requireOutlet ? $user->outlet_id : null);
        if (!$targetId) {
            if ($requireOutlet) {
                return [null, response()->json([
                    'status' => 'error',
                    'message' => 'Outlet tidak ditentukan.',
                ], 422)];
            }

            return [null, null];
        }

        return [Outlet::where('business_id', $user->business_id)->findOrFail($targetId), null];
    }

    /**
     * Process POS Checkout (FR-021 s/d FR-030)
     * Includes atomic stock locking & shift accumulation
     */
    public function checkout(Request $request)
    {
        if ($resp = $this->ensureCashier($request)) {
            return $resp;
        }

        $user = $request->user();
        $businessId = $user->business_id;
        $outletId = $request->input('outlet_id', $user->outlet_id);

        $validated = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'items.*.performed_by_user_id' => 'nullable|integer',
            'discount_type' => 'nullable|in:fixed,percent',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_percentage' => 'nullable|numeric|min:0',
            'payment_method' => 'required_without:payments|nullable|in:cash,transfer,qris,ewallet',
            'amount_paid' => 'required_without:payments|nullable|numeric|min:0',
            'reference_number' => 'nullable|string|max:100',
            'payments' => 'nullable|array|min:1|max:2',
            'payments.*.payment_method' => 'required_with:payments|in:cash,transfer,qris,ewallet',
            'payments.*.amount_paid' => 'required_with:payments|numeric|gt:0',
            'payments.*.reference_number' => 'nullable|string|max:100',
            'is_credit_sale' => 'nullable|boolean',
            'receivable_due_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        [$outlet, $outletErr] = $this->resolveAuthorizedOutlet($user, $validated['outlet_id']);
        if ($outletErr) {
            return $outletErr;
        }
        if (!$outlet->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Outlet ini sedang dinonaktifkan oleh pemilik bisnis.',
            ], 422);
        }
        $outletId = $outlet->id;
        if (!empty($validated['customer_id'])) {
            Customer::where('business_id', $businessId)->findOrFail($validated['customer_id']);
        }
        $business = Business::findOrFail($businessId);
        $effectiveSettings = $business->resolvedFeatureSettings($outlet);

        $isCreditSale = !empty($validated['is_credit_sale']);
        $rawPayments = !empty($validated['payments']) && is_array($validated['payments']) ? $validated['payments'] : null;

        if ($rawPayments && count($rawPayments) > 1 && empty($effectiveSettings['feature_split_payment'])) {
            return response()->json([
                'status' => 'error',
                'code' => 'FEATURE_DISABLED',
                'message' => 'Fitur Split Payment (2 Metode Bayar) tidak aktif atau tidak termasuk dalam paket langganan Anda.',
            ], 403);
        }

        if ($isCreditSale) {
            if (empty($effectiveSettings['feature_customer_receivables'])) {
                return response()->json([
                    'status' => 'error',
                    'code' => 'FEATURE_DISABLED',
                    'message' => 'Fitur DP / Kasbon Pelanggan tidak aktif atau tidak termasuk dalam paket langganan Anda.',
                ], 403);
            }
            if (empty($validated['customer_id'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Transaksi DP / Kasbon wajib memilih data pelanggan terlebih dahulu.',
                ], 422);
            }
        }

        if ($user->role === 'cashier' && empty($effectiveSettings['pos_allow_discount']) && (float) ($validated['discount_amount'] ?? 0) > 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pemilik bisnis menonaktifkan fitur pemberian diskon untuk kasir pada outlet ini.',
            ], 403);
        }

        // Require an open cashier shift when enabled (default true) so every transaction reconciles to a cash drawer
        $activeShift = CashierShift::where('outlet_id', $outletId)
            ->where('user_id', $user->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if (!empty($effectiveSettings['pos_require_shift']) && !$activeShift) {
            ActivityLog::record(
                $businessId,
                $user->id,
                'pos_checkout_failed',
                'Outlet',
                (int) $outletId,
                ['error' => 'Shift kasir belum dibuka sebelum checkout.'],
                $request->ip()
            );

            return response()->json([
                'status' => 'error',
                'code' => 'SHIFT_NOT_OPEN',
                'message' => 'Shift kasir belum dibuka. Silakan klik "Buka Shift" dan isi kas awal laci terlebih dahulu agar data transaksi dan kas tercatat lengkap.',
            ], 422);
        }

        try {
            return DB::transaction(function () use ($user, $businessId, $outletId, $validated, $request, $activeShift, $outlet, $business, $effectiveSettings) {
                $shift = null;
                if ($activeShift) {
                    $shift = CashierShift::whereKey($activeShift->id)
                        ->where('outlet_id', $outletId)
                        ->where('user_id', $user->id)
                        ->where('status', 'open')
                        ->lockForUpdate()
                        ->first();
                }

                if (!empty($effectiveSettings['pos_require_shift']) && !$shift) {
                    return response()->json([
                        'status' => 'error',
                        'code' => 'SHIFT_NOT_OPEN',
                        'message' => 'Shift kasir belum dibuka. Silakan klik "Buka Shift" dan isi kas awal laci terlebih dahulu agar data transaksi dan kas tercatat lengkap.',
                    ], 422);
                }

                if ($user->role === 'cashier') {
                    if (!empty($validated['customer_id']) && empty($effectiveSettings['pos_allow_customer'])) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Pemilik bisnis menonaktifkan fitur pemilihan pelanggan untuk kasir pada outlet ini.',
                        ], 403);
                    }
                    if (!empty(trim((string) ($validated['notes'] ?? ''))) && empty($effectiveSettings['pos_allow_notes'])) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Pemilik bisnis menonaktifkan fitur catatan pesanan untuk kasir pada outlet ini.',
                        ], 403);
                    }
                }

                // Aggregate cumulative quantities and lock inventory / ingredient rows in deterministic ID order
                $qtyPerProduct = [];
                $productIds = [];
                foreach ($validated['items'] as $itemData) {
                    $pid = (int) $itemData['product_id'];
                    $qty = (int) $itemData['quantity'];
                    $qtyPerProduct[$pid] = ($qtyPerProduct[$pid] ?? 0) + $qty;
                    $productIds[$pid] = $pid;
                }
                ksort($productIds);

                $focusMode = $business->resolvedFocusMode();
                $bomEnabled = !empty($effectiveSettings['feature_bom_recipes']) && $focusMode !== 'service';

                $lockedProducts = [];
                $lockedInventories = [];
                $recipeMap = [];
                $ingredientDemands = [];

                foreach ($productIds as $pid) {
                    $prod = Product::where('business_id', $businessId)
                        ->with('wholesaleTiers')
                        ->where('is_active', true)
                        ->findOrFail($pid);

                    if ($focusMode === 'product' && $prod->isService()) {
                        throw new \Exception("Bisnis saat ini dalam Mode Fokus Produk. Item jasa '{$prod->name}' tidak dapat diproses.");
                    }
                    if ($focusMode === 'service' && !$prod->isService()) {
                        throw new \Exception("Bisnis saat ini dalam Mode Fokus Jasa. Produk fisik '{$prod->name}' tidak dapat diproses.");
                    }

                    $lockedProducts[$pid] = $prod;
                    $needed = $qtyPerProduct[$pid];

                    if ($prod->isService()) {
                        continue;
                    }

                    if ($prod->uses_recipe && $bomEnabled) {
                        $recipes = ProductRecipe::where('product_id', $prod->id)
                            ->with('ingredient')
                            ->get()
                            ->filter(fn ($r) => $r->ingredient && $r->ingredient->is_active && (float) $r->quantity_required > 0)
                            ->values();

                        if ($recipes->isEmpty()) {
                            throw new \Exception("Menu resep '{$prod->name}' belum memiliki komposisi bahan baku aktif.");
                        }

                        $recipeMap[$pid] = $recipes;
                        foreach ($recipes as $rec) {
                            $iid = (int) $rec->ingredient_id;
                            $ingredientDemands[$iid] = round(($ingredientDemands[$iid] ?? 0.0) + ((float) $rec->quantity_required * $needed), 3);
                        }
                        continue;
                    }

                    $lockedInventories[$pid] = Inventory::where('outlet_id', $outletId)
                        ->where('product_id', $pid)
                        ->lockForUpdate()
                        ->first();

                    $inv = $lockedInventories[$pid];
                    if (!$inv || $inv->stock_quantity < $needed) {
                        $available = $inv ? $inv->stock_quantity : 0;
                        throw new \Exception("Stok tidak mencukupi untuk '{$prod->name}'. Tersedia: {$available}, Diminta: {$needed}");
                    }
                }

                // Lock all required raw ingredient inventory rows in sorted ID order to prevent race conditions & deadlocks
                $lockedIngredientInventories = [];
                if (!empty($ingredientDemands)) {
                    $sortedIids = array_keys($ingredientDemands);
                    sort($sortedIids);
                    foreach ($sortedIids as $iid) {
                        $ingInv = IngredientInventory::where('outlet_id', $outletId)
                            ->where('ingredient_id', $iid)
                            ->lockForUpdate()
                            ->first();
                        $neededIng = $ingredientDemands[$iid];
                        $availIng = $ingInv ? (float) $ingInv->stock_quantity : 0.0;
                        if (!$ingInv || ($availIng + 0.00001) < $neededIng) {
                            $ingRow = collect($recipeMap)->flatten(1)->firstWhere('ingredient_id', $iid)?->ingredient;
                            $ingName = $ingRow ? $ingRow->name : "Bahan #{$iid}";
                            $unit = $ingRow ? $ingRow->unit_name : '';
                            throw new \Exception("Stok bahan '{$ingName}' tidak mencukupi untuk resep. Tersedia: {$availIng} {$unit}, Dibutuhkan: {$neededIng} {$unit}");
                        }
                        $lockedIngredientInventories[$iid] = $ingInv;
                    }
                }

                // Calculate Subtotal & Validate Line Items
                $subtotal = 0;
                $itemsToProcess = [];
                $wholesaleEnabled = !empty($effectiveSettings['feature_wholesale_pricing']);
                $commissionEnabled = !empty($effectiveSettings['feature_staff_commission']);

                $performerCache = [];
                foreach ($validated['items'] as $itemData) {
                    $pid = (int) $itemData['product_id'];
                    $product = $lockedProducts[$pid];
                    $inventory = $lockedInventories[$pid] ?? null;
                    $qty = (int) $itemData['quantity'];

                    $rawItemDiscount = (float) ($itemData['discount_amount'] ?? 0);
                    if ($user->role === 'cashier' && empty($effectiveSettings['pos_allow_discount']) && $rawItemDiscount > 0) {
                        throw new \Exception('Pemilik bisnis menonaktifkan fitur pemberian diskon untuk kasir pada outlet ini.');
                    }

                    $priceInfo = $wholesaleEnabled
                        ? $product->resolveEffectiveSellPrice($qty)
                        : ['price' => (float) $product->sell_price, 'wholesale_applied' => false];
                    $unitSellPrice = (float) $priceInfo['price'];

                    $lineGross = $unitSellPrice * $qty;
                    $itemDiscount = min(max(0, $rawItemDiscount), $lineGross);
                    $lineSubtotal = $lineGross - $itemDiscount;
                    $subtotal += $lineSubtotal;

                    $performerId = null;
                    $commissionRate = 0.0;
                    $commissionAmount = 0.0;
                    if ($commissionEnabled && !empty($itemData['performed_by_user_id'])) {
                        $reqStaffId = (int) $itemData['performed_by_user_id'];
                        if (!array_key_exists($reqStaffId, $performerCache)) {
                            $performerCache[$reqStaffId] = User::where('business_id', $businessId)
                                ->where('is_active', true)
                                ->findOrFail($reqStaffId);
                        }
                        $perfUser = $performerCache[$reqStaffId];
                        $performerId = $perfUser->id;
                        $commissionRate = max(0.0, (float) ($perfUser->service_commission_rate ?? 0));
                        $commissionAmount = round(($lineSubtotal * $commissionRate) / 100, 2);
                    }

                    $itemsToProcess[] = [
                        'product' => $product,
                        'inventory' => $inventory,
                        'recipes' => $recipeMap[$pid] ?? null,
                        'quantity' => $qty,
                        'unit_sell_price' => $unitSellPrice,
                        'wholesale_applied' => (bool) $priceInfo['wholesale_applied'],
                        'performed_by_user_id' => $performerId,
                        'commission_rate' => $commissionRate,
                        'commission_amount' => $commissionAmount,
                        'discount_amount' => $itemDiscount,
                        'line_subtotal' => $lineSubtotal,
                    ];
                }

            // Calculate Bill Discount (clamped against negative / >100% abuse)
            $discountTotal = 0;
            if (!empty($validated['discount_type']) && !empty($validated['discount_amount'])) {
                if ($validated['discount_type'] === 'percent') {
                    $pct = min(100, max(0, (float) $validated['discount_amount']));
                    $discountTotal = ($subtotal * $pct) / 100;
                } else {
                    $discountTotal = min(max(0, (float) $validated['discount_amount']), $subtotal);
                }
            }
            $discountTotal = min($discountTotal, $subtotal);

            // Calculate Service Charge, Tax & Optional Cash Rounding
            $taxPercentage = $user->role === 'cashier'
                ? (float) $outlet->effectiveTaxPercentage($business)
                : min(100, max(0, (float) ($validated['tax_percentage'] ?? $outlet->effectiveTaxPercentage($business))));
            $taxableAmount = max(0, $subtotal - $discountTotal);
            $serviceChargeRate = !empty($effectiveSettings['feature_service_charge'])
                ? max(0.0, (float) ($outlet->service_charge_percentage ?? 0))
                : 0.0;
            $serviceChargeAmount = round(($taxableAmount * $serviceChargeRate) / 100);
            $taxAmount = round(($taxableAmount * $taxPercentage) / 100);
            $rawTotal = round($taxableAmount + $serviceChargeAmount + $taxAmount);

            $roundingAmount = 0.0;
            $roundingMode = !empty($effectiveSettings['feature_service_charge']) ? (string) ($outlet->rounding_mode ?? 'none') : 'none';
            if ($roundingMode === 'nearest_100') {
                $rounded = round($rawTotal / 100) * 100;
                $roundingAmount = round($rounded - $rawTotal, 2);
            } elseif ($roundingMode === 'nearest_500') {
                $rounded = round($rawTotal / 500) * 500;
                $roundingAmount = round($rounded - $rawTotal, 2);
            }
            $totalAmount = max(0, round($rawTotal + $roundingAmount, 2));

            $storedDiscountAmount = 0;
            if (!empty($validated['discount_type']) && !empty($validated['discount_amount'])) {
                $storedDiscountAmount = $validated['discount_type'] === 'percent'
                    ? min(100, max(0, (float) $validated['discount_amount']))
                    : $discountTotal;
            }

            // Normalize Single / Split Payments & Optional Credit (DP / Kasbon)
            $rawPayments = !empty($validated['payments']) && is_array($validated['payments']) ? $validated['payments'] : null;
            $paymentRows = $rawPayments ?: [[
                'payment_method' => $validated['payment_method'],
                'amount_paid' => (float) $validated['amount_paid'],
                'reference_number' => $validated['reference_number'] ?? null,
            ]];

            $sumTendered = round(collect($paymentRows)->sum(fn ($p) => max(0, (float) ($p['amount_paid'] ?? 0))), 2);
            $isCredit = !empty($validated['is_credit_sale']);
            if (!$isCredit && $sumTendered < $totalAmount) {
                throw new \Exception("Jumlah pembayaran (Rp " . number_format($sumTendered, 0, ',', '.') . ") kurang dari total belanja (Rp " . number_format($totalAmount, 0, ',', '.') . ")");
            }

            $appliedTotal = round(min($sumTendered, $totalAmount), 2);
            $dueAmount = $isCredit ? round(max(0, $totalAmount - $appliedTotal), 2) : 0.0;
            $receivableStatus = $dueAmount <= 0.01 ? 'settled' : ($appliedTotal > 0 ? 'partial' : 'unpaid');
            if ($receivableStatus === 'settled') {
                $dueAmount = 0.0;
            }

            // Compute exact change (only for overpaid cash) & net applied per method for shift drawer accuracy
            $remainingTarget = $appliedTotal;
            $preparedPayments = [];
            $cashNetToShift = 0.0;
            $nonCashNetToShift = 0.0;
            foreach ($paymentRows as $idx => $pRow) {
                $method = $pRow['payment_method'];
                $rawAmt = round(max(0, (float) ($pRow['amount_paid'] ?? 0)), 2);
                if ($rawAmt <= 0 && count($paymentRows) > 1) {
                    continue;
                }
                if ($rawAmt <= 0 && $isCredit) {
                    continue;
                }
                $appliedHere = round(min($rawAmt, $remainingTarget), 2);
                $remainingTarget = round(max(0, $remainingTarget - $appliedHere), 2);
                $changeHere = $method === 'cash' ? round(max(0, $rawAmt - $appliedHere), 2) : 0.0;
                if ($method === 'cash') {
                    $cashNetToShift = round($cashNetToShift + $appliedHere, 2);
                } else {
                    $nonCashNetToShift = round($nonCashNetToShift + $appliedHere, 2);
                }
                $preparedPayments[] = [
                    'payment_method' => $method,
                    'amount_paid' => $rawAmt,
                    'change_amount' => $changeHere,
                    'reference_number' => $pRow['reference_number'] ?? null,
                    'payment_type' => 'checkout',
                    'collected_by_user_id' => $user->id,
                ];
            }
            $changeAmount = round(collect($preparedPayments)->sum('change_amount'), 2);
            $primaryMethod = count($preparedPayments) > 0 ? $preparedPayments[0]['payment_method'] : ($validated['payment_method'] ?? 'cash');

            // Generate Unique Invoice Number & Atomic Daily Queue Number
            $queueNumber = null;
            if (!empty($effectiveSettings['pos_auto_queue_number'])) {
                Outlet::whereKey($outletId)->lockForUpdate()->first();
                $maxQ = Transaction::where('outlet_id', $outletId)
                    ->whereDate('created_at', today())
                    ->max('queue_number');
                $queueNumber = ((int) ($maxQ ?? 0)) + 1;
            }

            $datePrefix = date('Ymd');
            $uniqueCode = strtoupper(Str::random(4));
            $invoiceNumber = "INV-{$outletId}-{$datePrefix}-{$uniqueCode}";

            // 1. Create Transaction
            $transaction = Transaction::create([
                'business_id' => $businessId,
                'outlet_id' => $outletId,
                'cashier_id' => $user->id,
                'shift_id' => $shift ? $shift->id : null,
                'customer_id' => $validated['customer_id'] ?? null,
                'invoice_number' => $invoiceNumber,
                'queue_number' => $queueNumber,
                'subtotal' => $subtotal,
                'discount_type' => $validated['discount_type'] ?? null,
                'discount_amount' => $storedDiscountAmount,
                'discount_total' => $discountTotal,
                'tax_percentage' => $taxPercentage,
                'tax_amount' => $taxAmount,
                'service_charge_amount' => $serviceChargeAmount,
                'rounding_amount' => $roundingAmount,
                'total_amount' => $totalAmount,
                'paid_total' => $appliedTotal,
                'due_amount' => $dueAmount,
                'payment_status' => 'paid',
                'receivable_status' => $receivableStatus,
                'receivable_due_date' => $dueAmount > 0 ? ($validated['receivable_due_date'] ?? null) : null,
                'notes' => $validated['notes'] ?? null,
            ]);

            // 2. Insert Items & Deduct Finished Stock / Recipe Ingredients with Movement Log
            foreach ($itemsToProcess as $item) {
                $product = $item['product'];
                $inventory = $item['inventory'];
                $recipes = $item['recipes'];
                $qty = $item['quantity'];

                $itemBuyPrice = (float) $product->buy_price;
                $recipeSnapshot = null;

                if (!$product->isService() && $recipes && $recipes->isNotEmpty()) {
                    $recipeSnapshot = [];
                    $unitRecipeCost = 0.0;
                    foreach ($recipes as $rec) {
                        $iid = (int) $rec->ingredient_id;
                        $ing = $rec->ingredient;
                        $reqPerUnit = (float) $rec->quantity_required;
                        $unitRecipeCost += $reqPerUnit * (float) $ing->cost_per_unit;
                        $deductQty = round($reqPerUnit * $qty, 3);

                        $ingInv = $lockedIngredientInventories[$iid];
                        $beforeIng = round((float) $ingInv->stock_quantity, 3);
                        $afterIng = round($beforeIng - $deductQty, 3);
                        $ingInv->update(['stock_quantity' => $afterIng]);

                        IngredientMovement::create([
                            'business_id' => $businessId,
                            'outlet_id' => $outletId,
                            'ingredient_id' => $iid,
                            'type' => 'sale',
                            'quantity_before' => $beforeIng,
                            'quantity_change' => -$deductQty,
                            'quantity_after' => $afterIng,
                            'reason' => "Resep #{$invoiceNumber}: {$product->name} x{$qty}",
                            'user_id' => $user->id,
                            'reference_type' => 'Transaction',
                            'reference_id' => $transaction->id,
                        ]);

                        $recipeSnapshot[] = [
                            'ingredient_id' => $iid,
                            'ingredient_name' => $ing->name,
                            'unit_name' => $ing->unit_name,
                            'quantity_deducted' => $deductQty,
                        ];
                    }
                    $itemBuyPrice = round($unitRecipeCost, 2);
                }

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'performed_by_user_id' => $item['performed_by_user_id'],
                    'commission_rate' => $item['commission_rate'],
                    'commission_amount' => $item['commission_amount'],
                    'wholesale_applied' => $item['wholesale_applied'],
                    'product_name' => $product->name,
                    'item_type' => $product->isService() ? 'service' : 'product',
                    'buy_price' => $itemBuyPrice,
                    'sell_price' => $item['unit_sell_price'],
                    'quantity' => $qty,
                    'discount_amount' => $item['discount_amount'],
                    'subtotal' => $item['line_subtotal'],
                    'recipe_snapshot' => $recipeSnapshot,
                ]);

                if (!$product->isService() && !$recipes && $inventory) {
                    // Update Standard Finished Goods Stock
                    $beforeStock = $inventory->stock_quantity;
                    $afterStock = $beforeStock - $qty;
                    $inventory->update(['stock_quantity' => $afterStock]);

                    // Stock Movement Record
                    StockMovement::create([
                        'business_id' => $businessId,
                        'outlet_id' => $outletId,
                        'product_id' => $product->id,
                        'type' => 'sale',
                        'quantity_before' => $beforeStock,
                        'quantity_change' => -$qty,
                        'quantity_after' => $afterStock,
                        'reason' => "Penjualan Struk #{$invoiceNumber}",
                        'user_id' => $user->id,
                        'reference_type' => 'Transaction',
                        'reference_id' => $transaction->id,
                    ]);
                }
            }

            // 3. Record Payment(s) (Supports Split Payment & Partial/Zero Kasbon DP)
            foreach ($preparedPayments as $payRow) {
                Payment::create(array_merge(['transaction_id' => $transaction->id], $payRow));
            }

            // 4. Update Shift Totals (Only actually collected cash & non-cash amounts!)
            if ($shift) {
                if ($cashNetToShift > 0) {
                    $shift->increment('cash_sales_total', $cashNetToShift);
                }
                if ($nonCashNetToShift > 0) {
                    $shift->increment('non_cash_sales_total', $nonCashNetToShift);
                }
            }

            ActivityLog::record(
                $businessId,
                $user->id,
                'pos_checkout',
                'Transaction',
                $transaction->id,
                [
                    'invoice_number' => $transaction->invoice_number,
                    'outlet_id' => (int) $outletId,
                    'payment_method' => count($preparedPayments) > 1 ? 'split' : $primaryMethod,
                    'receivable_status' => $receivableStatus,
                    'items_count' => count($itemsToProcess),
                    'total_amount' => (float) $totalAmount,
                ],
                $request->ip()
            );

            $loadedTransaction = $transaction->load(['items.performer:id,name,job_title', 'payment', 'payments', 'customer', 'outlet', 'cashier']);
            if ($user->role !== 'owner' && $loadedTransaction->items) {
                $loadedTransaction->items->each->makeHidden('buy_price');
            }

            $receiptMethodLabel = count($preparedPayments) > 1
                ? collect($preparedPayments)->map(fn ($p) => strtoupper($p['payment_method']) . ' (' . number_format($p['amount_paid'], 0, ',', '.') . ')')->implode(' + ')
                : ($dueAmount > 0 && count($preparedPayments) === 0 ? 'KASBON' : strtoupper($primaryMethod));

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil diproses',
                'data' => [
                    'transaction' => $loadedTransaction,
                    'receipt' => [
                        'invoice_number' => $transaction->invoice_number,
                        'queue_number' => $queueNumber,
                        'date' => $transaction->created_at->format('d/m/Y H:i'),
                        'business_name' => $business->name,
                        'business_logo_url' => $business->logo_url,
                        'outlet_name' => $transaction->outlet->name,
                        'outlet_address' => $transaction->outlet->address,
                        'outlet_phone' => $transaction->outlet->phone,
                        'cashier_name' => $user->name,
                        'customer_name' => $transaction->customer ? $transaction->customer->name : 'Pelanggan Umum',
                        'customer_phone' => $transaction->customer ? $transaction->customer->phone : null,
                        'notes' => $transaction->notes,
                        'items' => $transaction->items->map(function ($it) {
                            return [
                                'name' => $it->product_name,
                                'qty' => $it->quantity,
                                'price' => $it->sell_price,
                                'subtotal' => $it->subtotal,
                                'performer_name' => $it->performer?->name,
                                'wholesale_applied' => (bool) $it->wholesale_applied,
                            ];
                        }),
                        'subtotal' => $subtotal,
                        'discount_total' => $discountTotal,
                        'service_charge_amount' => $serviceChargeAmount,
                        'rounding_amount' => $roundingAmount,
                        'tax_amount' => $taxAmount,
                        'total_amount' => $totalAmount,
                        'paid_total' => $appliedTotal,
                        'due_amount' => $dueAmount,
                        'receivable_status' => $receivableStatus,
                        'payment_method' => $receiptMethodLabel,
                        'payments' => $preparedPayments,
                        'reference_number' => $preparedPayments[0]['reference_number'] ?? null,
                        'amount_paid' => $sumTendered,
                        'change_amount' => $changeAmount,
                        'tax_percentage' => (float) $taxPercentage,
                        'receipt_header' => $outlet->receipt_header,
                        'footer' => $outlet->effectiveReceiptFooter($business),
                    ],
                ],
            ], 201);
            });
        } catch (\Throwable $e) {
            ActivityLog::record(
                $businessId,
                $user->id,
                'pos_checkout_failed',
                'Outlet',
                (int) $outletId,
                [
                    'error' => mb_substr($e->getMessage(), 0, 260),
                    'payment_method' => $validated['payment_method'] ?? null,
                    'items_count' => count($validated['items'] ?? []),
                ],
                $request->ip()
            );

            throw $e;
        }
    }

    /**
     * Hold Transaction (FR-027)
     */
    public function holdTransaction(Request $request)
    {
        if ($resp = $this->ensureCashier($request)) {
            return $resp;
        }

        $user = $request->user();
        $validated = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        [$outlet, $outletErr] = $this->resolveAuthorizedOutlet($user, $validated['outlet_id']);
        if ($outletErr) {
            return $outletErr;
        }
        if (!$outlet->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Outlet ini sedang dinonaktifkan oleh pemilik bisnis.',
            ], 422);
        }
        if ($user->role === 'cashier' && $user->business) {
            $settings = $user->business->resolvedFeatureSettings($outlet);
            if (!empty($validated['customer_id']) && empty($settings['pos_allow_customer'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pemilik bisnis menonaktifkan fitur pemilihan pelanggan pada outlet ini.',
                ], 403);
            }
            if (!empty(trim((string) ($validated['notes'] ?? ''))) && empty($settings['pos_allow_notes'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pemilik bisnis menonaktifkan fitur catatan pesanan pada outlet ini.',
                ], 403);
            }
        }
        if (!empty($validated['customer_id'])) {
            Customer::where('business_id', $user->business_id)->findOrFail($validated['customer_id']);
        }

        // Validate every held item belongs to an active product of this tenant and matches business focus mode
        $focusMode = $user->business ? $user->business->resolvedFocusMode() : 'both';
        $requestedPids = collect($validated['items'])->pluck('product_id')->unique()->values();
        $productsById = Product::where('business_id', $user->business_id)
            ->where('is_active', true)
            ->whereIn('id', $requestedPids)
            ->get()
            ->keyBy('id');

        if ($productsById->count() !== $requestedPids->count()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sebagian produk dalam keranjang tidak valid atau sudah diarsipkan.',
            ], 422);
        }
        foreach ($productsById as $pHold) {
            if (($focusMode === 'product' && $pHold->isService()) || ($focusMode === 'service' && !$pHold->isService())) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Item '{$pHold->name}' tidak sesuai dengan Mode Fokus Bisnis saat ini.",
                ], 422);
            }
        }

        $estimatedTotal = 0;
        $normalizedItems = [];
        foreach ($validated['items'] as $entry) {
            $prod = $productsById->get((int) $entry['product_id']);
            $qty = (int) $entry['quantity'];
            $estimatedTotal += ((float) $prod->sell_price) * $qty;
            $normalizedItems[] = [
                'product_id' => $prod->id,
                'product_name' => $prod->name,
                'quantity' => $qty,
            ];
        }

        $invoiceNumber = "HOLD-" . strtoupper(Str::random(6));

        $transaction = Transaction::create([
            'business_id' => $user->business_id,
            'outlet_id' => $outlet->id,
            'cashier_id' => $user->id,
            'customer_id' => $validated['customer_id'] ?? null,
            'invoice_number' => $invoiceNumber,
            'subtotal' => $estimatedTotal,
            'total_amount' => $estimatedTotal,
            'payment_status' => 'held',
            'notes' => json_encode([
                'items' => $normalizedItems,
                'user_notes' => $validated['notes'] ?? '',
            ]),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi berhasil ditahan',
            'data' => $transaction,
        ]);
    }

    /**
     * List Held Transactions (FR-027)
     */
    public function listHeld(Request $request)
    {
        $user = $request->user();
        [$outlet, $outletErr] = $this->resolveAuthorizedOutlet($user, $request->query('outlet_id'), false);
        if ($outletErr) {
            return $outletErr;
        }

        $query = Transaction::where('business_id', $user->business_id)
            ->where('payment_status', 'held')
            ->with('customer:id,name,phone')
            ->latest();

        if ($outlet) {
            $query->where('outlet_id', $outlet->id);
        }

        $held = $query->get()->map(function ($txn) {
            $decoded = json_decode((string) $txn->notes, true);
            $items = is_array($decoded['items'] ?? null) ? $decoded['items'] : [];
            $userNotes = is_string($decoded['user_notes'] ?? null) ? $decoded['user_notes'] : '';
            $txn->setAttribute('cart_payload', $items);
            $txn->setAttribute('items', collect($items)->map(fn ($it) => [
                'product_id' => $it['product_id'] ?? null,
                'product_name' => $it['product_name'] ?? ('Produk #' . ($it['product_id'] ?? '?')),
                'quantity' => $it['quantity'] ?? 1,
            ])->values());
            $txn->notes = $userNotes;
            return $txn;
        });

        return response()->json([
            'status' => 'success',
            'data' => $held,
        ]);
    }

    /**
     * Resume / Cancel Held Transaction (FR-027)
     */
    public function resumeHeld(Request $request, $id)
    {
        if ($resp = $this->ensureCashier($request)) {
            return $resp;
        }

        $user = $request->user();

        return DB::transaction(function () use ($user, $id) {
            $transaction = Transaction::where('business_id', $user->business_id)
                ->where('payment_status', 'held')
                ->with('outlet')
                ->lockForUpdate()
                ->findOrFail($id);

            if (!$user->outlet_id || (int) $transaction->outlet_id !== (int) $user->outlet_id) {
                return response()->json([
                    'status' => 'error',
                    'code' => 'OUTLET_ACCESS_DENIED',
                    'message' => 'Anda hanya dapat mengambil transaksi tertahan pada outlet tempat Anda ditugaskan.',
                ], 403);
            }

            $data = json_decode($transaction->notes, true) ?: [];
            $data['customer_id'] = $transaction->customer_id;
            $data['notes'] = $data['user_notes'] ?? '';
            $data['cart_payload'] = $data['items'] ?? [];
            $transaction->delete(); // Remove hold entry atomically inside lock

            return response()->json([
                'status' => 'success',
                'data' => $data,
            ]);
        });
    }

    /**
     * Transaction History (FR-032)
     */
    public function history(Request $request)
    {
        $user = $request->user();
        [$outlet, $outletErr] = $this->resolveAuthorizedOutlet($user, $request->query('outlet_id'), false);
        if ($outletErr) {
            return $outletErr;
        }

        $query = Transaction::where('business_id', $user->business_id)
            ->where('payment_status', '!=', 'held')
            ->with(['items.performer:id,name,job_title', 'payment', 'payments', 'customer', 'cashier', 'outlet'])
            ->latest();

        if ($outlet) {
            if ($user->role === 'cashier' && $user->business) {
                $settings = $user->business->resolvedFeatureSettings($outlet);
                if (empty($settings['pos_allow_history'])) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Pemilik bisnis menonaktifkan akses riwayat transaksi untuk kasir pada outlet ini.',
                    ], 403);
                }
            }
            $query->where('outlet_id', $outlet->id);
        } elseif ($user->role === 'cashier' && $user->business) {
            $settings = $user->business->resolvedFeatureSettings($user->outlet);
            if (empty($settings['pos_allow_history'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pemilik bisnis menonaktifkan akses riwayat transaksi untuk kasir pada outlet ini.',
                ], 403);
            }
        }

        if ($date = $request->query('date')) {
            $query->whereBetween('created_at', [
                \Carbon\Carbon::parse($date)->startOfDay(),
                \Carbon\Carbon::parse($date)->endOfDay(),
            ]);
        }

        $transactions = $query->paginate(100);
        if ($user->role !== 'owner') {
            $transactions->getCollection()->each(function ($txn) {
                if ($txn->relationLoaded('items') && $txn->items) {
                    $txn->items->each->makeHidden('buy_price');
                }
            });
        }

        return response()->json([
            'status' => 'success',
            'data' => $transactions,
        ]);
    }

    /**
     * Transaction Detail (FR-033)
     */
    public function detail(Request $request, $id)
    {
        $user = $request->user();
        $transaction = Transaction::where('business_id', $user->business_id)
            ->with(['items.performer:id,name,job_title', 'payment', 'payments', 'customer', 'outlet', 'cashier'])
            ->findOrFail($id);

        if ($user->role === 'cashier' && (!$user->outlet_id || (int) $transaction->outlet_id !== (int) $user->outlet_id)) {
            return response()->json([
                'status' => 'error',
                'code' => 'OUTLET_ACCESS_DENIED',
                'message' => 'Anda hanya dapat melihat detail transaksi pada outlet tempat Anda ditugaskan.',
            ], 403);
        }

        if ($user->role === 'cashier' && $user->business) {
            $settings = $user->business->resolvedFeatureSettings($transaction->outlet);
            if (empty($settings['pos_allow_history'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pemilik bisnis menonaktifkan akses detail riwayat transaksi untuk kasir pada outlet ini.',
                ], 403);
            }
        }

        if ($user->role !== 'owner' && $transaction->relationLoaded('items') && $transaction->items) {
            $transaction->items->each->makeHidden('buy_price');
        }

        return response()->json([
            'status' => 'success',
            'data' => $transaction,
        ]);
    }

    /**
     * Void / Refund Transaction (FR-034)
     */
    public function voidTransaction(Request $request, $id)
    {
        if ($resp = $this->ensureCashier($request)) {
            return $resp;
        }

        $user = $request->user();
        $validated = $request->validate([
            'reason' => 'required|string|min:5',
        ]);

        return DB::transaction(function () use ($user, $id, $validated, $request) {
            $transaction = Transaction::where('business_id', $user->business_id)
                ->with(['items', 'payment', 'payments', 'outlet'])
                ->lockForUpdate()
                ->findOrFail($id);

            if (!$user->outlet_id || (int) $transaction->outlet_id !== (int) $user->outlet_id) {
                return response()->json([
                    'status' => 'error',
                    'code' => 'OUTLET_ACCESS_DENIED',
                    'message' => 'Anda hanya dapat membatalkan transaksi pada outlet tempat Anda ditugaskan.',
                ], 403);
            }

            if ($user->role === 'cashier' && $user->business) {
                $settings = $user->business->resolvedFeatureSettings($transaction->outlet);
                if (empty($settings['pos_allow_void'])) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Pemilik bisnis menonaktifkan hak pembatalan transaksi (Void) untuk kasir pada outlet ini.',
                    ], 403);
                }
            }

            if ($transaction->payment_status === 'voided') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Transaksi ini sudah pernah dibatalkan sebelumnya.',
                ], 400);
            }

            if ($transaction->payment_status !== 'paid') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Hanya transaksi yang sudah lunas (paid) yang dapat di-void.',
                ], 422);
            }

            // Lock all affected finished-product inventory and raw-ingredient inventory rows in deterministic ID order before restoring
            $voidPids = $transaction->items
                ->filter(fn ($it) => ($it->item_type ?? 'product') !== 'service' && empty($it->recipe_snapshot))
                ->pluck('product_id')
                ->unique()
                ->map(fn ($pid) => (int) $pid)
                ->sort()
                ->values();
            $lockedVoidInventories = [];
            foreach ($voidPids as $pid) {
                $lockedVoidInventories[$pid] = Inventory::where('outlet_id', $transaction->outlet_id)
                    ->where('product_id', $pid)
                    ->lockForUpdate()
                    ->first();
            }

            $voidIids = $transaction->items
                ->flatMap(fn ($it) => is_array($it->recipe_snapshot) ? collect($it->recipe_snapshot)->pluck('ingredient_id') : collect())
                ->unique()
                ->map(fn ($iid) => (int) $iid)
                ->sort()
                ->values();
            $lockedVoidIngredients = [];
            foreach ($voidIids as $iid) {
                $lockedVoidIngredients[$iid] = IngredientInventory::where('outlet_id', $transaction->outlet_id)
                    ->where('ingredient_id', $iid)
                    ->lockForUpdate()
                    ->first();
            }

            // Restore Stock atomically via shared locked instances (skip services; restore recipe ingredients via snapshot)
            foreach ($transaction->items as $item) {
                if (($item->item_type ?? 'product') === 'service') {
                    continue;
                }

                if (!empty($item->recipe_snapshot) && is_array($item->recipe_snapshot)) {
                    foreach ($item->recipe_snapshot as $snap) {
                        $iid = (int) ($snap['ingredient_id'] ?? 0);
                        $restoreQty = round((float) ($snap['quantity_deducted'] ?? 0), 3);
                        $ingInv = $lockedVoidIngredients[$iid] ?? null;
                        if ($ingInv && $restoreQty > 0) {
                            $beforeIng = round((float) $ingInv->stock_quantity, 3);
                            $afterIng = round($beforeIng + $restoreQty, 3);
                            $ingInv->update(['stock_quantity' => $afterIng]);

                            IngredientMovement::create([
                                'business_id' => $user->business_id,
                                'outlet_id' => $transaction->outlet_id,
                                'ingredient_id' => $iid,
                                'type' => 'void',
                                'quantity_before' => $beforeIng,
                                'quantity_change' => $restoreQty,
                                'quantity_after' => $afterIng,
                                'reason' => "Void Resep #{$transaction->invoice_number}: {$validated['reason']}",
                                'user_id' => $user->id,
                                'reference_type' => 'Transaction',
                                'reference_id' => $transaction->id,
                            ]);
                        }
                    }
                    continue;
                }

                $inv = $lockedVoidInventories[(int) $item->product_id] ?? null;

                if ($inv) {
                    $before = $inv->stock_quantity;
                    $after = $before + $item->quantity;
                    $inv->update(['stock_quantity' => $after]);

                    StockMovement::create([
                        'business_id' => $user->business_id,
                        'outlet_id' => $transaction->outlet_id,
                        'product_id' => $item->product_id,
                        'type' => 'void',
                        'quantity_before' => $before,
                        'quantity_change' => $item->quantity,
                        'quantity_after' => $after,
                        'reason' => "Void Transaksi #{$transaction->invoice_number}: {$validated['reason']}",
                        'user_id' => $user->id,
                        'reference_type' => 'Transaction',
                        'reference_id' => $transaction->id,
                    ]);
                }
            }

            // Reconcile shift cash/non-cash drawer atomically with row lock (handles split/credit payments)
            $voidCashTotal = 0.0;
            $voidNonCashTotal = 0.0;
            if ($transaction->payments && $transaction->payments->isNotEmpty()) {
                foreach ($transaction->payments as $pmRow) {
                    $netAmt = max(0.0, (float) $pmRow->amount_paid - (float) ($pmRow->change_amount ?? 0));
                    if ($pmRow->payment_method === 'cash') {
                        $voidCashTotal += $netAmt;
                    } else {
                        $voidNonCashTotal += $netAmt;
                    }
                }
            } elseif ($transaction->payment) {
                $paidAmt = $transaction->paid_total > 0 ? (float) $transaction->paid_total : (float) $transaction->total_amount;
                if ($transaction->payment->payment_method === 'cash') {
                    $voidCashTotal = $paidAmt;
                } else {
                    $voidNonCashTotal = $paidAmt;
                }
            }

            if ($voidCashTotal > 0 || $voidNonCashTotal > 0) {
                $reconciledShift = null;
                if ($transaction->shift_id) {
                    $reconciledShift = CashierShift::where('id', $transaction->shift_id)
                        ->where('status', 'open')
                        ->lockForUpdate()
                        ->first();
                }

                if ($reconciledShift) {
                    if ($voidCashTotal > 0) {
                        $reconciledShift->decrement('cash_sales_total', $voidCashTotal);
                    }
                    if ($voidNonCashTotal > 0) {
                        $reconciledShift->decrement('non_cash_sales_total', $voidNonCashTotal);
                    }
                } elseif ($voidCashTotal > 0) {
                    $currentOpenShift = CashierShift::where('outlet_id', $transaction->outlet_id)
                        ->where('user_id', $user->id)
                        ->where('status', 'open')
                        ->latest('opened_at')
                        ->lockForUpdate()
                        ->first();
                    if ($currentOpenShift) {
                        $currentOpenShift->decrement('cash_sales_total', $voidCashTotal);
                    }
                }
            }

            $transaction->update([
                'payment_status' => 'voided',
                'due_amount' => 0,
            ]);

            ActivityLog::record(
                $user->business_id,
                $user->id,
                'pos_void_transaction',
                'Transaction',
                $transaction->id,
                ['invoice_number' => $transaction->invoice_number, 'reason' => $validated['reason']],
                $request->ip()
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil dibatalkan dan stok telah dikembalikan.',
            ]);
        });
    }
}
