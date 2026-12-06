<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\CashierShift;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\IngredientInventory;
use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DetailedProfitLossAccountingTest extends TestCase
{
    use RefreshDatabase;

    private function createProTenant(): array
    {
        $plan = Plan::create([
            'name' => 'Pro Accounting',
            'slug' => 'pro-' . uniqid(),
            'price_monthly' => 399000,
            'max_outlets' => 10,
            'max_users' => 25,
            'max_products' => 10000,
            'features' => ['all_features'],
            'is_active' => true,
        ]);

        $business = Business::create([
            'name' => 'Kopi Untung Jaya ' . uniqid(),
            'owner_name' => 'Owner Akuntansi',
            'email' => 'owner-pl-' . uniqid() . '@test.id',
            'phone' => '081200009999',
            'address' => 'Jl. Merdeka No. 1',
            'currency' => 'IDR',
            'timezone' => 'Asia/Jakarta',
            'tax_percentage' => 10,
            'is_active' => true,
            'service_type' => 'template_saas',
            'pos_focus_mode' => 'both',
        ]);

        $business->subscriptions()->create([
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(30),
        ]);

        $outletA = Outlet::create([
            'business_id' => $business->id,
            'name' => 'Cabang Pusat',
            'address' => 'Jl. Asia Afrika 10',
            'is_active' => true,
            'service_charge_percentage' => 5,
        ]);

        $outletB = Outlet::create([
            'business_id' => $business->id,
            'name' => 'Cabang Barat',
            'address' => 'Jl. Sudirman 88',
            'is_active' => true,
        ]);

        $owner = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outletA->id,
            'name' => 'Owner Akuntansi',
            'email' => 'own-pl-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $admin = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outletA->id,
            'name' => 'Admin Cabang',
            'email' => 'adm-pl-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $cashierA = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outletA->id,
            'name' => 'Kasir Pusat',
            'email' => 'kas-a-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'cashier',
            'is_active' => true,
            'email_verified_at' => now(),
            'service_commission_rate' => 10,
        ]);

        $cashierB = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outletB->id,
            'name' => 'Kasir Barat',
            'email' => 'kas-b-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'cashier',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return compact('business', 'outletA', 'outletB', 'owner', 'admin', 'cashierA', 'cashierB');
    }

    public function test_detailed_profit_loss_categorizes_payroll_utilities_rent_and_detects_profit_vs_loss(): void
    {
        extract($this->createProTenant());

        Sanctum::actingAs($owner);
        $this->putJson('/api/business/settings', [
            'feature_settings' => [
                'feature_expenses_cashflow' => true,
                'feature_staff_commission' => true,
                'feature_service_charge' => true,
                'feature_export_reports' => true,
            ],
        ])->assertStatus(200);

        $coffee = Product::create([
            'business_id' => $business->id,
            'name' => 'Kopi Susu Arena',
            'item_type' => 'product',
            'buy_price' => 10000,
            'sell_price' => 25000,
            'is_active' => true,
        ]);
        $baristaService = Product::create([
            'business_id' => $business->id,
            'name' => 'Brewing Class Private',
            'item_type' => 'service',
            'buy_price' => 0,
            'sell_price' => 100000,
            'is_active' => true,
        ]);
        Inventory::create(['business_id' => $business->id, 'outlet_id' => $outletA->id, 'product_id' => $coffee->id, 'stock_quantity' => 50]);
        Inventory::create(['business_id' => $business->id, 'outlet_id' => $outletB->id, 'product_id' => $coffee->id, 'stock_quantity' => 50]);

        // Raw ingredient spoilage/waste loss test (100 gram * Rp 150 = Rp 15.000)
        $beans = Ingredient::create([
            'business_id' => $business->id,
            'name' => 'Biji Arabika',
            'unit_name' => 'gram',
            'cost_per_unit' => 150,
            'is_active' => true,
        ]);
        IngredientInventory::create([
            'business_id' => $business->id,
            'outlet_id' => $outletA->id,
            'ingredient_id' => $beans->id,
            'stock_quantity' => 1000,
        ]);
        $this->postJson('/api/ingredients/adjust', [
            'outlet_id' => $outletA->id,
            'ingredient_id' => $beans->id,
            'type' => 'waste',
            'quantity' => 100,
            'reason' => 'Susu & biji tumpah',
        ])->assertStatus(200);

        // Cashier A sales: 10 coffee (250k) + 1 service (100k) = 350k gross, discount 50k => net_revenue = 300k
        // COGS = 100k; Gross Profit = 200k; Service commission = 10% of service net portion
        Sanctum::actingAs($cashierA);
        CashierShift::create([
            'business_id' => $business->id,
            'outlet_id' => $outletA->id,
            'user_id' => $cashierA->id,
            'initial_cash' => 100000,
            'status' => 'open',
            'opened_at' => now(),
        ]);
        $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outletA->id,
            'items' => [
                ['product_id' => $coffee->id, 'quantity' => 10],
                ['product_id' => $baristaService->id, 'quantity' => 1, 'performed_by_user_id' => $cashierA->id],
            ],
            'discount_type' => 'fixed',
            'discount_amount' => 50000,
            'payment_method' => 'qris',
            'amount_paid' => 500000,
        ])->assertStatus(201);

        // Cashier B sales: 1 coffee = 25k gross, COGS = 10k, GP = 15k
        Sanctum::actingAs($cashierB);
        CashierShift::create([
            'business_id' => $business->id,
            'outlet_id' => $outletB->id,
            'user_id' => $cashierB->id,
            'initial_cash' => 50000,
            'status' => 'open',
            'opened_at' => now(),
        ]);
        $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outletB->id,
            'items' => [['product_id' => $coffee->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'amount_paid' => 30000,
        ])->assertStatus(201);

        // Cashier cannot record P&L expenses (`type = 'expense'`)
        $this->postJson('/api/expenses', [
            'outlet_id' => $outletB->id,
            'type' => 'expense',
            'category' => 'Listrik & PLN',
            'amount' => 10000,
            'description' => 'Token listrik outlet',
        ])->assertStatus(403);

        // Owner records Gaji, Listrik (inferred without passing cost_group!), and Sewa on Cabang Barat
        Sanctum::actingAs($owner);
        $this->postJson('/api/expenses', [
            'outlet_id' => $outletA->id,
            'type' => 'expense',
            'category' => 'Gaji Karyawan',
            'amount' => 80000,
            'payment_source' => 'bank_transfer',
            'description' => 'Gaji harian kasir pusat',
            'expense_date' => now()->toDateString(),
        ])->assertStatus(201)->assertJsonPath('data.cost_group', 'payroll');

        $this->postJson('/api/expenses', [
            'outlet_id' => $outletA->id,
            'type' => 'expense',
            'category' => 'Tagihan Listrik PLN Outlet',
            'amount' => 25000,
            'description' => 'Token listrik mingguan',
            'expense_date' => now()->toDateString(),
        ])->assertStatus(201)->assertJsonPath('data.cost_group', 'utilities');

        // Put high Sewa Tempat on Cabang Barat so Cabang Barat is in LOSS while Cabang Pusat is in PROFIT
        $this->postJson('/api/expenses', [
            'outlet_id' => $outletB->id,
            'type' => 'expense',
            'category' => 'Sewa Tempat / Ruko',
            'cost_group' => 'rent',
            'amount' => 150000,
            'payment_source' => 'bank_transfer',
            'description' => 'Sewa booth Cabang Barat',
            'expense_date' => now()->toDateString(),
        ])->assertStatus(201)->assertJsonPath('data.cost_group', 'rent');

        // Verify Expenses Summary breakdown & group filter
        $expRes = $this->getJson('/api/expenses?cost_group=payroll')->assertStatus(200);
        $this->assertCount(1, $expRes->json('data.expenses'));
        $this->assertEquals(80000.0, (float) $expRes->json('data.summary.total_expense'));

        // Verify combined Profit & Loss -> Gross Sales 375k, Discount 50k, Net Revenue 325k, COGS 110k, GP 215k
        // Expenses = 80k + 25k + 150k = 255k; Waste = 15k; Commission = 10k => Total Operating Cost = 280k => Net Loss = -65k!
        $plAll = $this->getJson('/api/reports/profit')->assertStatus(200);
        $this->assertEquals(375000.0, (float) $plAll->json('data.summary.gross_sales'));
        $this->assertEquals(50000.0, (float) $plAll->json('data.summary.total_discount'));
        $this->assertEquals(325000.0, (float) $plAll->json('data.summary.total_revenue'));
        $this->assertEquals(110000.0, (float) $plAll->json('data.summary.total_cogs'));
        $this->assertEquals(215000.0, (float) $plAll->json('data.summary.total_gross_profit'));
        $this->assertEquals(80000.0, (float) $plAll->json('data.summary.payroll_expenses'));
        $this->assertEquals(25000.0, (float) $plAll->json('data.summary.utility_expenses'));
        $this->assertEquals(150000.0, (float) $plAll->json('data.summary.rent_expenses'));
        $this->assertEquals(255000.0, (float) $plAll->json('data.summary.total_expenses'));
        $this->assertEquals(15000.0, (float) $plAll->json('data.summary.waste_loss'));
        $this->assertEquals(10000.0, (float) $plAll->json('data.summary.total_commission'));
        $this->assertEquals(280000.0, (float) $plAll->json('data.summary.total_operating_cost'));
        $this->assertEquals(-65000.0, (float) $plAll->json('data.summary.net_profit'));
        $this->assertTrue((bool) $plAll->json('data.summary.is_loss'));
        $this->assertSame('loss', $plAll->json('data.summary.profit_status'));
        $this->assertEquals(65000.0, (float) $plAll->json('data.summary.break_even_gap'));

        // Outlet breakdown shows Cabang Pusat = UNTUNG (+70k), Cabang Barat = RUGI (-135k)
        $outlets = collect($plAll->json('data.outlet_breakdown'))->keyBy('outlet_name');
        $this->assertSame('profit', $outlets['Cabang Pusat']['status']);
        $this->assertEquals(70000.0, (float) $outlets['Cabang Pusat']['net_profit']);
        $this->assertSame('loss', $outlets['Cabang Barat']['status']);
        $this->assertEquals(-135000.0, (float) $outlets['Cabang Barat']['net_profit']);

        // Filtered to Cabang Pusat only -> UNTUNG (+70k)
        $plA = $this->getJson("/api/reports/profit?outlet_id={$outletA->id}")->assertStatus(200);
        $this->assertSame('profit', $plA->json('data.summary.profit_status'));
        $this->assertTrue((bool) $plA->json('data.summary.is_profit'));
        $this->assertEquals(70000.0, (float) $plA->json('data.summary.net_profit'));

        // Daily breakdown tracks today's combined net profit (-65k)
        $daily = collect($plAll->json('data.daily_breakdown'));
        $this->assertTrue($daily->isNotEmpty());
        $this->assertEquals(-65000.0, round((float) $daily->sum('net_profit'), 2));

        // Owner dashboard overview exposes monthly_profit_loss; Admin dashboard omits it cleanly
        $ownerDash = $this->getJson('/api/reports/dashboard')->assertStatus(200);
        $this->assertEquals(-65000.0, (float) $ownerDash->json('data.monthly_profit_loss.net_profit'));
        $this->assertSame('loss', $ownerDash->json('data.monthly_profit_loss.profit_status'));

        // Pro CSV profit export contains itemized P&L statements & expense categories
        $csvRes = $this->get('/api/reports/export?type=profit')->assertStatus(200);
        $csvBody = $csvRes->getContent();
        $this->assertStringContainsString('LAPORAN LABA RUGI USAHA', $csvBody);
        $this->assertStringContainsString('Gaji & Tunjangan Karyawan', $csvBody);
        $this->assertStringContainsString('Listrik, Air & Internet', $csvBody);
        $this->assertStringContainsString('Sewa Tempat & Gedung', $csvBody);
        $this->assertStringContainsString('KEUNTUNGAN / KERUGIAN BERSIH', $csvBody);
        $this->assertStringContainsString('-65000', $csvBody);
        $this->assertStringNotContainsString("'-65000", $csvBody);

        // Owner edits Sewa Barat from 150k down to 40k -> flips business from Loss (-65k) to Profit (+45k)
        $rentExp = Expense::where('business_id', $business->id)->where('cost_group', 'rent')->firstOrFail();
        $this->putJson("/api/expenses/{$rentExp->id}", [
            'outlet_id' => $outletB->id,
            'type' => 'expense',
            'category' => 'Sewa Tempat / Ruko',
            'cost_group' => 'rent',
            'amount' => 40000,
            'payment_source' => 'ewallet',
            'description' => 'Sewa booth Cabang Barat negosiasi',
            'expense_date' => now()->toDateString(),
        ])->assertStatus(200)->assertJsonPath('data.payment_source', 'ewallet');

        $plFlipped = $this->getJson('/api/reports/profit')->assertStatus(200);
        $this->assertEquals(45000.0, (float) $plFlipped->json('data.summary.net_profit'));
        $this->assertSame('profit', $plFlipped->json('data.summary.profit_status'));

        // Recurring fixed cost copy from previous month (skips one-off supplies, skips duplicate repeat)
        $prevDate = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
        Expense::create([
            'business_id' => $business->id,
            'outlet_id' => $outletA->id,
            'user_id' => $owner->id,
            'type' => 'expense',
            'category' => 'Internet & Wi-Fi',
            'cost_group' => 'utilities',
            'amount' => 35000,
            'payment_source' => 'bank_transfer',
            'description' => 'Paket Wi-Fi Fiber Bulanan',
            'expense_date' => $prevDate,
        ]);
        Expense::create([
            'business_id' => $business->id,
            'outlet_id' => $outletA->id,
            'user_id' => $owner->id,
            'type' => 'expense',
            'category' => 'Kemasan & Perlengkapan',
            'cost_group' => 'supplies',
            'amount' => 99000,
            'payment_source' => 'cash',
            'description' => 'Beli cup sekali pakai',
            'expense_date' => $prevDate,
        ]);

        $copyRes = $this->postJson('/api/expenses/copy-previous-month', [
            'target_month' => now()->format('Y-m'),
        ])->assertStatus(200);
        $this->assertEquals(1, (int) $copyRes->json('data.copied_count'));

        // Re-running skips already copied Wi-Fi bill
        $copyRepeat = $this->postJson('/api/expenses/copy-previous-month', [
            'target_month' => now()->format('Y-m'),
        ])->assertStatus(200);
        $this->assertEquals(0, (int) $copyRepeat->json('data.copied_count'));
        $this->assertEquals(1, (int) $copyRepeat->json('data.skipped_count'));

        // Admin cannot access profit report, profit CSV export, or monthly_profit_loss on dashboard
        Sanctum::actingAs($admin);
        $this->getJson('/api/reports/profit')->assertStatus(403);
        $this->getJson('/api/reports/export?type=profit')->assertStatus(403);
        $adminDash = $this->getJson('/api/reports/dashboard')->assertStatus(200);
        $this->assertNull($adminDash->json('data.monthly_profit_loss'));
    }
}
