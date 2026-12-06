<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Expense;
use App\Models\IngredientMovement;
use App\Models\Outlet;
use App\Models\Refund;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProfitLossService
{
    /**
     * Build a complete itemized Profit & Loss (Laba Rugi) report and per-product breakdown.
     */
    public function buildReport(Business $business, Carbon $startAt, Carbon $endAt, ?int $outletId = null): array
    {
        $businessId = (int) $business->id;
        $expensesFeatureEnabled = $business->isFeatureActive('feature_expenses_cashflow');
        $commissionFeatureEnabled = $business->isFeatureActive('feature_staff_commission');

        $netFactorSql = 'CASE WHEN t.subtotal > t.discount_total THEN ((t.subtotal - t.discount_total) * 1.0) / t.subtotal ELSE (CASE WHEN t.subtotal > 0 THEN 0 ELSE 1 END) END';

        $items = TransactionItem::join('transactions as t', 't.id', '=', 'transaction_items.transaction_id')
            ->where('t.business_id', $businessId)
            ->where('t.payment_status', 'paid')
            ->whereBetween('t.created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('t.outlet_id', $outletId))
            ->select(
                'transaction_items.product_name',
                DB::raw("MAX(COALESCE(transaction_items.item_type, 'product')) as item_type"),
                DB::raw('SUM(transaction_items.quantity) as qty_sold'),
                DB::raw('CASE WHEN SUM(transaction_items.quantity) > 0 THEN SUM(transaction_items.buy_price * transaction_items.quantity) / SUM(transaction_items.quantity) ELSE 0 END as avg_buy_price'),
                DB::raw('CASE WHEN SUM(transaction_items.quantity) > 0 THEN SUM(transaction_items.sell_price * transaction_items.quantity) / SUM(transaction_items.quantity) ELSE 0 END as avg_sell_price'),
                DB::raw('SUM(transaction_items.buy_price * transaction_items.quantity) as total_cogs'),
                DB::raw("SUM(transaction_items.subtotal * ({$netFactorSql})) as total_revenue"),
                DB::raw("SUM((transaction_items.subtotal * ({$netFactorSql})) - (transaction_items.buy_price * transaction_items.quantity)) as gross_profit")
            )
            ->groupBy('transaction_items.product_name')
            ->orderByDesc('gross_profit')
            ->get()
            ->map(function ($row) {
                $rev = round((float) $row->total_revenue, 2);
                $cogs = round((float) $row->total_cogs, 2);
                $gp = round((float) $row->gross_profit, 2);
                $row->total_revenue = $rev;
                $row->total_cogs = $cogs;
                $row->gross_profit = $gp;
                $row->avg_buy_price = round((float) $row->avg_buy_price, 2);
                $row->avg_sell_price = round((float) $row->avg_sell_price, 2);
                $row->qty_sold = (int) $row->qty_sold;
                $row->margin_percentage = $rev > 0 ? round(($gp / $rev) * 100, 2) : 0.0;
                return $row;
            });

        $txAgg = Transaction::where('business_id', $businessId)
            ->where('payment_status', 'paid')
            ->whereBetween('created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->selectRaw('
                COUNT(*) as tx_count,
                COALESCE(SUM(subtotal), 0) as gross_sales,
                COALESCE(SUM(discount_total), 0) as total_discount,
                COALESCE(SUM(tax_amount), 0) as total_tax_collected,
                COALESCE(SUM(service_charge_amount), 0) as total_service_charge,
                COALESCE(SUM(rounding_amount), 0) as total_rounding,
                COALESCE(SUM(total_amount), 0) as total_customer_billed,
                COALESCE(SUM(due_amount), 0) as total_receivable_outstanding
            ')
            ->first();

        $voidAgg = Transaction::where('business_id', $businessId)
            ->where('payment_status', 'voided')
            ->whereBetween('created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->selectRaw('COUNT(*) as void_count, COALESCE(SUM(total_amount), 0) as void_amount')
            ->first();

        $refundAgg = Refund::join('transactions as t', 't.id', '=', 'refunds.transaction_id')
            ->where('refunds.business_id', $businessId)
            ->where('t.payment_status', '!=', 'voided')
            ->whereBetween('refunds.created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('t.outlet_id', $outletId))
            ->selectRaw('COUNT(*) as refund_count, COALESCE(SUM(refunds.refund_amount), 0) as refund_amount')
            ->first();

        $grossSales = round((float) ($txAgg->gross_sales ?? 0), 2);
        $totalDiscount = round((float) ($txAgg->total_discount ?? 0), 2);
        $refundAmount = round((float) ($refundAgg->refund_amount ?? 0), 2);
        $refundCount = (int) ($refundAgg->refund_count ?? 0);
        $voidAmount = round((float) ($voidAgg->void_amount ?? 0), 2);
        $voidCount = (int) ($voidAgg->void_count ?? 0);

        $itemRevenueSum = round((float) $items->sum('total_revenue'), 2);
        $totalRevenue = round(max(0, $itemRevenueSum - $refundAmount), 2);
        $totalCogs = round((float) $items->sum('total_cogs'), 2);
        $totalGrossProfit = round($totalRevenue - $totalCogs, 2);

        $productItems = $items->filter(fn ($it) => ($it->item_type ?? 'product') !== 'service');
        $serviceItems = $items->filter(fn ($it) => ($it->item_type ?? 'product') === 'service');
        $productRevenue = round((float) $productItems->sum('total_revenue'), 2);
        $productCogs = round((float) $productItems->sum('total_cogs'), 2);
        $serviceRevenue = round((float) $serviceItems->sum('total_revenue'), 2);
        $serviceCogs = round((float) $serviceItems->sum('total_cogs'), 2);

        $totalTaxCollected = round((float) ($txAgg->total_tax_collected ?? 0), 2);
        $totalServiceCharge = round((float) ($txAgg->total_service_charge ?? 0), 2);
        $totalRounding = round((float) ($txAgg->total_rounding ?? 0), 2);
        $totalCustomerBilled = round((float) ($txAgg->total_customer_billed ?? 0), 2);
        $totalReceivableOutstanding = round((float) ($txAgg->total_receivable_outstanding ?? 0), 2);

        // Operating expenses + category breakdown
        $expenseRows = collect();
        $cashInDrawer = 0.0;
        $cashOutDrawer = 0.0;

        if ($expensesFeatureEnabled) {
            $allPeriodCashflows = Expense::where('business_id', $businessId)
                ->whereBetween('expense_date', [$startAt->toDateString(), $endAt->toDateString()])
                ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
                ->orderByDesc('expense_date')
                ->orderByDesc('id')
                ->get();

            $expenseRows = $allPeriodCashflows->where('type', 'expense')->values();
            $cashInDrawer = round((float) $allPeriodCashflows->where('type', 'cash_in')->sum('amount'), 2);
            $cashOutDrawer = round((float) $allPeriodCashflows->where('type', 'cash_out')->sum('amount'), 2);
        }

        $totalExpenses = round((float) $expenseRows->sum('amount'), 2);
        $groupTotals = array_fill_keys(array_keys(Expense::COST_GROUP_LABELS), 0.0);
        $groupCounts = array_fill_keys(array_keys(Expense::COST_GROUP_LABELS), 0);
        $categoryMap = [];
        $paymentSourceTotals = array_fill_keys(array_keys(Expense::PAYMENT_SOURCES), 0.0);

        foreach ($expenseRows as $exp) {
            $amt = round((float) $exp->amount, 2);
            $group = Expense::inferCostGroup($exp->category, $exp->cost_group, 'expense');
            if (!isset($groupTotals[$group])) {
                $groupTotals[$group] = 0.0;
                $groupCounts[$group] = 0;
            }
            $groupTotals[$group] = round($groupTotals[$group] + $amt, 2);
            $groupCounts[$group]++;

            $catName = trim((string) ($exp->category ?: 'Operasional'));
            $catKey = strtolower($catName);
            if (!isset($categoryMap[$catKey])) {
                $categoryMap[$catKey] = [
                    'category' => $catName,
                    'cost_group' => $group,
                    'group_label' => Expense::costGroupLabel($group),
                    'total' => 0.0,
                    'count' => 0,
                ];
            }
            $categoryMap[$catKey]['total'] = round($categoryMap[$catKey]['total'] + $amt, 2);
            $categoryMap[$catKey]['count']++;

            $ps = array_key_exists($exp->payment_source ?? '', Expense::PAYMENT_SOURCES) ? $exp->payment_source : 'cash';
            $paymentSourceTotals[$ps] = round($paymentSourceTotals[$ps] + $amt, 2);
        }

        $expenseByGroup = collect($groupTotals)
            ->map(function ($total, $groupKey) use ($groupCounts, $totalExpenses) {
                return [
                    'cost_group' => $groupKey,
                    'label' => Expense::costGroupLabel($groupKey),
                    'total' => round((float) $total, 2),
                    'count' => (int) ($groupCounts[$groupKey] ?? 0),
                    'share_percentage' => $totalExpenses > 0 ? round(($total / $totalExpenses) * 100, 1) : 0.0,
                ];
            })
            ->filter(fn ($row) => $row['total'] > 0)
            ->sortByDesc('total')
            ->values()
            ->all();

        $expenseByCategory = collect(array_values($categoryMap))
            ->map(function ($row) use ($totalExpenses) {
                $row['share_percentage'] = $totalExpenses > 0 ? round(($row['total'] / $totalExpenses) * 100, 1) : 0.0;
                return $row;
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        // Staff commission
        $totalCommission = 0.0;
        if ($commissionFeatureEnabled) {
            $totalCommission = round((float) TransactionItem::join('transactions as t', 't.id', '=', 'transaction_items.transaction_id')
                ->where('t.business_id', $businessId)
                ->where('t.payment_status', 'paid')
                ->whereBetween('t.created_at', [$startAt, $endAt])
                ->when($outletId, fn ($q) => $q->where('t.outlet_id', $outletId))
                ->sum('transaction_items.commission_amount'), 2);
        }

        // Ingredient spoilage / waste loss (explicit waste logs)
        $wasteRows = IngredientMovement::join('ingredients as ing', 'ing.id', '=', 'ingredient_movements.ingredient_id')
            ->where('ingredient_movements.business_id', $businessId)
            ->where('ingredient_movements.type', 'waste')
            ->whereBetween('ingredient_movements.created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('ingredient_movements.outlet_id', $outletId))
            ->select(
                'ingredient_movements.outlet_id',
                DB::raw('ABS(ingredient_movements.quantity_change) * ing.cost_per_unit as loss_value')
            )
            ->get();

        $wasteLoss = round((float) $wasteRows->sum('loss_value'), 2);
        $wasteCount = $wasteRows->count();

        // Informational stock opname downward adjustments (audit indicator)
        $stockAdjustmentLossInfo = round((float) StockMovement::join('products as p', 'p.id', '=', 'stock_movements.product_id')
            ->where('stock_movements.business_id', $businessId)
            ->where('stock_movements.type', 'adjustment_sub')
            ->whereBetween('stock_movements.created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('stock_movements.outlet_id', $outletId))
            ->sum(DB::raw('ABS(stock_movements.quantity_change) * p.buy_price')), 2);

        $totalOperatingCost = round($totalExpenses + $totalCommission + $wasteLoss, 2);
        $netProfit = round($totalGrossProfit - $totalOperatingCost, 2);

        $grossMarginPercentage = $totalRevenue > 0 ? round(($totalGrossProfit / $totalRevenue) * 100, 2) : 0.0;
        $netMarginPercentage = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 2) : 0.0;
        $expenseRatioPercentage = $totalRevenue > 0 ? round(($totalOperatingCost / $totalRevenue) * 100, 2) : 0.0;

        $profitStatus = $netProfit > 0.009 ? 'profit' : ($netProfit < -0.009 ? 'loss' : 'breakeven');
        $profitStatusLabel = match ($profitStatus) {
            'profit' => 'Untung (Laba Bersih)',
            'loss' => 'Rugi (Defisit Operasional)',
            default => 'Impas (Break-Even)',
        };

        $outletBreakdown = $this->buildOutletBreakdown(
            $businessId,
            $startAt,
            $endAt,
            $outletId,
            $netFactorSql,
            $expensesFeatureEnabled,
            $commissionFeatureEnabled
        );

        $dailyBreakdown = $this->buildDailyBreakdown(
            $businessId,
            $startAt,
            $endAt,
            $outletId,
            $netFactorSql,
            $expenseRows,
            $commissionFeatureEnabled
        );

        return [
            'summary' => [
                'start_date' => $startAt->toDateString(),
                'end_date' => $endAt->toDateString(),
                'transaction_count' => (int) ($txAgg->tx_count ?? 0),
                'gross_sales' => (float) $grossSales,
                'total_discount' => (float) $totalDiscount,
                'refund_count' => $refundCount,
                'refund_amount' => (float) $refundAmount,
                'void_count' => $voidCount,
                'void_amount' => (float) $voidAmount,
                'total_revenue' => (float) $totalRevenue,
                'total_tax_collected' => (float) $totalTaxCollected,
                'total_service_charge' => (float) $totalServiceCharge,
                'total_rounding' => (float) $totalRounding,
                'total_customer_billed' => (float) $totalCustomerBilled,
                'total_receivable_outstanding' => (float) $totalReceivableOutstanding,
                'collected_revenue_cash_basis' => round(max(0, $totalCustomerBilled - $totalReceivableOutstanding), 2),
                'total_cogs' => (float) $totalCogs,
                'product_revenue' => (float) $productRevenue,
                'product_cogs' => (float) $productCogs,
                'service_revenue' => (float) $serviceRevenue,
                'service_cogs' => (float) $serviceCogs,
                'total_gross_profit' => (float) $totalGrossProfit,
                'profit_margin_percentage' => (float) $grossMarginPercentage,
                'gross_margin_percentage' => (float) $grossMarginPercentage,
                'expenses_feature_enabled' => $expensesFeatureEnabled,
                'commission_feature_enabled' => $commissionFeatureEnabled,
                'payroll_expenses' => (float) ($groupTotals['payroll'] ?? 0.0),
                'utility_expenses' => (float) ($groupTotals['utilities'] ?? 0.0),
                'rent_expenses' => (float) ($groupTotals['rent'] ?? 0.0),
                'supplies_expenses' => (float) ($groupTotals['supplies'] ?? 0.0),
                'maintenance_expenses' => (float) ($groupTotals['maintenance'] ?? 0.0),
                'marketing_expenses' => (float) ($groupTotals['marketing'] ?? 0.0),
                'logistics_expenses' => (float) ($groupTotals['logistics'] ?? 0.0),
                'tax_admin_expenses' => (float) ($groupTotals['tax_admin'] ?? 0.0),
                'other_expenses' => (float) ($groupTotals['other'] ?? 0.0),
                'total_expenses' => (float) $totalExpenses,
                'expense_count' => $expenseRows->count(),
                'cash_in_drawer' => (float) $cashInDrawer,
                'cash_out_drawer' => (float) $cashOutDrawer,
                'total_commission' => (float) $totalCommission,
                'waste_count' => $wasteCount,
                'waste_loss' => (float) $wasteLoss,
                'stock_adjustment_loss_info' => (float) $stockAdjustmentLossInfo,
                'total_operating_cost' => (float) $totalOperatingCost,
                'net_profit' => (float) $netProfit,
                'abs_net_profit' => (float) abs($netProfit),
                'is_profit' => $profitStatus === 'profit',
                'is_loss' => $profitStatus === 'loss',
                'profit_status' => $profitStatus,
                'profit_status_label' => $profitStatusLabel,
                'net_margin_percentage' => (float) $netMarginPercentage,
                'expense_ratio_percentage' => (float) $expenseRatioPercentage,
                'break_even_gap' => $netProfit < 0 ? round(abs($netProfit), 2) : 0.0,
            ],
            'expense_by_group' => $expenseByGroup,
            'expense_by_category' => $expenseByCategory,
            'expense_by_payment_source' => collect(Expense::PAYMENT_SOURCES)->map(function ($label, $key) use ($paymentSourceTotals) {
                return [
                    'payment_source' => $key,
                    'label' => $label,
                    'total' => round((float) ($paymentSourceTotals[$key] ?? 0.0), 2),
                ];
            })->values()->all(),
            'expense_catalog' => Expense::presetCatalog(),
            'outlet_breakdown' => $outletBreakdown,
            'daily_breakdown' => $dailyBreakdown,
            'products' => $items->values(),
        ];
    }

    protected function buildDailyBreakdown(
        int $businessId,
        Carbon $startAt,
        Carbon $endAt,
        ?int $outletId,
        string $netFactorSql,
        $expenseRows,
        bool $commissionFeatureEnabled
    ): array {
        $days = [];
        $ensureDay = function (string $dateKey) use (&$days) {
            if (!isset($days[$dateKey])) {
                $days[$dateKey] = [
                    'date' => $dateKey,
                    'label' => Carbon::parse($dateKey)->format('d M'),
                    'net_revenue' => 0.0,
                    'total_cogs' => 0.0,
                    'gross_profit' => 0.0,
                    'total_expenses' => 0.0,
                    'total_commission' => 0.0,
                    'waste_loss' => 0.0,
                    'net_profit' => 0.0,
                ];
            }
        };

        $txItems = TransactionItem::join('transactions as t', 't.id', '=', 'transaction_items.transaction_id')
            ->where('t.business_id', $businessId)
            ->where('t.payment_status', 'paid')
            ->whereBetween('t.created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('t.outlet_id', $outletId))
            ->select(
                't.created_at as tx_at',
                DB::raw('transaction_items.buy_price * transaction_items.quantity as line_cogs'),
                DB::raw("transaction_items.subtotal * ({$netFactorSql}) as line_revenue"),
                DB::raw('transaction_items.commission_amount as line_commission')
            )
            ->get();

        foreach ($txItems as $row) {
            $d = Carbon::parse($row->tx_at)->toDateString();
            $ensureDay($d);
            $days[$d]['net_revenue'] = round($days[$d]['net_revenue'] + (float) $row->line_revenue, 2);
            $days[$d]['total_cogs'] = round($days[$d]['total_cogs'] + (float) $row->line_cogs, 2);
            if ($commissionFeatureEnabled) {
                $days[$d]['total_commission'] = round($days[$d]['total_commission'] + (float) $row->line_commission, 2);
            }
        }

        foreach ($expenseRows as $exp) {
            $d = $exp->expense_date instanceof Carbon
                ? $exp->expense_date->toDateString()
                : Carbon::parse($exp->expense_date)->toDateString();
            $ensureDay($d);
            $days[$d]['total_expenses'] = round($days[$d]['total_expenses'] + (float) $exp->amount, 2);
        }

        $wasteMovements = IngredientMovement::join('ingredients as ing', 'ing.id', '=', 'ingredient_movements.ingredient_id')
            ->where('ingredient_movements.business_id', $businessId)
            ->where('ingredient_movements.type', 'waste')
            ->whereBetween('ingredient_movements.created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('ingredient_movements.outlet_id', $outletId))
            ->select(
                'ingredient_movements.created_at as mv_at',
                DB::raw('ABS(ingredient_movements.quantity_change) * ing.cost_per_unit as loss_value')
            )
            ->get();

        foreach ($wasteMovements as $wm) {
            $d = Carbon::parse($wm->mv_at)->toDateString();
            $ensureDay($d);
            $days[$d]['waste_loss'] = round($days[$d]['waste_loss'] + (float) $wm->loss_value, 2);
        }

        ksort($days);
        $list = array_values(array_map(function ($row) {
            $gp = round($row['net_revenue'] - $row['total_cogs'], 2);
            $row['gross_profit'] = $gp;
            $row['net_profit'] = round($gp - $row['total_expenses'] - $row['total_commission'] - $row['waste_loss'], 2);
            return $row;
        }, $days));

        return count($list) > 60 ? array_slice($list, -60) : $list;
    }

    protected function buildOutletBreakdown(
        int $businessId,
        Carbon $startAt,
        Carbon $endAt,
        ?int $outletId,
        string $netFactorSql,
        bool $expensesFeatureEnabled,
        bool $commissionFeatureEnabled
    ): array {
        $outlets = Outlet::where('business_id', $businessId)
            ->when($outletId, fn ($q) => $q->where('id', $outletId))
            ->orderBy('id')
            ->get(['id', 'name', 'is_active']);

        if ($outlets->isEmpty()) {
            return [];
        }

        $txCountMap = Transaction::where('business_id', $businessId)
            ->where('payment_status', 'paid')
            ->whereBetween('created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->selectRaw('outlet_id, COUNT(*) as tx_count')
            ->groupBy('outlet_id')
            ->pluck('tx_count', 'outlet_id');

        $salesByOutlet = TransactionItem::join('transactions as t', 't.id', '=', 'transaction_items.transaction_id')
            ->where('t.business_id', $businessId)
            ->where('t.payment_status', 'paid')
            ->whereBetween('t.created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('t.outlet_id', $outletId))
            ->select(
                't.outlet_id',
                DB::raw('SUM(transaction_items.buy_price * transaction_items.quantity) as total_cogs'),
                DB::raw("SUM(transaction_items.subtotal * ({$netFactorSql})) as total_revenue"),
                DB::raw('SUM(transaction_items.commission_amount) as total_commission')
            )
            ->groupBy('t.outlet_id')
            ->get()
            ->keyBy('outlet_id');

        $expenseByOutlet = collect();
        if ($expensesFeatureEnabled) {
            $expenseByOutlet = Expense::where('business_id', $businessId)
                ->where('type', 'expense')
                ->whereBetween('expense_date', [$startAt->toDateString(), $endAt->toDateString()])
                ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
                ->selectRaw('outlet_id, SUM(amount) as total_expenses')
                ->groupBy('outlet_id')
                ->pluck('total_expenses', 'outlet_id');
        }

        $wasteByOutlet = IngredientMovement::join('ingredients as ing', 'ing.id', '=', 'ingredient_movements.ingredient_id')
            ->where('ingredient_movements.business_id', $businessId)
            ->where('ingredient_movements.type', 'waste')
            ->whereBetween('ingredient_movements.created_at', [$startAt, $endAt])
            ->when($outletId, fn ($q) => $q->where('ingredient_movements.outlet_id', $outletId))
            ->selectRaw('ingredient_movements.outlet_id, SUM(ABS(ingredient_movements.quantity_change) * ing.cost_per_unit) as waste_loss')
            ->groupBy('ingredient_movements.outlet_id')
            ->pluck('waste_loss', 'outlet_id');

        return $outlets->map(function ($outlet) use ($txCountMap, $salesByOutlet, $expenseByOutlet, $wasteByOutlet, $commissionFeatureEnabled) {
            $sRow = $salesByOutlet->get($outlet->id);
            $rev = round((float) ($sRow->total_revenue ?? 0), 2);
            $cogs = round((float) ($sRow->total_cogs ?? 0), 2);
            $gp = round($rev - $cogs, 2);
            $exp = round((float) ($expenseByOutlet->get($outlet->id) ?? 0), 2);
            $comm = $commissionFeatureEnabled ? round((float) ($sRow->total_commission ?? 0), 2) : 0.0;
            $waste = round((float) ($wasteByOutlet->get($outlet->id) ?? 0), 2);
            $net = round($gp - $exp - $comm - $waste, 2);

            return [
                'outlet_id' => (int) $outlet->id,
                'outlet_name' => $outlet->name,
                'is_active' => (bool) $outlet->is_active,
                'transaction_count' => (int) ($txCountMap->get($outlet->id) ?? 0),
                'net_revenue' => $rev,
                'total_cogs' => $cogs,
                'gross_profit' => $gp,
                'total_expenses' => $exp,
                'total_commission' => $comm,
                'waste_loss' => $waste,
                'net_profit' => $net,
                'net_margin_percentage' => $rev > 0 ? round(($net / $rev) * 100, 2) : 0.0,
                'status' => $net > 0.009 ? 'profit' : ($net < -0.009 ? 'loss' : 'breakeven'),
            ];
        })->values()->all();
    }
}
