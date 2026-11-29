<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\CashierShift;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\IngredientInventory;
use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TieredOptInFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function createTenantOnTier(string $tierSlug): array
    {
        $plans = [
            'starter' => ['name' => 'Starter', 'slug' => 'starter-' . uniqid(), 'price' => 99000, 'outlets' => 1, 'users' => 2, 'products' => 150, 'features' => ['pos_mobile', 'basic_inventory', 'daily_report']],
            'business' => ['name' => 'Business', 'slug' => 'business-' . uniqid(), 'price' => 199000, 'outlets' => 3, 'users' => 6, 'products' => 1000, 'features' => ['pos_mobile', 'multi_outlet', 'shift_management', 'profit_report', 'stock_transfer']],
            'pro' => ['name' => 'Pro Enterprise', 'slug' => 'pro-' . uniqid(), 'price' => 399000, 'outlets' => 10, 'users' => 25, 'products' => 10000, 'features' => ['all_features', 'api_access', 'priority_support']],
        ];
        $cfg = $plans[$tierSlug];

        $plan = Plan::create([
            'name' => $cfg['name'],
            'slug' => $cfg['slug'],
            'price_monthly' => $cfg['price'],
            'max_outlets' => $cfg['outlets'],
            'max_users' => $cfg['users'],
            'max_products' => $cfg['products'],
            'features' => $cfg['features'],
            'is_active' => true,
        ]);

        $business = Business::create([
            'name' => 'Bisnis ' . $cfg['name'] . ' ' . uniqid(),
            'owner_name' => 'Owner ' . $cfg['name'],
            'email' => 'owner-' . uniqid() . '@test.id',
            'phone' => '081200000222',
            'address' => 'Jl. Sudirman No. 10',
            'currency' => 'IDR',
            'timezone' => 'Asia/Jakarta',
            'tax_percentage' => 0,
            'is_active' => true,
            'service_type' => 'template_saas',
            'pos_focus_mode' => 'both',
        ]);

        $sub = $business->subscriptions()->create([
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(30),
        ]);

        $outlet = Outlet::create([
            'business_id' => $business->id,
            'name' => 'Cabang Utama',
            'address' => 'Jl. Sudirman 1',
            'phone' => '021-800100',
            'is_active' => true,
        ]);

        $owner = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'name' => 'Owner ' . $cfg['name'],
            'email' => 'own-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $cashier = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'name' => 'Kasir ' . $cfg['name'],
            'email' => 'kas-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'cashier',
            'is_active' => true,
            'email_verified_at' => now(),
            'service_commission_rate' => 10,
        ]);

        return compact('plan', 'sub', 'business', 'outlet', 'owner', 'cashier');
    }

    public function test_new_optin_features_default_off_and_strictly_gated_by_plan_tier(): void
    {
        ['business' => $starterBiz, 'owner' => $starterOwner, 'sub' => $starterSub, 'plan' => $starterPlan] = $this->createTenantOnTier('starter');

        Sanctum::actingAs($starterOwner);
        $meRes = $this->getJson('/api/me')->assertStatus(200);
        foreach (array_keys(Business::planFeatureRequirements()) as $key) {
            $this->assertFalse((bool) $meRes->json("data.business.feature_settings.{$key}"), "{$key} must default false");
        }

        // Starter feature routes blocked while disabled (FEATURE_DISABLED)
        $this->getJson('/api/expenses')->assertStatus(403)->assertJsonPath('code', 'FEATURE_DISABLED');

        // Starter cannot access Business or Pro routes (UPGRADE_REQUIRED)
        $this->getJson('/api/suppliers')->assertStatus(403)->assertJsonPath('code', 'UPGRADE_REQUIRED');
        $this->getJson('/api/reports/export?type=sales')->assertStatus(403)->assertJsonPath('code', 'UPGRADE_REQUIRED');

        // Starter owner can enable Starter+ features, but cannot enable Business or Pro features
        $this->putJson('/api/business/settings', [
            'feature_settings' => ['feature_expenses_cashflow' => true, 'pos_auto_queue_number' => true],
        ])->assertStatus(200)->assertJsonPath('data.feature_expenses_cashflow', true);

        $this->putJson('/api/business/settings', [
            'feature_settings' => ['feature_stock_transfer' => true],
        ])->assertStatus(403)->assertJsonPath('code', 'UPGRADE_REQUIRED');

        $this->putJson('/api/business/settings', [
            'feature_settings' => ['feature_export_reports' => true],
        ])->assertStatus(403)->assertJsonPath('code', 'UPGRADE_REQUIRED');

        // Business tier unlocks Business+ switches, still blocks Pro switches
        ['owner' => $bizOwner] = $this->createTenantOnTier('business');
        Sanctum::actingAs($bizOwner);
        $this->putJson('/api/business/settings', [
            'feature_settings' => [
                'feature_stock_transfer' => true,
                'feature_supplier_purchases' => true,
                'feature_staff_commission' => true,
                'feature_service_charge' => true,
                'feature_wholesale_pricing' => true,
            ],
        ])->assertStatus(200)->assertJsonPath('data.feature_stock_transfer', true);

        $this->putJson('/api/business/settings', [
            'feature_settings' => ['feature_customer_receivables' => true],
        ])->assertStatus(403)->assertJsonPath('code', 'UPGRADE_REQUIRED');

        // Pro tier unlocks all, and downgrading back to Starter forces Pro features off
        ['business' => $proBiz, 'owner' => $proOwner, 'sub' => $proSub] = $this->createTenantOnTier('pro');
        Sanctum::actingAs($proOwner);
        $this->putJson('/api/business/settings', [
            'feature_settings' => [
                'feature_export_reports' => true,
                'feature_bulk_import_products' => true,
                'feature_split_payment' => true,
                'feature_customer_receivables' => true,
            ],
        ])->assertStatus(200)->assertJsonPath('data.feature_export_reports', true);

        // Downgrade Pro subscription to Starter
        $proSub->update(['plan_id' => $starterPlan->id]);
        $freshBiz = $proBiz->fresh('currentSubscription.plan');
        $resolvedAfterDowngrade = $freshBiz->resolvedFeatureSettings();
        $this->assertFalse($resolvedAfterDowngrade['feature_export_reports']);
        $this->assertFalse($resolvedAfterDowngrade['feature_split_payment']);
    }

    public function test_starter_expenses_cash_drawer_queue_number_and_net_profit(): void
    {
        ['business' => $business, 'outlet' => $outlet, 'owner' => $owner, 'cashier' => $cashier] = $this->createTenantOnTier('starter');

        Sanctum::actingAs($owner);
        $this->putJson('/api/business/settings', [
            'feature_settings' => [
                'feature_expenses_cashflow' => true,
                'pos_auto_queue_number' => true,
            ],
        ])->assertStatus(200);

        $prod = Product::create([
            'business_id' => $business->id,
            'name' => 'Kopi Tubruk',
            'item_type' => 'product',
            'buy_price' => 5000,
            'sell_price' => 15000,
            'is_active' => true,
        ]);
        Inventory::create(['business_id' => $business->id, 'outlet_id' => $outlet->id, 'product_id' => $prod->id, 'stock_quantity' => 50]);

        // Owner records operating expense Rp 12.000
        $this->postJson('/api/expenses', [
            'outlet_id' => $outlet->id,
            'type' => 'expense',
            'category' => 'Listrik & Air',
            'amount' => 12000,
            'description' => 'Token listrik harian',
            'expense_date' => now()->toDateString(),
        ])->assertStatus(201);

        // Cashier opens shift -> records cash_in 30000, cash_out 10000 -> checks out two orders
        Sanctum::actingAs($cashier);
        $shiftRes = $this->postJson('/api/shifts/open', [
            'outlet_id' => $outlet->id,
            'initial_cash' => 100000,
        ])->assertStatus(201);
        $shiftId = $shiftRes->json('data.id');

        $this->postJson('/api/expenses', [
            'outlet_id' => $outlet->id,
            'type' => 'cash_in',
            'category' => 'Kas Masuk Laci',
            'amount' => 30000,
            'description' => 'Tambah recehan laci',
        ])->assertStatus(201);

        $this->postJson('/api/expenses', [
            'outlet_id' => $outlet->id,
            'type' => 'cash_out',
            'category' => 'Kas Keluar Laci',
            'amount' => 10000,
            'description' => 'Beli es batu darurat',
        ])->assertStatus(201);

        $tx1 = $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $prod->id, 'quantity' => 2]],
            'payment_method' => 'cash',
            'amount_paid' => 50000,
        ])->assertStatus(201);
        $this->assertEquals(1, $tx1->json('data.receipt.queue_number'));

        $tx2 = $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $prod->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'amount_paid' => 20000,
        ])->assertStatus(201);
        $this->assertEquals(2, $tx2->json('data.receipt.queue_number'));

        // Expected cash = 100000 + 45000 + 30000 - 10000 = 165000
        $closeRes = $this->postJson("/api/shifts/{$shiftId}/close", [
            'actual_cash' => 165000,
        ])->assertStatus(200);
        $this->assertEquals(165000.0, (float) $closeRes->json('data.summary.expected_cash'));
        $this->assertEquals(0.0, (float) $closeRes->json('data.summary.cash_variance'));

        // Owner net profit = gross profit (45000 - 15000 = 30000) - expense (12000) = 18000
        Sanctum::actingAs($owner);
        $profitRes = $this->getJson('/api/reports/profit')->assertStatus(200);
        $this->assertEquals(30000.0, (float) $profitRes->json('data.summary.total_gross_profit'));
        $this->assertEquals(12000.0, (float) $profitRes->json('data.summary.total_expenses'));
        $this->assertEquals(18000.0, (float) $profitRes->json('data.summary.net_profit'));
    }

    public function test_business_transfer_purchases_wholesale_commission_and_service_charge(): void
    {
        ['business' => $business, 'outlet' => $outlet1, 'owner' => $owner, 'cashier' => $cashier] = $this->createTenantOnTier('business');
        $outlet2 = Outlet::create([
            'business_id' => $business->id,
            'name' => 'Cabang Kedua',
            'address' => 'Jl. Asia Afrika',
            'is_active' => true,
        ]);

        Sanctum::actingAs($owner);
        $this->putJson('/api/business/settings', [
            'feature_settings' => [
                'feature_stock_transfer' => true,
                'feature_supplier_purchases' => true,
                'feature_staff_commission' => true,
                'feature_service_charge' => true,
                'feature_wholesale_pricing' => true,
                'feature_bom_recipes' => true,
            ],
        ])->assertStatus(200);

        // Configure 10% tax, 5% service charge, nearest_500 rounding on outlet1
        $this->putJson("/api/outlets/{$outlet1->id}", [
            'name' => $outlet1->name,
            'tax_percentage' => 10,
            'service_charge_percentage' => 5,
            'rounding_mode' => 'nearest_500',
        ])->assertStatus(200);

        $product = Product::create([
            'business_id' => $business->id,
            'name' => 'Pomade Hold',
            'item_type' => 'product',
            'buy_price' => 10000,
            'sell_price' => 25000,
            'is_active' => true,
        ]);
        $service = Product::create([
            'business_id' => $business->id,
            'name' => 'Haircut Styling',
            'item_type' => 'service',
            'buy_price' => 0,
            'sell_price' => 100000,
            'is_active' => true,
        ]);
        $ing = Ingredient::create([
            'business_id' => $business->id,
            'name' => 'Tonic Hair',
            'unit_name' => 'ml',
            'cost_per_unit' => 100,
            'is_active' => true,
        ]);

        // Supplier & PO receiving both product (+20) and ingredient (+500 ml)
        $supId = $this->postJson('/api/suppliers', ['name' => 'PT Barber Supply'])->assertStatus(201)->json('data.id');
        $this->postJson('/api/purchases', [
            'outlet_id' => $outlet1->id,
            'supplier_id' => $supId,
            'status' => 'received',
            'items' => [
                ['target_type' => 'product', 'product_id' => $product->id, 'quantity' => 20, 'buy_price' => 12000],
                ['target_type' => 'ingredient', 'ingredient_id' => $ing->id, 'quantity' => 500, 'buy_price' => 150],
            ],
        ])->assertStatus(201);

        $this->assertEquals(20, (int) Inventory::where('outlet_id', $outlet1->id)->where('product_id', $product->id)->value('stock_quantity'));
        $this->assertEquals(12000.0, (float) $product->fresh()->buy_price);
        $this->assertEquals(500.0, (float) IngredientInventory::where('outlet_id', $outlet1->id)->where('ingredient_id', $ing->id)->value('stock_quantity'));
        $this->assertEquals(150.0, (float) $ing->fresh()->cost_per_unit);

        // Transfer 5 units from outlet1 to outlet2
        $this->postJson('/api/inventory/transfer', [
            'from_outlet_id' => $outlet1->id,
            'to_outlet_id' => $outlet2->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ])->assertStatus(200);
        $this->assertEquals(15, (int) Inventory::where('outlet_id', $outlet1->id)->where('product_id', $product->id)->value('stock_quantity'));
        $this->assertEquals(5, (int) Inventory::where('outlet_id', $outlet2->id)->where('product_id', $product->id)->value('stock_quantity'));

        // Set wholesale pricing: >= 3 pcs -> Rp 18.000
        $this->putJson("/api/products/{$product->id}/wholesale-tiers", [
            'tiers' => [['min_qty' => 3, 'unit_price' => 18000]],
        ])->assertStatus(200);

        // Cashier opens shift and checks out 3 products (3*18000=54000) + 1 service (100000, performer = cashier @ 10%)
        Sanctum::actingAs($cashier);
        CashierShift::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet1->id,
            'user_id' => $cashier->id,
            'initial_cash' => 50000,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        // Subtotal = 154000, SC(5%) = 7700, Tax(10%) = 15400 => Raw = 177100 => Rounded nearest_500 = 177000 (rounding -100)
        $chk = $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outlet1->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
                ['product_id' => $service->id, 'quantity' => 1, 'performed_by_user_id' => $cashier->id],
            ],
            'payment_method' => 'cash',
            'amount_paid' => 200000,
        ])->assertStatus(201);

        $this->assertEquals(154000.0, (float) $chk->json('data.receipt.subtotal'));
        $this->assertEquals(7700.0, (float) $chk->json('data.receipt.service_charge_amount'));
        $this->assertEquals(15400.0, (float) $chk->json('data.receipt.tax_amount'));
        $this->assertEquals(-100.0, (float) $chk->json('data.receipt.rounding_amount'));
        $this->assertEquals(177000.0, (float) $chk->json('data.receipt.total_amount'));

        // Owner sees commission report Rp 10.000 & deducted from net profit
        Sanctum::actingAs($owner);
        $commRes = $this->getJson('/api/reports/commissions')->assertStatus(200);
        $this->assertEquals(10000.0, (float) $commRes->json('data.summary.total_commission'));

        $prof = $this->getJson('/api/reports/profit')->assertStatus(200);
        $this->assertEquals(10000.0, (float) $prof->json('data.summary.total_commission'));
    }

    public function test_pro_bulk_csv_import_export_split_payment_and_customer_receivables(): void
    {
        ['business' => $business, 'outlet' => $outlet, 'owner' => $owner, 'cashier' => $cashier] = $this->createTenantOnTier('pro');

        Sanctum::actingAs($owner);
        $this->putJson('/api/business/settings', [
            'feature_settings' => [
                'feature_export_reports' => true,
                'feature_bulk_import_products' => true,
                'feature_split_payment' => true,
                'feature_customer_receivables' => true,
            ],
        ])->assertStatus(200);

        // Bulk CSV Import (JSON rows variant)
        $importRes = $this->postJson('/api/products/import-csv', [
            'outlet_id' => $outlet->id,
            'rows' => [
                ['name' => 'Paket Grosir A', 'sell_price' => 50000, 'buy_price' => 30000, 'initial_stock' => 25, 'category_name' => 'Grosir', 'item_type' => 'product'],
                ['name' => 'Konsultasi VIP', 'sell_price' => 100000, 'category_name' => 'Jasa', 'item_type' => 'service'],
            ],
        ])->assertStatus(200);
        $this->assertEquals(2, $importRes->json('data.created'));

        $prodId = Product::where('business_id', $business->id)->where('name', 'Paket Grosir A')->value('id');
        $cust = Customer::create(['business_id' => $business->id, 'name' => '=SUM(A1)', 'phone' => '0811111222']);

        Sanctum::actingAs($cashier);
        $shift = CashierShift::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'user_id' => $cashier->id,
            'initial_cash' => 100000,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        // 1. Split Payment: qty 2 = Rp 100.000 -> 50k cash + 50k qris
        $splitRes = $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $prodId, 'quantity' => 2]],
            'payments' => [
                ['payment_method' => 'cash', 'amount_paid' => 50000],
                ['payment_method' => 'qris', 'amount_paid' => 50000, 'reference_number' => 'QR-SPLIT-1'],
            ],
        ])->assertStatus(201);
        $splitTxnId = $splitRes->json('data.transaction.id');
        $this->assertEquals(2, Payment::where('transaction_id', $splitTxnId)->count());
        $this->assertEquals(50000.0, (float) $shift->fresh()->cash_sales_total);
        $this->assertEquals(50000.0, (float) $shift->fresh()->non_cash_sales_total);

        // 2. DP / Kasbon sale: qty 2 = Rp 100.000, DP cash 40.000 -> due 60.000
        $creditRes = $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outlet->id,
            'customer_id' => $cust->id,
            'items' => [['product_id' => $prodId, 'quantity' => 2]],
            'payment_method' => 'cash',
            'amount_paid' => 40000,
            'is_credit_sale' => true,
            'receivable_due_date' => now()->addDays(7)->toDateString(),
        ])->assertStatus(201);
        $creditTxnId = $creditRes->json('data.transaction.id');
        $this->assertEquals('partial', $creditRes->json('data.transaction.receivable_status'));
        $this->assertEquals(60000.0, (float) $creditRes->json('data.transaction.due_amount'));
        $this->assertEquals(90000.0, (float) $shift->fresh()->cash_sales_total); // 50k + 40k DP

        // List & settle Kasbon via transfer 60.000
        $recList = $this->getJson('/api/pos/receivables')->assertStatus(200);
        $this->assertEquals(60000.0, (float) $recList->json('data.total_due'));

        $this->postJson("/api/pos/receivables/{$creditTxnId}/pay", [
            'payment_method' => 'transfer',
            'amount_paid' => 60000,
            'reference_number' => 'TRF-PELUNASAN',
        ])->assertStatus(200)->assertJsonPath('data.receivable_status', 'settled');

        $this->assertEquals(0.0, (float) Transaction::find($creditTxnId)->due_amount);
        $this->assertEquals(110000.0, (float) $shift->fresh()->non_cash_sales_total); // 50k + 60k pelunasan

        // 3. Pro CSV Report Export (asserts formula-injection neutralizing quote `'=SUM(A1)`)
        Sanctum::actingAs($owner);
        $csvRes = $this->get('/api/reports/export?type=sales')->assertStatus(200);
        $csvBody = $csvRes->getContent();
        $this->assertStringContainsString("'=SUM(A1)", $csvBody);
    }
}
