<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\CashierShift;
use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BusinessLogoReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_upload_replace_and_remove_business_logo_and_receipt_uses_monochrome(): void
    {
        Storage::fake('public');

        $plan = Plan::create([
            'name' => 'Business',
            'slug' => 'business-' . uniqid(),
            'price_monthly' => 199000,
            'max_outlets' => 3,
            'max_users' => 6,
            'max_products' => 1000,
            'features' => ['pos_mobile', 'profit_report'],
            'is_active' => true,
        ]);

        $business = Business::create([
            'name' => 'Kedai Kopi Hitam Putih',
            'owner_name' => 'Owner Logo',
            'email' => 'owner-logo-' . uniqid() . '@test.id',
            'phone' => '081234567890',
            'address' => 'Jl. Braga No. 1',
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

        $outlet = Outlet::create([
            'business_id' => $business->id,
            'name' => 'Cabang Braga',
            'address' => 'Jl. Braga No. 1',
            'is_active' => true,
        ]);

        $owner = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'name' => 'Owner Logo',
            'email' => 'own-logo-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $admin = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'name' => 'Admin Logo',
            'email' => 'adm-logo-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $cashier = User::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'name' => 'Kasir Logo',
            'email' => 'kas-logo-' . uniqid() . '@test.id',
            'password' => Hash::make('password123'),
            'role' => 'cashier',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Admin cannot update business profile or logo
        Sanctum::actingAs($admin);
        $this->post('/api/business/profile', [
            'name' => 'Hack',
            'tax_percentage' => 5,
            'logo' => UploadedFile::fake()->image('hack.png', 200, 200),
        ], ['Accept' => 'application/json'])->assertStatus(403);

        // 1. Owner uploads first color PNG logo via POST multipart FormData
        Sanctum::actingAs($owner);
        $logo1 = UploadedFile::fake()->image('logo-warna.png', 300, 120);
        $uploadRes = $this->post('/api/business/profile', [
            'name' => 'Kedai Kopi Hitam Putih',
            'phone' => '081234567890',
            'address' => 'Jl. Braga No. 1',
            'tax_percentage' => 11,
            'receipt_footer' => 'Terima kasih!',
            'logo' => $logo1,
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $path1 = $uploadRes->json('data.logo');
        $url1 = $uploadRes->json('data.logo_url');
        $this->assertNotEmpty($path1);
        $this->assertStringStartsWith('/storage/business-logos/', $url1);
        Storage::disk('public')->assertExists($path1);

        // /api/me includes logo_url
        $this->getJson('/api/me')->assertStatus(200)->assertJsonPath('data.business.logo_url', $url1);

        // Updating text profile without uploading file preserves existing logo
        $this->putJson('/api/business/profile', [
            'name' => 'Kedai Kopi Monokrom',
            'phone' => '081234567890',
            'address' => 'Jl. Braga No. 1',
            'tax_percentage' => 11,
            'receipt_footer' => 'Simpan struk ini.',
        ])->assertStatus(200)->assertJsonPath('data.logo_url', $url1);

        // 2. Cashier checkout returns business_logo_url inside receipt
        $prod = Product::create([
            'business_id' => $business->id,
            'name' => 'Kopi Hitam',
            'item_type' => 'product',
            'buy_price' => 5000,
            'sell_price' => 15000,
            'is_active' => true,
        ]);
        Inventory::create(['business_id' => $business->id, 'outlet_id' => $outlet->id, 'product_id' => $prod->id, 'stock_quantity' => 20]);

        Sanctum::actingAs($cashier);
        CashierShift::create([
            'business_id' => $business->id,
            'outlet_id' => $outlet->id,
            'user_id' => $cashier->id,
            'initial_cash' => 50000,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $chk = $this->postJson('/api/pos/checkout', [
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $prod->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'amount_paid' => 20000,
        ])->assertStatus(201);
        $this->assertSame($url1, $chk->json('data.receipt.business_logo_url'));

        // 3. Replace logo -> old file deleted cleanly, new file stored
        Sanctum::actingAs($owner);
        $logo2 = UploadedFile::fake()->image('logo-baru.webp', 320, 120);
        $replaceRes = $this->post('/api/business/profile', [
            'name' => 'Kedai Kopi Monokrom',
            'phone' => '081234567890',
            'address' => 'Jl. Braga No. 1',
            'tax_percentage' => 11,
            'receipt_footer' => 'Simpan struk ini.',
            'logo' => $logo2,
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $path2 = $replaceRes->json('data.logo');
        $this->assertNotSame($path1, $path2);
        Storage::disk('public')->assertMissing($path1);
        Storage::disk('public')->assertExists($path2);

        // 4. Remove logo -> file deleted and logo_url null
        $removeRes = $this->post('/api/business/profile', [
            'name' => 'Kedai Kopi Monokrom',
            'phone' => '081234567890',
            'address' => 'Jl. Braga No. 1',
            'tax_percentage' => 11,
            'receipt_footer' => 'Simpan struk ini.',
            'remove_logo' => '1',
        ], ['Accept' => 'application/json'])->assertStatus(200);
        $this->assertNull($removeRes->json('data.logo'));
        $this->assertNull($removeRes->json('data.logo_url'));
        Storage::disk('public')->assertMissing($path2);

        // 5. Verify monochrome receipt HTML, Pesanan # badge, & custom upload UI in rendered /pos and /dashboard
        $posHtml = $this->get('/pos')->assertStatus(200)->getContent();
        $this->assertStringContainsString('business_logo_url', $posHtml);
        $this->assertStringContainsString('grayscale(100%)', $posHtml);
        $this->assertStringContainsString('#printable-receipt', $posHtml);
        $this->assertStringContainsString('tandha-receipt-order-box', $posHtml);
        $this->assertStringContainsString('PESANAN', $posHtml);
        $this->assertStringNotContainsString('ANTREAN #', $posHtml);
        $this->assertStringNotContainsString('(F4)', $posHtml);
        $this->assertStringNotContainsString("e.key === 'F4'", $posHtml);

        $dashHtml = $this->get('/dashboard')->assertStatus(200)->getContent();
        $this->assertStringContainsString('handleBusinessLogoFile', $dashHtml);
        $this->assertStringContainsString('Hasil Nota B&amp;W', $dashHtml);
        $this->assertStringContainsString('Unggah Logo Usaha', $dashHtml);
        $this->assertStringContainsString('Nomor Pesanan Otomatis (#001)', $dashHtml);
    }
}
