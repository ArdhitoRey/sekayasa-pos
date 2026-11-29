<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\CashierShift;
use App\Models\Ingredient;
use App\Models\IngredientInventory;
use App\Models\IngredientMovement;
use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\Plan;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FocusModeServicesAndRecipesTest extends TestCase
{
    use RefreshDatabase;

    private function bootstrapSubscribedBusiness(string $focusMode = 'both'): array
    {
        $plan = Plan::create([
            'name' => 'Business',
            'slug' => 'business-' . uniqid(),
            'price_monthly' => 199000,
            'max_outlets' => 3,
            'max_users' => 10,
            'max_products' => 500,
            'features' => ['pos_mobile', 'multi_outlet', 'profit_report'],
            'is_active' => true,
        ]);

        $business = Business::create([
            'name' => 'Usaha Test ' . uniqid(),
            'owner_name' => 'Owner Test',
            'email' => 'owner-' . uniqid() . '@test.id',
            'phone' => '081200000111',
            'address' => 'Jl. Merdeka No. 1',
            'currency' => 'IDR',
            'timezone' => 'Asia/Jakarta',
            'tax_percentage' => 0,
            'is_active' => true,
            'service_type' => 'template_saas',
            'pos_focus_mode' => $focusMode,
            'feature_settings' => Business::defaultFeatureSettings(),
        ]);

        Subscription::create([
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(30),
        ]);

        $outlet = Outlet::create([
            'business_id' => $business->id,
            'name' => 'Outlet Utama',
            'address' => 'Jl. Merdeka No. 1',
            'phone' => '021-555111',
            'is_active' => true,
        ]);

        $owner = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'name' => 'Owner Test',
            'email' => 'owner-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $admin = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'name' => 'Admin Test',
            'email' => 'admin-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $cashier = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'name' => 'Kasir Test',
            'email' => 'kasir-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'cashier',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return compact('business', 'outlet', 'owner', 'admin', 'cashier');
    }

    public function test_focus_mode_switches_enforce_catalog_inventory_and_ingredient_rules(): void
    {
        Storage::fake('public');
        ['business' => $business, 'outlet' => $outlet, 'owner' => $owner] = $this->bootstrapSubscribedBusiness('both');

        Sanctum::actingAs($owner);

        // In 'both' mode, Owner can create both a physical product and a service
        $this->post('/api/products', [
            'name' => 'Pomade Matte',
            'item_type' => 'product',
            'buy_price' => 35000,
            'sell_price' => 65000,
            'initial_stock' => 20,
            'outlet_id' => $outlet->id,
            'image' => UploadedFile::fake()->image('pomade.png', 100, 100),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $this->post('/api/products', [
            'name' => 'Potong Rambut Dewasa',
            'item_type' => 'service',
            'buy_price' => 0,
            'sell_price' => 50000,
            'outlet_id' => $outlet->id,
            'image' => UploadedFile::fake()->image('haircut.png', 100, 100),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $bothRes = $this->getJson("/api/products?for_pos=1&outlet_id={$outlet->id}");
        $bothRes->assertStatus(200);
        $this->assertCount(2, $bothRes->json('data'));

        // Switch focus mode to 'service'
        $this->putJson('/api/business/settings', ['pos_focus_mode' => 'service'])
            ->assertStatus(200)
            ->assertJsonPath('pos_focus_mode', 'service');

        $svcPosRes = $this->getJson("/api/products?for_pos=1&outlet_id={$outlet->id}");
        $svcPosRes->assertStatus(200);
        $this->assertCount(1, $svcPosRes->json('data'));
        $this->assertEquals('service', $svcPosRes->json('data.0.item_type'));
        $this->assertNull($svcPosRes->json('data.0.current_stock'));

        // Creating physical product or opening Inventory / Ingredients blocked in 'service' mode
        $this->post('/api/products', [
            'name' => 'Sisir Lipat',
            'item_type' => 'product',
            'buy_price' => 5000,
            'sell_price' => 15000,
            'outlet_id' => $outlet->id,
            'image' => UploadedFile::fake()->image('comb.png', 80, 80),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $this->getJson('/api/inventory')->assertStatus(403);
        $this->getJson('/api/ingredients')->assertStatus(403);

        // Switch focus mode to 'product'
        $this->putJson('/api/business/settings', ['pos_focus_mode' => 'product'])
            ->assertStatus(200)
            ->assertJsonPath('pos_focus_mode', 'product');

        $prodPosRes = $this->getJson("/api/products?for_pos=1&outlet_id={$outlet->id}");
        $prodPosRes->assertStatus(200);
        $this->assertCount(1, $prodPosRes->json('data'));
        $this->assertEquals('product', $prodPosRes->json('data.0.item_type'));

        // Creating a service blocked in 'product' mode
        $this->post('/api/products', [
            'name' => 'Creambath',
            'item_type' => 'service',
            'sell_price' => 80000,
            'outlet_id' => $outlet->id,
            'image' => UploadedFile::fake()->image('cream.png', 80, 80),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $this->getJson('/api/inventory')->assertStatus(200);
        $this->getJson('/api/ingredients')->assertStatus(200);
        $this->assertDatabaseHas('businesses', ['id' => $business->id, 'pos_focus_mode' => 'product']);
    }

    public function test_service_sales_and_void_never_require_or_mutate_stock_and_excluded_from_low_stock(): void
    {
        Storage::fake('public');
        ['business' => $business, 'outlet' => $outlet, 'owner' => $owner, 'cashier' => $cashier] = $this->bootstrapSubscribedBusiness('service');

        Sanctum::actingAs($owner);
        $createSvc = $this->post('/api/products', [
            'name' => 'Cuci Helm Premium',
            'item_type' => 'service',
            'sell_price' => 35000,
            'outlet_id' => $outlet->id,
            'image' => UploadedFile::fake()->image('helmet.png', 100, 100),
        ], ['Accept' => 'application/json'])->assertStatus(201);
        $serviceId = $createSvc->json('data.id');

        // Dashboard low_stock_count stays 0 even with zero inventory records
        $dashRes = $this->getJson("/api/reports/dashboard?outlet_id={$outlet->id}")->assertStatus(200);
        $this->assertEquals(0, $dashRes->json('data.low_stock_count'));
        $this->assertEquals(0, $dashRes->json('data.low_ingredient_count'));

        // Adjusting stock on a service item is rejected
        $this->postJson('/api/inventory/adjust', [
            'outlet_id' => $outlet->id,
            'product_id' => $serviceId,
            'type' => 'adjustment_add',
            'quantity' => 5,
            'reason' => 'Test jasa tidak punya stok',
        ])->assertStatus(422);

        // Cashier opens shift & checks out service qty = 4
        Sanctum::actingAs($cashier);
        CashierShift::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'user_id' => $cashier->id,
            'initial_cash' => 100000,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $checkout = $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $serviceId, 'quantity' => 4]],
            'payment_method' => 'cash',
            'amount_paid' => 150000,
            'tax_percentage' => 0,
        ]);
        $checkout->assertStatus(201);
        $txnId = $checkout->json('data.transaction.id');

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $txnId,
            'product_id' => $serviceId,
            'item_type' => 'service',
            'quantity' => 4,
        ]);
        $this->assertEquals(0, Inventory::where('product_id', $serviceId)->count());
        $this->assertEquals(0, StockMovement::where('product_id', $serviceId)->count());

        // Voiding service transaction also leaves Inventory / StockMovement untouched
        $this->postJson("/api/pos/transactions/{$txnId}/void", [
            'reason' => 'Pelanggan membatalkan layanan cuci helm',
        ])->assertStatus(200);

        $this->assertEquals('voided', Transaction::find($txnId)->payment_status);
        $this->assertEquals(0, Inventory::where('product_id', $serviceId)->count());
        $this->assertEquals(0, StockMovement::where('product_id', $serviceId)->count());
    }

    public function test_bom_ingredients_hpp_privacy_shared_checkout_and_void_restore(): void
    {
        Storage::fake('public');
        ['business' => $business, 'outlet' => $outlet, 'owner' => $owner, 'admin' => $admin, 'cashier' => $cashier] = $this->bootstrapSubscribedBusiness('both');

        // 1. Owner creates ingredients with decimal-capable stocks & HPP costs
        Sanctum::actingAs($owner);
        $coffeeRes = $this->postJson('/api/ingredients', [
            'name' => 'Biji Kopi Espresso',
            'sku' => 'ING-KOPI',
            'unit_name' => 'gram',
            'cost_per_unit' => 300,
            'min_stock_alert' => 20,
            'initial_stock' => 100,
            'outlet_id' => $outlet->id,
        ])->assertStatus(201);
        $coffeeId = $coffeeRes->json('data.id');

        $milkRes = $this->postJson('/api/ingredients', [
            'name' => 'Susu UHT Full Cream',
            'sku' => 'ING-SUSU',
            'unit_name' => 'ml',
            'cost_per_unit' => 20,
            'min_stock_alert' => 100,
            'initial_stock' => 500,
            'outlet_id' => $outlet->id,
        ])->assertStatus(201);
        $milkId = $milkRes->json('data.id');

        // 2. Admin sees ingredient stocks but cost_per_unit is strictly hidden & cannot overwrite HPP
        Sanctum::actingAs($admin);
        $adminIngList = $this->getJson("/api/ingredients?outlet_id={$outlet->id}")->assertStatus(200);
        $this->assertArrayNotHasKey('cost_per_unit', $adminIngList->json('data.0'));

        $this->putJson("/api/ingredients/{$coffeeId}", [
            'name' => 'Biji Kopi Espresso',
            'cost_per_unit' => 999999,
        ])->assertStatus(200);
        $this->assertEquals(300.0, (float) Ingredient::find($coffeeId)->cost_per_unit);

        // 3. Owner creates two recipe products sharing 'Biji Kopi Espresso'
        Sanctum::actingAs($owner);
        $espRes = $this->post('/api/products', [
            'name' => 'Espresso Double',
            'item_type' => 'product',
            'uses_recipe' => 1,
            'sell_price' => 20000,
            'outlet_id' => $outlet->id,
            'image' => UploadedFile::fake()->image('esp.png', 100, 100),
        ], ['Accept' => 'application/json'])->assertStatus(201);
        $espressoId = $espRes->json('data.id');

        $latteRes = $this->post('/api/products', [
            'name' => 'Es Kopi Susu',
            'item_type' => 'product',
            'uses_recipe' => 1,
            'sell_price' => 28000,
            'outlet_id' => $outlet->id,
            'image' => UploadedFile::fake()->image('latte.png', 100, 100),
        ], ['Accept' => 'application/json'])->assertStatus(201);
        $latteId = $latteRes->json('data.id');

        $this->putJson("/api/products/{$espressoId}/recipe", [
            'uses_recipe' => true,
            'sync_buy_price' => true,
            'items' => [
                ['ingredient_id' => $coffeeId, 'quantity_required' => 18],
            ],
        ])->assertStatus(200)->assertJsonPath('data.calculated_hpp', 5400);

        $this->putJson("/api/products/{$latteId}/recipe", [
            'uses_recipe' => true,
            'sync_buy_price' => true,
            'items' => [
                ['ingredient_id' => $coffeeId, 'quantity_required' => 18],
                ['ingredient_id' => $milkId, 'quantity_required' => 150],
            ],
        ])->assertStatus(200)->assertJsonPath('data.calculated_hpp', 8400);

        $this->assertEquals(5400.0, (float) Product::find($espressoId)->buy_price);
        $this->assertEquals(8400.0, (float) Product::find($latteId)->buy_price);

        // Record decimal waste of 10.5 gram coffee -> remaining 89.5 gram
        $this->postJson('/api/ingredients/adjust', [
            'outlet_id' => $outlet->id,
            'ingredient_id' => $coffeeId,
            'type' => 'waste',
            'quantity' => 10.5,
            'reason' => 'Kalibrasi mesin pagi',
        ])->assertStatus(200);

        $this->assertEquals(89.5, (float) IngredientInventory::where('outlet_id', $outlet->id)->where('ingredient_id', $coffeeId)->value('stock_quantity'));

        // Catalog endpoint returns estimated portions and hides recipes relation
        Sanctum::actingAs($cashier);
        $posCatalog = $this->getJson("/api/products?for_pos=1&outlet_id={$outlet->id}")->assertStatus(200);
        $espItem = collect($posCatalog->json('data'))->firstWhere('id', $espressoId);
        $latteItem = collect($posCatalog->json('data'))->firstWhere('id', $latteId);
        $this->assertEquals(4, $espItem['current_stock']); // floor(89.5 / 18) = 4
        $this->assertEquals(3, $latteItem['current_stock']); // min(4, floor(500 / 150)) = 3
        $this->assertArrayNotHasKey('recipes', $espItem);
        $this->assertArrayNotHasKey('buy_price', $espItem);

        CashierShift::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'user_id' => $cashier->id,
            'initial_cash' => 100000,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        // Cumulative shared ingredient check: 3 Espresso (54g) + 2 Kopi Susu (36g) = 90g > 89.5g available -> fails cleanly
        $failCheckout = $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outlet->id,
            'items' => [
                ['product_id' => $espressoId, 'quantity' => 3],
                ['product_id' => $latteId, 'quantity' => 2],
            ],
            'payment_method' => 'cash',
            'amount_paid' => 200000,
            'tax_percentage' => 0,
        ])->assertStatus(500);
        $this->assertStringContainsString('tidak mencukupi untuk resep', (string) $failCheckout->json('message'));
        $this->assertEquals(89.5, (float) IngredientInventory::where('outlet_id', $outlet->id)->where('ingredient_id', $coffeeId)->value('stock_quantity'));

        // Valid checkout: 2 Espresso (36g) + 2 Kopi Susu (36g + 300ml) = 72g coffee + 300ml milk
        $checkoutOk = $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outlet->id,
            'items' => [
                ['product_id' => $espressoId, 'quantity' => 2],
                ['product_id' => $latteId, 'quantity' => 2],
            ],
            'payment_method' => 'cash',
            'amount_paid' => 100000,
            'tax_percentage' => 0,
        ])->assertStatus(201);
        $txnId = $checkoutOk->json('data.transaction.id');

        $this->assertEquals(17.5, (float) IngredientInventory::where('outlet_id', $outlet->id)->where('ingredient_id', $coffeeId)->value('stock_quantity'));
        $this->assertEquals(200.0, (float) IngredientInventory::where('outlet_id', $outlet->id)->where('ingredient_id', $milkId)->value('stock_quantity'));

        $latteTxnItem = TransactionItem::where('transaction_id', $txnId)->where('product_id', $latteId)->first();
        $this->assertEquals(8400.0, (float) $latteTxnItem->buy_price);
        $this->assertCount(2, $latteTxnItem->recipe_snapshot);

        // Dashboard low_ingredient_count reflects Biji Kopi dropping <= min_stock_alert (17.5 <= 20)
        Sanctum::actingAs($owner);
        $dashAfter = $this->getJson("/api/reports/dashboard?outlet_id={$outlet->id}")->assertStatus(200);
        $this->assertEquals(1, $dashAfter->json('data.low_ingredient_count'));
        $this->assertEquals(1, $dashAfter->json('data.low_stock_count'));

        // Void transaction restores exact recipe_snapshot quantities
        Sanctum::actingAs($cashier);
        $this->postJson("/api/pos/transactions/{$txnId}/void", [
            'reason' => 'Kasir salah klik jumlah menu kopi',
        ])->assertStatus(200);

        $this->assertEquals(89.5, (float) IngredientInventory::where('outlet_id', $outlet->id)->where('ingredient_id', $coffeeId)->value('stock_quantity'));
        $this->assertEquals(500.0, (float) IngredientInventory::where('outlet_id', $outlet->id)->where('ingredient_id', $milkId)->value('stock_quantity'));
        $this->assertGreaterThanOrEqual(3, IngredientMovement::whereIn('ingredient_id', [$coffeeId, $milkId])->where('type', 'void')->count());
    }

    public function test_bom_feature_toggle_and_admin_permission_gate_routes(): void
    {
        ['owner' => $owner, 'admin' => $admin] = $this->bootstrapSubscribedBusiness('product');

        Sanctum::actingAs($owner);
        $this->putJson('/api/business/settings', [
            'feature_settings' => ['feature_bom_recipes' => false],
        ])->assertStatus(200)->assertJsonPath('data.feature_bom_recipes', false);

        // Disabling BoM blocks ingredient APIs even for Owner
        $this->getJson('/api/ingredients')->assertStatus(403);
        $this->postJson('/api/ingredients', ['name' => 'Gula', 'unit_name' => 'gram', 'cost_per_unit' => 20])->assertStatus(403);

        // Re-enable BoM, but disable Admin ingredient permission
        $this->putJson('/api/business/settings', [
            'feature_settings' => [
                'feature_bom_recipes' => true,
                'admin_manage_ingredients' => false,
            ],
        ])->assertStatus(200);

        $this->getJson('/api/ingredients')->assertStatus(200);

        Sanctum::actingAs($admin);
        $this->getJson('/api/ingredients')->assertStatus(403);
    }
}
