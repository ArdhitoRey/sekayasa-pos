<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Business;
use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\IngredientInventory;
use App\Models\IngredientMovement;
use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductWholesaleTier;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\ProfitLossService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OperationsController extends Controller
{
    private function authorizeFeature(Request $request, string $featureKey, bool $ownerOnly = false, bool $allowCashier = false): array
    {
        $user = $request->user();
        if (!$user || !$user->business_id || !$user->business) {
            return [null, null, response()->json(['status' => 'error', 'message' => 'Fitur ini hanya tersedia untuk akun bisnis.'], 403)];
        }

        if ($ownerOnly && !$user->canManageBusiness()) {
            return [null, null, response()->json(['status' => 'error', 'message' => 'Akses fitur ini khusus Pemilik Bisnis (Owner).'], 403)];
        }
        if (!$ownerOnly && !$allowCashier && !$user->canManageOperations()) {
            return [null, null, response()->json(['status' => 'error', 'message' => 'Hanya Owner atau Admin Toko yang dapat mengakses fitur ini.'], 403)];
        }
        if ($allowCashier && !$user->canManageOperations() && $user->role !== 'cashier') {
            return [null, null, response()->json(['status' => 'error', 'message' => 'Akses fitur tidak diizinkan untuk peran Anda.'], 403)];
        }

        $business = $user->business;
        if (!$business->planSupportsFeature($featureKey)) {
            $meta = Business::planFeatureRequirements()[$featureKey] ?? ['min_plan' => 'Business', 'title' => $featureKey];
            return [null, null, response()->json([
                'status' => 'error',
                'code' => 'UPGRADE_REQUIRED',
                'required_plan' => $meta['min_plan'],
                'message' => "Fitur \"{$meta['title']}\" hanya tersedia mulai Paket {$meta['min_plan']}. Upgrade paket di menu Langganan untuk mengaktifkannya.",
            ], 403)];
        }

        $outlet = $user->outlet_id ? Outlet::where('business_id', $user->business_id)->find($user->outlet_id) : null;
        if (!$business->isFeatureActive($featureKey, $outlet)) {
            $meta = Business::planFeatureRequirements()[$featureKey] ?? ['title' => $featureKey];
            return [null, null, response()->json([
                'status' => 'error',
                'code' => 'FEATURE_DISABLED',
                'message' => "Fitur \"{$meta['title']}\" saat ini masih dinonaktifkan. Owner dapat mengaktifkannya di menu Pengaturan Fitur.",
            ], 403)];
        }

        return [$user, $business, null];
    }

    // ==================== 1. EXPENSES & SHIFT CASH IN/OUT (Starter+) ====================

    public function indexExpenses(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_expenses_cashflow', false, true);
        if ($err) {
            return $err;
        }

        $query = Expense::where('business_id', $user->business_id)
            ->with(['outlet:id,name', 'user:id,name,role'])
            ->latest('expense_date')
            ->latest('id');

        if ($user->role === 'cashier') {
            $query->where('outlet_id', $user->outlet_id ?: 0);
        } elseif ($outletId = $request->query('outlet_id')) {
            Outlet::where('business_id', $user->business_id)->findOrFail($outletId);
            $query->where('outlet_id', $outletId);
        }

        if ($type = $request->query('type')) {
            if (in_array($type, ['expense', 'cash_in', 'cash_out'], true)) {
                $query->where('type', $type);
            }
        }
        if ($start = $request->query('start_date')) {
            $query->whereDate('expense_date', '>=', Carbon::parse($start)->toDateString());
        }
        if ($end = $request->query('end_date')) {
            $query->whereDate('expense_date', '<=', Carbon::parse($end)->toDateString());
        }

        $rows = $query->limit(300)->get()->map(function ($ex) {
            $group = Expense::inferCostGroup($ex->category, $ex->cost_group, $ex->type);
            $ps = array_key_exists($ex->payment_source ?? '', Expense::PAYMENT_SOURCES) ? $ex->payment_source : 'cash';
            $ex->cost_group = $group;
            $ex->setAttribute('cost_group_label', Expense::costGroupLabel($group));
            $ex->setAttribute('payment_source', $ps);
            $ex->setAttribute('payment_source_label', Expense::PAYMENT_SOURCES[$ps]);
            return $ex;
        });

        if ($costGroup = $request->query('cost_group')) {
            if ($costGroup !== 'all') {
                $rows = $rows->where('cost_group', $costGroup)->values();
            }
        }

        $expenseOnly = $rows->where('type', 'expense')->values();
        $totalExpense = round((float) $expenseOnly->sum('amount'), 2);

        $byCostGroup = $expenseOnly
            ->groupBy('cost_group')
            ->map(function ($groupRows, $groupKey) use ($totalExpense) {
                $sum = round((float) $groupRows->sum('amount'), 2);
                return [
                    'cost_group' => $groupKey,
                    'label' => Expense::costGroupLabel($groupKey),
                    'total' => $sum,
                    'count' => $groupRows->count(),
                    'share_percentage' => $totalExpense > 0 ? round(($sum / $totalExpense) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $byCategory = $expenseOnly
            ->groupBy(fn ($r) => strtolower(trim((string) ($r->category ?: 'Operasional'))))
            ->map(function ($catRows) use ($totalExpense) {
                $first = $catRows->first();
                $sum = round((float) $catRows->sum('amount'), 2);
                return [
                    'category' => trim((string) ($first->category ?: 'Operasional')),
                    'cost_group' => $first->cost_group,
                    'group_label' => Expense::costGroupLabel($first->cost_group),
                    'total' => $sum,
                    'count' => $catRows->count(),
                    'share_percentage' => $totalExpense > 0 ? round(($sum / $totalExpense) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $byPaymentSource = collect(Expense::PAYMENT_SOURCES)->map(function ($label, $key) use ($expenseOnly) {
            return [
                'payment_source' => $key,
                'label' => $label,
                'total' => round((float) $expenseOnly->where('payment_source', $key)->sum('amount'), 2),
            ];
        })->values()->all();

        return response()->json([
            'status' => 'success',
            'data' => [
                'expenses' => $rows->values(),
                'summary' => [
                    'total_expense' => $totalExpense,
                    'expense_count' => $expenseOnly->count(),
                    'total_cash_in' => round((float) $rows->where('type', 'cash_in')->sum('amount'), 2),
                    'total_cash_out' => round((float) $rows->where('type', 'cash_out')->sum('amount'), 2),
                    'by_cost_group' => $byCostGroup,
                    'by_category' => $byCategory,
                    'by_payment_source' => $byPaymentSource,
                ],
                'catalog' => Expense::presetCatalog(),
            ],
        ]);
    }

    public function storeExpense(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_expenses_cashflow', false, true);
        if ($err) {
            return $err;
        }

        $validated = $request->validate([
            'outlet_id' => 'nullable|exists:outlets,id',
            'type' => 'required|in:expense,cash_in,cash_out',
            'category' => 'required|string|max:80',
            'cost_group' => 'nullable|string|max:40',
            'amount' => 'required|numeric|gt:0',
            'payment_source' => 'nullable|in:cash,bank_transfer,ewallet,other',
            'description' => 'required|string|min:3|max:255',
            'expense_date' => 'nullable|date',
            'reference_no' => 'nullable|string|max:60',
            'attach_to_shift' => 'nullable|boolean',
        ]);

        if ($user->role === 'cashier' && !in_array($validated['type'], ['cash_in', 'cash_out'], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kasir hanya dapat mencatat Kas Masuk / Kas Keluar laci shift.',
            ], 403);
        }

        $targetOutletId = $user->role === 'cashier'
            ? $user->outlet_id
            : ($validated['outlet_id'] ?: ($user->outlet_id ?: Outlet::where('business_id', $user->business_id)->value('id')));

        if (!$targetOutletId) {
            return response()->json(['status' => 'error', 'message' => 'Outlet belum ditentukan.'], 422);
        }
        $outlet = Outlet::where('business_id', $user->business_id)->findOrFail($targetOutletId);

        return DB::transaction(function () use ($user, $outlet, $validated, $request) {
            $shiftId = null;
            $amount = round((float) $validated['amount'], 2);

            if ($user->role === 'cashier' || !empty($validated['attach_to_shift'])) {
                $shift = CashierShift::where('outlet_id', $outlet->id)
                    ->where('status', 'open')
                    ->when($user->role === 'cashier', fn ($q) => $q->where('user_id', $user->id))
                    ->latest('opened_at')
                    ->lockForUpdate()
                    ->first();

                if ($user->role === 'cashier' && !$shift) {
                    return response()->json(['status' => 'error', 'message' => 'Buka shift kasir terlebih dahulu sebelum mencatat kas masuk/keluar laci.'], 422);
                }

                if ($shift) {
                    $shiftId = $shift->id;
                    if ($validated['type'] === 'cash_in') {
                        $shift->increment('cash_in_total', $amount);
                    } elseif ($validated['type'] === 'cash_out') {
                        $shift->increment('cash_out_total', $amount);
                    }
                }
            }

            $resolvedGroup = Expense::inferCostGroup($validated['category'], $validated['cost_group'] ?? null, $validated['type']);
            $paymentSource = $validated['payment_source'] ?? 'cash';

            $expense = Expense::create([
                'business_id' => $user->business_id,
                'outlet_id' => $outlet->id,
                'shift_id' => $shiftId,
                'user_id' => $user->id,
                'type' => $validated['type'],
                'category' => trim($validated['category']),
                'cost_group' => $resolvedGroup,
                'amount' => $amount,
                'payment_source' => $paymentSource,
                'description' => trim($validated['description']),
                'expense_date' => !empty($validated['expense_date']) ? Carbon::parse($validated['expense_date'])->toDateString() : now()->toDateString(),
                'reference_no' => $validated['reference_no'] ?? null,
            ]);
            $expense->setAttribute('cost_group_label', Expense::costGroupLabel($resolvedGroup));
            $expense->setAttribute('payment_source_label', Expense::PAYMENT_SOURCES[$paymentSource] ?? 'Tunai / Kas Usaha');

            ActivityLog::record(
                $user->business_id,
                $user->id,
                'expense_recorded',
                'Expense',
                $expense->id,
                ['type' => $expense->type, 'amount' => (float) $amount, 'category' => $expense->category],
                $request->ip()
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Catatan kas / pengeluaran berhasil disimpan.',
                'data' => $expense->load(['outlet:id,name', 'user:id,name,role']),
            ], 201);
        });
    }

    public function deleteExpense(Request $request, $id)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_expenses_cashflow', true);
        if ($err) {
            return $err;
        }

        return DB::transaction(function () use ($user, $id) {
            $expense = Expense::where('business_id', $user->business_id)->lockForUpdate()->findOrFail($id);

            if ($expense->shift_id) {
                $shift = CashierShift::lockForUpdate()->find($expense->shift_id);
                if ($shift && $shift->status === 'closed') {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Catatan kas yang sudah masuk ke shift kasir tertutup tidak dapat dihapus demi integritas audit.',
                    ], 422);
                }
                if ($shift && $shift->status === 'open') {
                    if ($expense->type === 'cash_in') {
                        $shift->decrement('cash_in_total', $expense->amount);
                    } elseif ($expense->type === 'cash_out') {
                        $shift->decrement('cash_out_total', $expense->amount);
                    }
                }
            }

            $expense->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Catatan pengeluaran berhasil dihapus.',
            ]);
        });
    }

    public function updateExpense(Request $request, $id)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_expenses_cashflow', true);
        if ($err) {
            return $err;
        }

        $validated = $request->validate([
            'outlet_id' => 'nullable|exists:outlets,id',
            'type' => 'required|in:expense,cash_in,cash_out',
            'category' => 'required|string|max:80',
            'cost_group' => 'nullable|string|max:40',
            'amount' => 'required|numeric|gt:0',
            'payment_source' => 'nullable|in:cash,bank_transfer,ewallet,other',
            'description' => 'required|string|min:3|max:255',
            'expense_date' => 'nullable|date',
            'reference_no' => 'nullable|string|max:60',
        ]);

        return DB::transaction(function () use ($user, $id, $validated, $request) {
            $expense = Expense::where('business_id', $user->business_id)->lockForUpdate()->findOrFail($id);

            $targetOutletId = $validated['outlet_id'] ?: $expense->outlet_id;
            $outlet = Outlet::where('business_id', $user->business_id)->findOrFail($targetOutletId);

            if ($expense->shift_id) {
                $shift = CashierShift::lockForUpdate()->find($expense->shift_id);
                if ($shift && $shift->status === 'closed') {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Catatan kas pada shift tertutup tidak dapat diubah demi integritas audit.',
                    ], 422);
                }
                if ($shift && $shift->status === 'open') {
                    if ($expense->type === 'cash_in') {
                        $shift->decrement('cash_in_total', $expense->amount);
                    } elseif ($expense->type === 'cash_out') {
                        $shift->decrement('cash_out_total', $expense->amount);
                    }
                    $newAmt = round((float) $validated['amount'], 2);
                    if ($validated['type'] === 'cash_in') {
                        $shift->increment('cash_in_total', $newAmt);
                    } elseif ($validated['type'] === 'cash_out') {
                        $shift->increment('cash_out_total', $newAmt);
                    }
                }
            }

            $newAmount = round((float) $validated['amount'], 2);
            $resolvedGroup = Expense::inferCostGroup($validated['category'], $validated['cost_group'] ?? null, $validated['type']);
            $paymentSource = $validated['payment_source'] ?? ($expense->payment_source ?: 'cash');

            $expense->update([
                'outlet_id' => $outlet->id,
                'type' => $validated['type'],
                'category' => trim($validated['category']),
                'cost_group' => $resolvedGroup,
                'amount' => $newAmount,
                'payment_source' => $paymentSource,
                'description' => trim($validated['description']),
                'expense_date' => !empty($validated['expense_date']) ? Carbon::parse($validated['expense_date'])->toDateString() : $expense->expense_date,
                'reference_no' => $validated['reference_no'] ?? null,
            ]);

            $expense->refresh();
            $expense->setAttribute('cost_group_label', Expense::costGroupLabel($resolvedGroup));
            $expense->setAttribute('payment_source_label', Expense::PAYMENT_SOURCES[$paymentSource] ?? 'Tunai / Kas Usaha');

            ActivityLog::record(
                $user->business_id,
                $user->id,
                'expense_updated',
                'Expense',
                $expense->id,
                ['type' => $expense->type, 'amount' => (float) $newAmount, 'category' => $expense->category],
                $request->ip()
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Catatan biaya berhasil diperbarui.',
                'data' => $expense->load(['outlet:id,name', 'user:id,name,role']),
            ]);
        });
    }

    public function copyPreviousMonthExpenses(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_expenses_cashflow', true);
        if ($err) {
            return $err;
        }

        $validated = $request->validate([
            'outlet_id' => 'nullable|exists:outlets,id',
            'target_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'cost_groups' => 'nullable|array',
            'include_all' => 'nullable|boolean',
        ]);

        if (!empty($validated['outlet_id'])) {
            Outlet::where('business_id', $user->business_id)->findOrFail($validated['outlet_id']);
        }

        $targetStart = !empty($validated['target_month'])
            ? Carbon::createFromFormat('Y-m', $validated['target_month'])->startOfMonth()
            : Carbon::today()->startOfMonth();
        $targetEnd = $targetStart->copy()->endOfMonth();

        $sourceStart = $targetStart->copy()->subMonthNoOverflow()->startOfMonth();
        $sourceEnd = $sourceStart->copy()->endOfMonth();

        $allowedGroups = !empty($validated['cost_groups'])
            ? array_values(array_map('strval', $validated['cost_groups']))
            : ['payroll', 'utilities', 'rent'];
        $includeAll = !empty($validated['include_all']);

        $sourceRows = Expense::where('business_id', $user->business_id)
            ->where('type', 'expense')
            ->whereBetween('expense_date', [$sourceStart->toDateString(), $sourceEnd->toDateString()])
            ->when(!empty($validated['outlet_id']), fn ($q) => $q->where('outlet_id', $validated['outlet_id']))
            ->orderBy('expense_date')
            ->get()
            ->filter(function ($row) use ($includeAll, $allowedGroups) {
                if ($includeAll) {
                    return true;
                }
                $grp = Expense::inferCostGroup($row->category, $row->cost_group, 'expense');
                return in_array($grp, $allowedGroups, true);
            })
            ->values();

        if ($sourceRows->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Tidak ada catatan biaya rutin (Gaji / Listrik / Air / Sewa) dari bulan ' . $sourceStart->format('m/Y') . ' untuk disalin.',
                'data' => [
                    'copied_count' => 0,
                    'skipped_count' => 0,
                    'source_month' => $sourceStart->format('Y-m'),
                    'target_month' => $targetStart->format('Y-m'),
                    'expenses' => [],
                ],
            ]);
        }

        $existingTarget = Expense::where('business_id', $user->business_id)
            ->where('type', 'expense')
            ->whereBetween('expense_date', [$targetStart->toDateString(), $targetEnd->toDateString()])
            ->when(!empty($validated['outlet_id']), fn ($q) => $q->where('outlet_id', $validated['outlet_id']))
            ->get();

        $existingSignatures = [];
        foreach ($existingTarget as $ex) {
            $sig = $ex->outlet_id . '|' . strtolower(trim($ex->category)) . '|' . strtolower(trim($ex->description)) . '|' . round((float) $ex->amount, 2);
            $existingSignatures[$sig] = true;
        }

        $created = [];
        $skipped = 0;

        DB::transaction(function () use ($sourceRows, $existingSignatures, $targetStart, $user, &$created, &$skipped, $request) {
            foreach ($sourceRows as $src) {
                $sig = $src->outlet_id . '|' . strtolower(trim($src->category)) . '|' . strtolower(trim($src->description)) . '|' . round((float) $src->amount, 2);
                if (isset($existingSignatures[$sig])) {
                    $skipped++;
                    continue;
                }
                $srcDay = $src->expense_date ? (int) Carbon::parse($src->expense_date)->day : 1;
                $targetDay = min($srcDay, $targetStart->daysInMonth);
                $newDate = $targetStart->copy()->day($targetDay)->toDateString();
                $grp = Expense::inferCostGroup($src->category, $src->cost_group, 'expense');
                $ps = array_key_exists($src->payment_source ?? '', Expense::PAYMENT_SOURCES) ? $src->payment_source : 'cash';

                $copy = Expense::create([
                    'business_id' => $user->business_id,
                    'outlet_id' => $src->outlet_id,
                    'shift_id' => null,
                    'user_id' => $user->id,
                    'type' => 'expense',
                    'category' => $src->category,
                    'cost_group' => $grp,
                    'amount' => round((float) $src->amount, 2),
                    'payment_source' => $ps,
                    'description' => $src->description,
                    'expense_date' => $newDate,
                    'reference_no' => $src->reference_no,
                ]);
                $existingSignatures[$sig] = true;
                $created[] = $copy->load(['outlet:id,name', 'user:id,name,role']);
            }

            if (count($created) > 0) {
                ActivityLog::record(
                    $user->business_id,
                    $user->id,
                    'expenses_copied_previous_month',
                    'Expense',
                    $created[0]->id,
                    ['copied_count' => count($created), 'target_month' => $targetStart->format('Y-m')],
                    $request->ip()
                );
            }
        });

        $msg = count($created) > 0
            ? count($created) . ' pos biaya rutin dari ' . $sourceStart->format('m/Y') . ' disalin ke ' . $targetStart->format('m/Y') . ($skipped > 0 ? " ({$skipped} duplikat dilewati)." : '.')
            : "Semua {$skipped} pos biaya rutin dari bulan " . $sourceStart->format('m/Y') . ' sudah tercatat pada bulan ' . $targetStart->format('m/Y') . '.';

        return response()->json([
            'status' => 'success',
            'message' => $msg,
            'data' => [
                'copied_count' => count($created),
                'skipped_count' => $skipped,
                'source_month' => $sourceStart->format('Y-m'),
                'target_month' => $targetStart->format('Y-m'),
                'expenses' => $created,
            ],
        ]);
    }

    // ==================== 2. SUPPLIERS & PURCHASES (Business+) ====================

    public function indexSuppliers(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_supplier_purchases');
        if ($err) {
            return $err;
        }

        $suppliers = Supplier::where('business_id', $user->business_id)
            ->orderBy('name')
            ->get();

        return response()->json(['status' => 'success', 'data' => $suppliers]);
    }

    public function storeSupplier(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_supplier_purchases');
        if ($err) {
            return $err;
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:500',
        ]);

        $supplier = Supplier::create([
            'business_id' => $user->business_id,
            'name' => trim($validated['name']),
            'contact_name' => $validated['contact_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Supplier berhasil ditambahkan.',
            'data' => $supplier,
        ], 201);
    }

    public function deleteSupplier(Request $request, $id)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_supplier_purchases');
        if ($err) {
            return $err;
        }

        $supplier = Supplier::where('business_id', $user->business_id)->findOrFail($id);
        if (Purchase::where('supplier_id', $supplier->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Supplier memiliki riwayat Purchase Order sehingga tidak dapat dihapus.',
            ], 422);
        }

        $supplier->delete();

        return response()->json(['status' => 'success', 'message' => 'Supplier berhasil dihapus.']);
    }

    public function indexPurchases(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_supplier_purchases');
        if ($err) {
            return $err;
        }

        $query = Purchase::where('business_id', $user->business_id)
            ->with(['supplier:id,name,phone', 'outlet:id,name', 'user:id,name,role', 'items.product:id,name,sku', 'items.ingredient:id,name,unit_name'])
            ->latest('id');

        if ($outletId = $request->query('outlet_id')) {
            Outlet::where('business_id', $user->business_id)->findOrFail($outletId);
            $query->where('outlet_id', $outletId);
        }

        $purchases = $query->limit(150)->get();
        if ($user->role !== 'owner') {
            $purchases->each(function ($po) {
                $po->makeHidden('total_amount');
                if ($po->items) {
                    $po->items->each->makeHidden(['buy_price', 'subtotal']);
                }
            });
        }

        return response()->json(['status' => 'success', 'data' => $purchases]);
    }

    private function applyPurchaseStockReceipt(Purchase $purchase, User $user, bool $syncBuyPrice = true): void
    {
        $purchase->loadMissing('items');
        $prodItems = $purchase->items->where('target_type', 'product')->filter(fn ($it) => $it->product_id);
        $ingItems = $purchase->items->where('target_type', 'ingredient')->filter(fn ($it) => $it->ingredient_id);

        $prodIds = $prodItems->pluck('product_id')->unique()->sort()->values();
        foreach ($prodIds as $pid) {
            $prod = Product::where('business_id', $purchase->business_id)->lockForUpdate()->findOrFail($pid);
            if ($prod->isService() || $prod->uses_recipe) {
                throw new \InvalidArgumentException("Produk '{$prod->name}' bertipe Jasa/Resep sehingga stoknya tidak diterima sebagai barang jadi.");
            }
            $totalAdded = (int) $prodItems->where('product_id', $pid)->sum(fn ($it) => (int) round((float) $it->quantity));
            $inv = Inventory::where('outlet_id', $purchase->outlet_id)->where('product_id', $pid)->lockForUpdate()->first();
            if (!$inv) {
                try {
                    Inventory::create(['business_id' => $purchase->business_id, 'outlet_id' => $purchase->outlet_id, 'product_id' => $pid, 'stock_quantity' => 0]);
                } catch (QueryException $e) {
                }
                $inv = Inventory::where('outlet_id', $purchase->outlet_id)->where('product_id', $pid)->lockForUpdate()->firstOrFail();
            }
            $before = (int) $inv->stock_quantity;
            $after = $before + $totalAdded;
            $inv->update(['stock_quantity' => $after]);

            StockMovement::create([
                'business_id' => $purchase->business_id,
                'outlet_id' => $purchase->outlet_id,
                'product_id' => $pid,
                'type' => 'purchase_in',
                'quantity_before' => $before,
                'quantity_change' => $totalAdded,
                'quantity_after' => $after,
                'reason' => "Kulakan PO #{$purchase->po_number}",
                'user_id' => $user->id,
                'reference_type' => 'Purchase',
                'reference_id' => $purchase->id,
            ]);

            if ($user->role === 'owner' && $syncBuyPrice) {
                $latestPrice = (float) $prodItems->where('product_id', $pid)->last()->buy_price;
                if ($latestPrice >= 0) {
                    $prod->update(['buy_price' => $latestPrice]);
                }
            }
        }

        $ingIds = $ingItems->pluck('ingredient_id')->unique()->sort()->values();
        foreach ($ingIds as $iid) {
            $ing = Ingredient::where('business_id', $purchase->business_id)->where('is_active', true)->lockForUpdate()->findOrFail($iid);
            $totalAdded = round((float) $ingItems->where('ingredient_id', $iid)->sum('quantity'), 3);
            $ingInv = IngredientInventory::where('outlet_id', $purchase->outlet_id)->where('ingredient_id', $iid)->lockForUpdate()->first();
            if (!$ingInv) {
                try {
                    IngredientInventory::create(['business_id' => $purchase->business_id, 'outlet_id' => $purchase->outlet_id, 'ingredient_id' => $iid, 'stock_quantity' => 0]);
                } catch (QueryException $e) {
                }
                $ingInv = IngredientInventory::where('outlet_id', $purchase->outlet_id)->where('ingredient_id', $iid)->lockForUpdate()->firstOrFail();
            }
            $before = round((float) $ingInv->stock_quantity, 3);
            $after = round($before + $totalAdded, 3);
            $ingInv->update(['stock_quantity' => $after]);

            IngredientMovement::create([
                'business_id' => $purchase->business_id,
                'outlet_id' => $purchase->outlet_id,
                'ingredient_id' => $iid,
                'type' => 'purchase',
                'quantity_before' => $before,
                'quantity_change' => $totalAdded,
                'quantity_after' => $after,
                'reason' => "Kulakan PO #{$purchase->po_number}",
                'user_id' => $user->id,
                'reference_type' => 'Purchase',
                'reference_id' => $purchase->id,
            ]);

            if ($user->role === 'owner' && $syncBuyPrice) {
                $latestPrice = round((float) $ingItems->where('ingredient_id', $iid)->last()->buy_price, 4);
                if ($latestPrice >= 0) {
                    $ing->update(['cost_per_unit' => $latestPrice]);
                    Product::where('business_id', $purchase->business_id)
                        ->where('uses_recipe', true)
                        ->whereHas('recipes', fn ($q) => $q->where('ingredient_id', $iid))
                        ->get()
                        ->each->syncBuyPriceFromRecipe();
                }
            }
        }
    }

    public function storePurchase(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_supplier_purchases');
        if ($err) {
            return $err;
        }

        if ($business->resolvedFocusMode() === 'service') {
            return response()->json([
                'status' => 'error',
                'message' => 'Pembelian stok supplier tidak tersedia pada Mode Fokus Jasa Saja.',
            ], 422);
        }

        $validated = $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'status' => 'nullable|in:ordered,received',
            'sync_buy_price' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.target_type' => 'required|in:product,ingredient',
            'items.*.product_id' => 'nullable|integer',
            'items.*.ingredient_id' => 'nullable|integer',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.buy_price' => ($user->role === 'owner' ? 'required|numeric|min:0' : 'nullable|numeric|min:0'),
        ]);

        $outlet = Outlet::where('business_id', $user->business_id)->findOrFail($validated['outlet_id']);
        $supplier = Supplier::where('business_id', $user->business_id)->findOrFail($validated['supplier_id']);
        $status = $validated['status'] ?? 'received';

        return DB::transaction(function () use ($user, $business, $outlet, $supplier, $validated, $status, $request) {
            $poNumber = 'PO-' . date('Ymd') . '-' . strtoupper(Str::random(4));
            $totalAmount = 0.0;

            $purchase = Purchase::create([
                'business_id' => $business->id,
                'outlet_id' => $outlet->id,
                'supplier_id' => $supplier->id,
                'user_id' => $user->id,
                'po_number' => $poNumber,
                'status' => $status,
                'total_amount' => 0,
                'received_at' => $status === 'received' ? now() : null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $entry) {
                $targetType = $entry['target_type'];
                $qty = round((float) $entry['quantity'], 3);
                $buyPrice = $user->role === 'owner' ? round((float) ($entry['buy_price'] ?? 0), 2) : 0.0;

                if ($targetType === 'product') {
                    $prod = Product::where('business_id', $business->id)->where('is_active', true)->findOrFail((int) ($entry['product_id'] ?? 0));
                    if ($prod->isService() || $prod->uses_recipe) {
                        abort(422, "Produk '{$prod->name}' bertipe Jasa/Resep dan tidak bisa dikulak sebagai barang jadi.");
                    }
                    $qty = max(1, (int) round($qty));
                    $lineSub = round($qty * $buyPrice, 2);
                    $totalAmount += $lineSub;
                    PurchaseItem::create([
                        'purchase_id' => $purchase->id,
                        'target_type' => 'product',
                        'product_id' => $prod->id,
                        'ingredient_id' => null,
                        'quantity' => $qty,
                        'buy_price' => $buyPrice,
                        'subtotal' => $lineSub,
                    ]);
                } else {
                    if (!$business->isFeatureActive('feature_bom_recipes')) {
                        abort(422, 'Aktifkan modul Bahan Baku & Resep terlebih dahulu untuk membeli bahan baku.');
                    }
                    $ing = Ingredient::where('business_id', $business->id)->where('is_active', true)->findOrFail((int) ($entry['ingredient_id'] ?? 0));
                    $lineSub = round($qty * $buyPrice, 2);
                    $totalAmount += $lineSub;
                    PurchaseItem::create([
                        'purchase_id' => $purchase->id,
                        'target_type' => 'ingredient',
                        'product_id' => null,
                        'ingredient_id' => $ing->id,
                        'quantity' => $qty,
                        'buy_price' => $buyPrice,
                        'subtotal' => $lineSub,
                    ]);
                }
            }

            $purchase->update(['total_amount' => round($totalAmount, 2)]);

            if ($status === 'received') {
                $this->applyPurchaseStockReceipt($purchase, $user, (bool) ($validated['sync_buy_price'] ?? true));
            }

            ActivityLog::record(
                $business->id,
                $user->id,
                'purchase_recorded',
                'Purchase',
                $purchase->id,
                ['po_number' => $poNumber, 'status' => $status, 'supplier_id' => $supplier->id],
                $request->ip()
            );

            $loaded = $purchase->fresh(['supplier:id,name', 'outlet:id,name', 'items.product:id,name', 'items.ingredient:id,name,unit_name']);
            if ($user->role !== 'owner') {
                $loaded->makeHidden('total_amount');
                $loaded->items->each->makeHidden(['buy_price', 'subtotal']);
            }

            return response()->json([
                'status' => 'success',
                'message' => $status === 'received'
                    ? "Purchase Order #{$poNumber} disimpan dan stok otomatis bertambah."
                    : "Purchase Order #{$poNumber} tercatat (Menunggu Diterima).",
                'data' => $loaded,
            ], 201);
        });
    }

    public function receivePurchase(Request $request, $id)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_supplier_purchases');
        if ($err) {
            return $err;
        }

        return DB::transaction(function () use ($user, $id, $request) {
            $purchase = Purchase::where('business_id', $user->business_id)->lockForUpdate()->findOrFail($id);
            if ($purchase->status !== 'ordered') {
                return response()->json(['status' => 'error', 'message' => 'PO ini sudah diterima atau dibatalkan sebelumnya.'], 422);
            }

            $this->applyPurchaseStockReceipt($purchase, $user, (bool) $request->input('sync_buy_price', true));
            $purchase->update(['status' => 'received', 'received_at' => now()]);

            return response()->json([
                'status' => 'success',
                'message' => "PO #{$purchase->po_number} berhasil diterima dan stok diperbarui.",
            ]);
        });
    }

    // ==================== 3. STAFF SERVICE COMMISSION (Business+) ====================

    public function serviceExecutors(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_staff_commission', false, true);
        if ($err) {
            return $err;
        }

        $outletId = $request->query('outlet_id', $user->outlet_id);
        $staff = User::where('business_id', $user->business_id)
            ->where('is_active', true)
            ->when($outletId, fn ($q) => $q->where(function ($sub) use ($outletId) {
                $sub->where('outlet_id', $outletId)->orWhere('role', 'owner');
            }))
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'job_title', 'outlet_id', 'service_commission_rate']);

        return response()->json(['status' => 'success', 'data' => $staff]);
    }

    public function commissionReport(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_staff_commission', true);
        if ($err) {
            return $err;
        }

        $outletId = $request->query('outlet_id');
        if ($outletId) {
            Outlet::where('business_id', $user->business_id)->findOrFail($outletId);
        }
        $startAt = Carbon::parse($request->query('start_date', Carbon::today()->startOfMonth()->toDateString()))->startOfDay();
        $endAt = Carbon::parse($request->query('end_date', Carbon::today()->toDateString()))->endOfDay();

        $rows = TransactionItem::join('transactions as t', 't.id', '=', 'transaction_items.transaction_id')
            ->join('users as u', 'u.id', '=', 'transaction_items.performed_by_user_id')
            ->where('t.business_id', $user->business_id)
            ->where('t.payment_status', 'paid')
            ->whereNotNull('transaction_items.performed_by_user_id')
            ->whereBetween('t.created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('t.outlet_id', $outletId))
            ->select(
                'u.id as user_id',
                'u.name as staff_name',
                'u.job_title',
                DB::raw('SUM(transaction_items.quantity) as total_services'),
                DB::raw('SUM(transaction_items.subtotal) as total_service_sales'),
                DB::raw('SUM(transaction_items.commission_amount) as total_commission')
            )
            ->groupBy('u.id', 'u.name', 'u.job_title')
            ->orderByDesc('total_commission')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'summary' => [
                    'total_commission' => round((float) $rows->sum('total_commission'), 2),
                    'total_services' => (int) $rows->sum('total_services'),
                ],
                'staff_commissions' => $rows,
            ],
        ]);
    }

    // ==================== 4. WHOLESALE PRICING TIERS (Business+) ====================

    public function saveWholesaleTiers(Request $request, $productId)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_wholesale_pricing');
        if ($err) {
            return $err;
        }

        $validated = $request->validate([
            'tiers' => 'present|array',
            'tiers.*.min_qty' => 'required|integer|min:2',
            'tiers.*.unit_price' => 'required|numeric|min:0',
        ]);

        $product = Product::where('business_id', $user->business_id)->findOrFail($productId);

        $uniqueTiers = [];
        foreach ($validated['tiers'] as $tier) {
            $minQty = (int) $tier['min_qty'];
            $uniqueTiers[$minQty] = round((float) $tier['unit_price'], 2);
        }
        ksort($uniqueTiers);

        DB::transaction(function () use ($business, $product, $uniqueTiers) {
            ProductWholesaleTier::where('product_id', $product->id)->delete();
            foreach ($uniqueTiers as $minQty => $unitPrice) {
                ProductWholesaleTier::create([
                    'business_id' => $business->id,
                    'product_id' => $product->id,
                    'min_qty' => $minQty,
                    'unit_price' => $unitPrice,
                ]);
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Harga grosir bertingkat berhasil disimpan.',
            'data' => $product->fresh('wholesaleTiers'),
        ]);
    }

    // ==================== 5. PRO: BULK IMPORT PRODUCTS CSV ====================

    public function importProductsCsv(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_bulk_import_products');
        if ($err) {
            return $err;
        }

        if ($user->role === 'admin' && empty($business->resolvedFeatureSettings()['admin_manage_products'])) {
            return response()->json(['status' => 'error', 'message' => 'Admin tidak diizinkan menambah produk.'], 403);
        }

        $rows = [];
        if ($request->hasFile('file')) {
            $request->validate(['file' => 'required|file|max:2048']);
            $raw = file_get_contents($request->file('file')->getRealPath());
            $lines = preg_split('/\r\n|\r|\n/', trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $raw)));
            if (count($lines) < 2) {
                return response()->json(['status' => 'error', 'message' => 'File CSV kosong atau tidak memiliki baris data.'], 422);
            }
            $delimiter = str_contains($lines[0], ';') ? ';' : ',';
            $headers = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($lines[0], $delimiter));
            for ($i = 1; $i < count($lines); $i++) {
                if (trim($lines[$i]) === '') {
                    continue;
                }
                $vals = str_getcsv($lines[$i], $delimiter);
                $assoc = [];
                foreach ($headers as $idx => $h) {
                    $assoc[$h] = isset($vals[$idx]) ? trim((string) $vals[$idx]) : null;
                }
                $rows[] = $assoc;
            }
        } else {
            $validated = $request->validate([
                'outlet_id' => 'nullable|exists:outlets,id',
                'rows' => 'required|array|min:1|max:500',
                'rows.*.name' => 'required|string|max:255',
                'rows.*.sell_price' => 'required|numeric|min:0',
                'rows.*.buy_price' => 'nullable|numeric|min:0',
                'rows.*.initial_stock' => 'nullable|integer|min:0',
                'rows.*.item_type' => 'nullable|in:product,service',
                'rows.*.category_name' => 'nullable|string|max:100',
                'rows.*.sku' => 'nullable|string|max:50',
                'rows.*.barcode' => 'nullable|string|max:50',
            ]);
            $rows = $validated['rows'];
        }

        $outletId = $request->input('outlet_id', $user->outlet_id ?: Outlet::where('business_id', $business->id)->value('id'));
        if ($outletId) {
            Outlet::where('business_id', $business->id)->findOrFail($outletId);
        }

        $focusMode = $business->resolvedFocusMode();

        return DB::transaction(function () use ($user, $business, $rows, $outletId, $focusMode, $request) {
            Business::whereKey($business->id)->lockForUpdate()->first();
            $limits = $business->planLimits();
            $activeCount = Product::where('business_id', $business->id)->where('is_active', true)->count();

            $created = 0;
            $skipped = 0;
            foreach ($rows as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                $sellPrice = isset($row['sell_price']) && is_numeric($row['sell_price']) ? (float) $row['sell_price'] : -1;
                if ($name === '' || $sellPrice < 0) {
                    $skipped++;
                    continue;
                }

                $itemType = strtolower(trim((string) ($row['item_type'] ?? '')));
                if (!in_array($itemType, ['product', 'service'], true)) {
                    $itemType = $focusMode === 'service' ? 'service' : 'product';
                }
                if (($focusMode === 'service' && $itemType === 'product') || ($focusMode === 'product' && $itemType === 'service')) {
                    $skipped++;
                    continue;
                }

                if (($activeCount + $created) >= $limits['max_products']) {
                    break;
                }

                $catId = null;
                $catName = trim((string) ($row['category_name'] ?? ''));
                if ($catName !== '') {
                    $cat = Category::firstOrCreate(
                        ['business_id' => $business->id, 'name' => $catName],
                        ['description' => null]
                    );
                    $catId = $cat->id;
                }

                $buyPrice = ($user->role === 'owner' && isset($row['buy_price']) && is_numeric($row['buy_price']))
                    ? max(0, (float) $row['buy_price'])
                    : 0;

                $product = Product::create([
                    'business_id' => $business->id,
                    'category_id' => $catId,
                    'name' => $name,
                    'item_type' => $itemType,
                    'uses_recipe' => false,
                    'sku' => !empty($row['sku']) ? trim((string) $row['sku']) : null,
                    'barcode' => !empty($row['barcode']) ? trim((string) $row['barcode']) : null,
                    'buy_price' => $buyPrice,
                    'sell_price' => $sellPrice,
                    'min_stock_alert' => $itemType === 'service' ? 0 : 5,
                    'image_path' => '/assets/products/default-product.svg',
                    'is_active' => true,
                ]);

                $initStock = ($itemType === 'product' && isset($row['initial_stock']) && is_numeric($row['initial_stock']))
                    ? max(0, (int) $row['initial_stock'])
                    : 0;
                if ($itemType === 'product' && $outletId && $initStock > 0) {
                    Inventory::updateOrCreate(
                        ['outlet_id' => $outletId, 'product_id' => $product->id],
                        ['business_id' => $business->id, 'stock_quantity' => $initStock]
                    );
                    StockMovement::create([
                        'business_id' => $business->id,
                        'outlet_id' => $outletId,
                        'product_id' => $product->id,
                        'type' => 'adjustment_add',
                        'quantity_before' => 0,
                        'quantity_change' => $initStock,
                        'quantity_after' => $initStock,
                        'reason' => 'Import Produk Massal CSV',
                        'user_id' => $user->id,
                    ]);
                }

                $created++;
            }

            ActivityLog::record(
                $business->id,
                $user->id,
                'products_bulk_imported',
                'Business',
                $business->id,
                ['created' => $created, 'skipped' => $skipped],
                $request->ip()
            );

            return response()->json([
                'status' => 'success',
                'message' => "{$created} item berhasil diimpor" . ($skipped > 0 ? " ({$skipped} baris dilewati)." : '.'),
                'data' => ['created' => $created, 'skipped' => $skipped],
            ]);
        });
    }

    // ==================== 6. PRO: CSV REPORT EXPORT ====================

    private function sanitizeCsvCell($value): string
    {
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $str = "'" . $str;
        }
        return $str;
    }

    public function exportReport(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_export_reports');
        if ($err) {
            return $err;
        }

        $type = $request->query('type', 'sales');
        if (!in_array($type, ['sales', 'profit', 'inventory', 'shifts', 'expenses'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Tipe ekspor laporan tidak valid.'], 422);
        }
        if ($type === 'profit' && $user->role !== 'owner') {
            return response()->json(['status' => 'error', 'message' => 'Ekspor laporan laba/HPP khusus Pemilik Bisnis (Owner).'], 403);
        }

        $outletId = $request->query('outlet_id');
        if ($outletId) {
            Outlet::where('business_id', $user->business_id)->findOrFail($outletId);
        }
        $startAt = Carbon::parse($request->query('start_date', Carbon::today()->startOfMonth()->toDateString()))->startOfDay();
        $endAt = Carbon::parse($request->query('end_date', Carbon::today()->toDateString()))->endOfDay();

        $headers = [];
        $rows = [];

        if ($type === 'sales') {
            $headers = ['Invoice', 'Tanggal', 'Outlet', 'Kasir', 'Pelanggan', 'Antrean', 'Subtotal', 'Diskon', 'Service Charge', 'Pajak', 'Total', 'Terbayar', 'Piutang'];
            $txns = Transaction::where('business_id', $business->id)
                ->where('payment_status', 'paid')
                ->whereBetween('created_at', [$startAt, $endAt])
                ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
                ->with(['outlet:id,name', 'cashier:id,name', 'customer:id,name'])
                ->latest('id')
                ->get();
            foreach ($txns as $tx) {
                $rows[] = [
                    $tx->invoice_number,
                    $tx->created_at?->format('Y-m-d H:i:s'),
                    $tx->outlet?->name ?? '-',
                    $tx->cashier?->name ?? '-',
                    $tx->customer?->name ?? 'Pelanggan Umum',
                    $tx->queue_number ?? '-',
                    (float) $tx->subtotal,
                    (float) $tx->discount_total,
                    (float) $tx->service_charge_amount,
                    (float) $tx->tax_amount,
                    (float) $tx->total_amount,
                    (float) ($tx->paid_total > 0 || $tx->receivable_status !== 'settled' ? $tx->paid_total : $tx->total_amount),
                    (float) $tx->due_amount,
                ];
            }
        } elseif ($type === 'profit') {
            $pl = app(ProfitLossService::class)->buildReport(
                $business,
                $startAt,
                $endAt,
                $outletId ? (int) $outletId : null
            );
            $s = $pl['summary'];

            $headers = ['Bagian / Akun Laba Rugi', 'Keterangan', 'Nominal (Rp)', 'Rasio / Catatan'];
            $rows[] = ['=== LAPORAN LABA RUGI USAHA ===', "{$s['start_date']} s/d {$s['end_date']}", '', $s['profit_status_label']];
            $rows[] = ['1. Penjualan Kotor (Gross Sales)', $s['transaction_count'] . ' transaksi lunas', $s['gross_sales'], 'Sebelum diskon'];
            $rows[] = ['2. Potongan / Diskon Transaksi', 'Pengurang penjualan', -$s['total_discount'], ''];
            if ((float) $s['refund_amount'] > 0) {
                $rows[] = ['3. Refund Pelanggan', $s['refund_count'] . ' refund', -$s['refund_amount'], ''];
            }
            $rows[] = ['A. Omset Usaha Bersih (Net Sales)', 'Pendapatan barang & jasa', $s['total_revenue'], '100% basis margin'];
            $rows[] = ['B. Total Harga Pokok Penjualan (HPP)', 'Modal produk & bahan', -$s['total_cogs'], 'Barang: Rp ' . number_format((float) $s['product_cogs'], 0, ',', '.')];
            $rows[] = ['C. Laba Kotor (Gross Profit)', 'Omset Bersih - HPP', $s['total_gross_profit'], 'Margin Kotor ' . $s['gross_margin_percentage'] . '%'];
            foreach ($pl['expense_by_group'] as $grp) {
                $rows[] = ['   - Beban: ' . $grp['label'], $grp['count'] . ' catatan biaya', -$grp['total'], $grp['share_percentage'] . '% dari beban'];
            }
            $rows[] = ['D. Total Biaya Operasional (Listrik/Gaji/Sewa/dll)', $s['expense_count'] . ' catatan pengeluaran', -$s['total_expenses'], ''];
            if ((float) $s['total_commission'] > 0) {
                $rows[] = ['E. Komisi Layanan Staf', 'Komisi item jasa', -$s['total_commission'], ''];
            }
            if ((float) $s['waste_loss'] > 0) {
                $rows[] = ['F. Kerugian Bahan Terbuang (Waste)', $s['waste_count'] . ' log pembuangan', -$s['waste_loss'], ''];
            }
            $rows[] = ['G. KEUNTUNGAN / KERUGIAN BERSIH (NET PROFIT/LOSS)', $s['profit_status_label'], $s['net_profit'], 'Margin Bersih ' . $s['net_margin_percentage'] . '%'];
            $rows[] = ['[Info] Pajak Terkumpul (Titipan)', 'PPN/PB1 nota lunas', $s['total_tax_collected'], 'Tidak masuk laba usaha'];
            $rows[] = ['[Info] Service Charge Pelanggan', 'Biaya layanan nota', $s['total_service_charge'], ''];
            $rows[] = ['[Info] Sisa Piutang / Kasbon Periode Ini', 'Belum tertagih penuh', $s['total_receivable_outstanding'], ''];
            $rows[] = ['', '', '', ''];
            $rows[] = ['RINCIAN PRODUK & JASA', 'Qty Terjual', 'Omset Bersih (Rp)', 'HPP & Laba Kotor (Rp)'];
            foreach ($pl['products'] as $it) {
                $rows[] = [
                    $it->product_name . ' (' . (($it->item_type ?? 'product') === 'service' ? 'Jasa' : 'Produk') . ')',
                    (int) $it->qty_sold . ' unit (HPP: Rp ' . number_format((float) $it->total_cogs, 0, ',', '.') . ')',
                    (float) $it->total_revenue,
                    'Laba: ' . (float) $it->gross_profit . ' (' . $it->margin_percentage . '%)',
                ];
            }
        } elseif ($type === 'inventory') {
            $headers = ['Waktu', 'Outlet', 'Produk', 'Jenis Mutasi', 'Sebelum', 'Perubahan', 'Sesudah', 'Alasan', 'Staf'];
            $mvs = StockMovement::where('business_id', $business->id)
                ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
                ->with(['outlet:id,name', 'product:id,name', 'user:id,name'])
                ->latest('id')
                ->limit(500)
                ->get();
            foreach ($mvs as $mv) {
                $rows[] = [$mv->created_at?->format('Y-m-d H:i'), $mv->outlet?->name ?? '-', $mv->product?->name ?? '-', $mv->type, $mv->quantity_before, $mv->quantity_change, $mv->quantity_after, $mv->reason, $mv->user?->name ?? '-'];
            }
        } elseif ($type === 'shifts') {
            $headers = ['Outlet', 'Kasir', 'Buka', 'Tutup', 'Kas Awal', 'Tunai', 'Non-Tunai', 'Kas Masuk', 'Kas Keluar', 'Kas Aktual', 'Selisih', 'Status'];
            $shifts = CashierShift::where('business_id', $business->id)
                ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
                ->with(['outlet:id,name', 'cashier:id,name'])
                ->latest('opened_at')
                ->limit(300)
                ->get();
            foreach ($shifts as $sh) {
                $rows[] = [
                    $sh->outlet?->name ?? '-',
                    $sh->cashier?->name ?? '-',
                    $sh->opened_at?->format('Y-m-d H:i'),
                    $sh->closed_at?->format('Y-m-d H:i') ?? '-',
                    (float) $sh->initial_cash,
                    (float) $sh->cash_sales_total,
                    (float) $sh->non_cash_sales_total,
                    (float) $sh->cash_in_total,
                    (float) $sh->cash_out_total,
                    $sh->actual_cash !== null ? (float) $sh->actual_cash : '-',
                    $sh->cash_variance !== null ? (float) $sh->cash_variance : '-',
                    $sh->status,
                ];
            }
        } else {
            $headers = ['Tanggal', 'Outlet', 'Jenis', 'Kelompok Biaya', 'Kategori', 'Sumber Dana', 'Nominal', 'Keterangan', 'Dicatat Oleh'];
            $exps = Expense::where('business_id', $business->id)
                ->whereBetween('expense_date', [$startAt->toDateString(), $endAt->toDateString()])
                ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
                ->with(['outlet:id,name', 'user:id,name'])
                ->latest('expense_date')
                ->get();
            foreach ($exps as $ex) {
                $grp = Expense::inferCostGroup($ex->category, $ex->cost_group, $ex->type);
                $ps = Expense::PAYMENT_SOURCES[$ex->payment_source ?? 'cash'] ?? 'Tunai / Kas Usaha';
                $rows[] = [
                    $ex->expense_date?->format('Y-m-d'),
                    $ex->outlet?->name ?? '-',
                    $ex->type,
                    Expense::costGroupLabel($grp),
                    $ex->category,
                    $ps,
                    (float) $ex->amount,
                    $ex->description,
                    $ex->user?->name ?? '-',
                ];
            }
        }

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, array_map(fn ($c) => $this->sanitizeCsvCell($c), $headers));
        foreach ($rows as $line) {
            fputcsv($fh, array_map(fn ($c) => $this->sanitizeCsvCell($c), $line));
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        $filename = "tandha-laporan-{$type}-" . date('Ymd-His') . '.csv';
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    // ==================== 7. PRO: CUSTOMER RECEIVABLES / KASBON ====================

    public function indexReceivables(Request $request)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_customer_receivables', false, true);
        if ($err) {
            return $err;
        }

        $query = Transaction::where('business_id', $user->business_id)
            ->where('payment_status', 'paid')
            ->whereIn('receivable_status', ['partial', 'unpaid'])
            ->where('due_amount', '>', 0)
            ->with(['customer:id,name,phone', 'outlet:id,name', 'cashier:id,name', 'payments.collector:id,name'])
            ->latest('id');

        if ($user->role === 'cashier') {
            $query->where('outlet_id', $user->outlet_id ?: 0);
        } elseif ($outletId = $request->query('outlet_id')) {
            Outlet::where('business_id', $user->business_id)->findOrFail($outletId);
            $query->where('outlet_id', $outletId);
        }

        $list = $query->limit(200)->get();
        return response()->json([
            'status' => 'success',
            'data' => [
                'receivables' => $list,
                'total_due' => round((float) $list->sum('due_amount'), 2),
            ],
        ]);
    }

    public function payReceivable(Request $request, $transactionId)
    {
        [$user, $business, $err] = $this->authorizeFeature($request, 'feature_customer_receivables', false, true);
        if ($err) {
            return $err;
        }

        $validated = $request->validate([
            'payment_method' => 'required|in:cash,transfer,qris,ewallet',
            'amount_paid' => 'required|numeric|gt:0',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($user, $business, $transactionId, $validated, $request) {
            $txn = Transaction::where('business_id', $business->id)->lockForUpdate()->findOrFail($transactionId);
            if ($user->role === 'cashier' && (int) $txn->outlet_id !== (int) $user->outlet_id) {
                return response()->json(['status' => 'error', 'message' => 'Akses outlet ditolak.'], 403);
            }
            if ($txn->payment_status !== 'paid' || (float) $txn->due_amount <= 0 || $txn->receivable_status === 'settled') {
                return response()->json(['status' => 'error', 'message' => 'Transaksi ini tidak memiliki sisa piutang/kasbon.'], 422);
            }

            $dueBefore = round((float) $txn->due_amount, 2);
            $rawPaid = round((float) $validated['amount_paid'], 2);
            if ($validated['payment_method'] !== 'cash' && $rawPaid > $dueBefore) {
                $rawPaid = $dueBefore;
            }
            $applied = round(min($rawPaid, $dueBefore), 2);
            $change = $validated['payment_method'] === 'cash' ? round(max(0, $rawPaid - $dueBefore), 2) : 0.0;

            Payment::create([
                'transaction_id' => $txn->id,
                'payment_method' => $validated['payment_method'],
                'amount_paid' => $rawPaid,
                'change_amount' => $change,
                'reference_number' => $validated['reference_number'] ?? null,
                'payment_type' => 'installment',
                'collected_by_user_id' => $user->id,
                'notes' => $validated['notes'] ?? null,
            ]);

            $newDue = round(max(0, $dueBefore - $applied), 2);
            $newPaid = round((float) $txn->paid_total + $applied, 2);
            $newStatus = $newDue <= 0.01 ? 'settled' : 'partial';

            $txn->update([
                'paid_total' => $newPaid,
                'due_amount' => $newStatus === 'settled' ? 0 : $newDue,
                'receivable_status' => $newStatus,
            ]);

            if ($user->role === 'cashier') {
                $shift = CashierShift::where('outlet_id', $txn->outlet_id)
                    ->where('user_id', $user->id)
                    ->where('status', 'open')
                    ->latest('opened_at')
                    ->lockForUpdate()
                    ->first();
                if ($shift) {
                    if ($validated['payment_method'] === 'cash') {
                        $shift->increment('cash_sales_total', $applied);
                    } else {
                        $shift->increment('non_cash_sales_total', $applied);
                    }
                }
            }

            ActivityLog::record(
                $business->id,
                $user->id,
                'receivable_payment_collected',
                'Transaction',
                $txn->id,
                ['invoice_number' => $txn->invoice_number, 'applied' => $applied, 'due_after' => $newDue, 'method' => $validated['payment_method']],
                $request->ip()
            );

            return response()->json([
                'status' => 'success',
                'message' => $newStatus === 'settled'
                    ? "Kasbon #{$txn->invoice_number} lunas!"
                    : "Pembayaran kasbon sebesar Rp " . number_format($applied, 0, ',', '.') . " berhasil dicatat.",
                'data' => $txn->fresh(['customer:id,name,phone', 'payments.collector:id,name']),
            ]);
        });
    }
}
