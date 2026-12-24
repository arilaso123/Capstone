<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\PoPeriod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\PerfumeCatalogPricing;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductVariantWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomerUser(string $email = 'variant.customer@uyuyjastip.test'): array
    {
        $user = User::create([
            'name' => 'Pelanggan Varian',
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
        ]);

        $customer = Customer::create([
            'user_id' => $user->id,
            'full_name' => 'Pelanggan Varian',
            'phone_number' => '081234567890',
            'default_address' => 'Jl. Braga No. 12',
            'city' => 'Bandung',
            'postal_code' => '40111',
        ]);

        return [$user, $customer];
    }

    private function createPoPeriod(string $status = PoPeriod::STATUS_OPEN, ?int $createdBy = null): PoPeriod
    {
        $today = now('Asia/Jakarta');
        $ownerId = $createdBy ?? User::create([
            'name' => 'Owner PO Test',
            'email' => 'owner.po.'.uniqid().'@uyuyjastip.test',
            'password' => Hash::make('Password123!'),
            'role' => 'owner',
        ])->id;

        return PoPeriod::create([
            'name' => 'PO Batch Uji Varian',
            'start_date' => $today->copy()->subDay()->toDateString(),
            'end_date' => $today->copy()->addDays(5)->toDateString(),
            'status' => $status,
            'created_by' => $ownerId,
        ]);
    }

    private function createProductWithThreeVariants(
        string $name = 'Baccarat Rouge 540',
        int $price35 = 72000,
        int $price60 = 125000,
        int $price100 = 189000,
    ): Product {
        $product = Product::create([
            'name' => $name,
            'brand' => 'In Parfume Fragrance',
            'category' => 'Amber Floral',
            'size_ml' => 35,
            'price' => $price35,
            'description' => 'Parfum uji 3 varian ukuran.',
            'is_active' => true,
        ]);

        $product->variants()->createMany([
            ['size_ml' => 35, 'price' => $price35, 'cost_price' => (int) round($price35 * 0.58)],
            ['size_ml' => 60, 'price' => $price60, 'cost_price' => (int) round($price60 * 0.58)],
            ['size_ml' => 100, 'price' => $price100, 'cost_price' => (int) round($price100 * 0.58)],
        ]);

        return $product->load('variants');
    }

    public function test_seeder_populates_all_15_perfumes_with_three_distinct_size_variants(): void
    {
        $this->seed(DatabaseSeeder::class);

        $products = Product::with('variants')->orderBy('id')->get();
        $this->assertCount(15, $products);

        $priceTuples = [];
        foreach ($products as $product) {
            $sizes = $product->variants->pluck('size_ml')->sort()->values()->all();
            $this->assertSame([35, 60, 100], $sizes, "Produk {$product->name} harus memiliki 3 ukuran (35, 60, 100 ml).");

            $v35 = $product->variantForSize(35);
            $v60 = $product->variantForSize(60);
            $v100 = $product->variantForSize(100);

            $this->assertNotNull($v35);
            $this->assertNotNull($v60);
            $this->assertNotNull($v100);

            $this->assertLessThan((float) $v60->price, (float) $v35->price);
            $this->assertLessThan((float) $v100->price, (float) $v60->price);

            foreach ([$v35, $v60, $v100] as $variant) {
                $this->assertNotNull($variant->cost_price);
                $this->assertGreaterThan(0, (float) $variant->cost_price);
                $this->assertLessThan((float) $variant->price, (float) $variant->cost_price);
            }

            $tuple = sprintf('%d-%d-%d', (int) $v35->price, (int) $v60->price, (int) $v100->price);
            $priceTuples[] = $tuple;
        }

        // Every one of the 15 official perfumes has its own distinct 3-tier price schedule.
        $this->assertCount(15, array_unique($priceTuples));
    }

    public function test_migration_backfills_missing_size_variants_for_existing_products_non_destructively(): void
    {
        $official = Product::create([
            'name' => 'Creed Aventus',
            'brand' => 'In Parfume Fragrance',
            'category' => 'Fruity Chypre',
            'size_ml' => 60,
            'price' => 120000,
            'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $official->id,
            'size_ml' => 60,
            'price' => 120000,
            'cost_price' => null,
        ]);

        $custom = Product::create([
            'name' => 'Custom Oud Royal',
            'brand' => 'In Parfume',
            'category' => 'Woody',
            'size_ml' => 60,
            'price' => 110000,
            'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $custom->id,
            'size_ml' => 60,
            'price' => 110000,
            'cost_price' => 65000,
        ]);

        $migration = require database_path('migrations/2026_12_24_000001_populate_all_product_size_variants.php');
        $migration->up();

        $official->refresh()->load('variants');
        $custom->refresh()->load('variants');

        $expectedOfficial = PerfumeCatalogPricing::officialMatrix()['Creed Aventus'];
        $this->assertSame([35, 60, 100], $official->variants->pluck('size_ml')->all());
        $this->assertSame($expectedOfficial[35]['price'], (int) $official->variantForSize(35)->price);
        $this->assertSame($expectedOfficial[60]['price'], (int) $official->variantForSize(60)->price);
        $this->assertSame($expectedOfficial[100]['price'], (int) $official->variantForSize(100)->price);

        // Custom product keeps its existing 60 ml price/cost while receiving 35 ml & 100 ml variants.
        $this->assertSame([35, 60, 100], $custom->variants->pluck('size_ml')->all());
        $this->assertSame(110000, (int) $custom->variantForSize(60)->price);
        $this->assertSame(65000, (int) $custom->variantForSize(60)->cost_price);
        $this->assertLessThan(110000, (int) $custom->variantForSize(35)->price);
        $this->assertGreaterThan(110000, (int) $custom->variantForSize(100)->price);
    }

    public function test_product_detail_renders_all_three_selectable_variants_when_po_open_and_closed(): void
    {
        $product = $this->createProductWithThreeVariants('Maison Margiela By The Fireplace', 70000, 122000, 185000);

        // 1. When PO is OPEN
        $po = $this->createPoPeriod(PoPeriod::STATUS_OPEN);
        $openResponse = $this->get(route('product.detail', $product->id));
        $openResponse->assertOk()
            ->assertSee('id="size35"', false)
            ->assertSee('id="size60"', false)
            ->assertSee('id="size100"', false)
            ->assertSee('data-price="70000"', false)
            ->assertSee('data-price="122000"', false)
            ->assertSee('data-price="185000"', false)
            ->assertSee('Rp 70.000')
            ->assertSee('Rp 122.000')
            ->assertSee('Rp 185.000');

        // 2. When PO is CLOSED — variant selector still renders for interactive price comparison
        $po->update(['status' => PoPeriod::STATUS_CLOSED]);
        PoPeriod::clearActiveCache();

        $closedResponse = $this->get(route('product.detail', $product->id));
        $closedResponse->assertOk()
            ->assertSee('id="size35"', false)
            ->assertSee('id="size60"', false)
            ->assertSee('id="size100"', false)
            ->assertSee('data-price="70000"', false)
            ->assertSee('data-price="122000"', false)
            ->assertSee('data-price="185000"', false);
    }

    public function test_customer_can_add_update_and_checkout_all_three_sizes_of_same_perfume(): void
    {
        [$user, $customer] = $this->createCustomerUser();
        $this->createPoPeriod(PoPeriod::STATUS_OPEN);
        $product = $this->createProductWithThreeVariants('Parfums de Marly Layton', 76000, 135000, 205000);

        // Add 35 ml (qty 2), 60 ml (qty 1), and 100 ml (qty 1)
        $this->actingAs($user)
            ->post(route('customer.cart.add'), ['product_id' => $product->id, 'size_ml' => 35, 'quantity' => 2])
            ->assertRedirect(route('customer.cart'));

        $this->actingAs($user)
            ->post(route('customer.cart.add'), ['product_id' => $product->id, 'size_ml' => 60, 'quantity' => 1])
            ->assertRedirect(route('customer.cart'));

        $this->actingAs($user)
            ->post(route('customer.cart.add'), ['product_id' => $product->id, 'size_ml' => 100, 'quantity' => 1])
            ->assertRedirect(route('customer.cart'));

        // Update 100 ml quantity to 2 via JSON stepper endpoint
        $updateResponse = $this->actingAs($user)
            ->putJson(route('customer.cart.update', $product->id.'_100'), ['quantity' => 2]);

        // Expected total: (76000 * 2) + (135000 * 1) + (205000 * 2) = 152000 + 135000 + 410000 = 697000
        $updateResponse->assertOk()
            ->assertJson([
                'success' => true,
                'quantity' => 2,
                'item_subtotal' => 410000,
                'total' => 697000,
                'total_bottles' => 5,
            ]);

        $checkoutToken = $updateResponse->json('checkout_token');
        $this->assertNotEmpty($checkoutToken);

        // Cart page shows all 3 sizes and exact grand total
        $this->actingAs($user)
            ->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('Ukuran 35 ml')
            ->assertSee('Ukuran 60 ml')
            ->assertSee('Ukuran 100 ml')
            ->assertSee('Rp 697.000');

        // Checkout persists all 3 variants as separate OrderDetail rows with accurate server-side snapshots
        $checkoutResponse = $this->actingAs($user)
            ->post(route('customer.checkout.post'), [
                'checkout_token' => $checkoutToken,
                'recipient_name' => $customer->full_name,
                'recipient_phone' => $customer->phone_number,
                'shipping_address' => 'Jl. Braga No. 12, Bandung',
                'shipping_postal_code' => '40111',
                'customer_notes' => 'Beli lengkap 3 ukuran',
            ]);

        $order = Order::with('orderDetails')->firstOrFail();
        $checkoutResponse->assertRedirect(route('customer.orders.show', $order->id));

        $this->assertSame(697000, (int) round((float) $order->total_amount));
        $this->assertCount(3, $order->orderDetails);

        $bySize = $order->orderDetails->keyBy('size_ml');
        $this->assertSame(76000, (int) $bySize[35]->unit_price);
        $this->assertSame(2, (int) $bySize[35]->quantity);
        $this->assertSame(152000, (int) $bySize[35]->subtotal);

        $this->assertSame(135000, (int) $bySize[60]->unit_price);
        $this->assertSame(1, (int) $bySize[60]->quantity);
        $this->assertSame(135000, (int) $bySize[60]->subtotal);

        $this->assertSame(205000, (int) $bySize[100]->unit_price);
        $this->assertSame(2, (int) $bySize[100]->quantity);
        $this->assertSame(410000, (int) $bySize[100]->subtotal);
    }

    public function test_catalog_displays_all_three_sizes_and_supports_filtering_each_size(): void
    {
        $product = $this->createProductWithThreeVariants('Diptyque Philosykos', 66000, 115000, 172000);

        foreach ([35, 60, 100] as $size) {
            $this->get(route('catalog', ['size_ml' => $size]))
                ->assertOk()
                ->assertSee($product->name)
                ->assertSee('35 / 60 / 100 ml')
                ->assertSee('Rp 66.000');
        }
    }

    public function test_owner_updating_variant_prices_does_not_mutate_existing_order_snapshots(): void
    {
        [$customerUser, $customer] = $this->createCustomerUser();
        $owner = User::create([
            'name' => 'Owner Uyuy',
            'email' => 'owner.variant@uyuyjastip.test',
            'password' => Hash::make('Password123!'),
            'role' => 'owner',
        ]);
        $po = $this->createPoPeriod(PoPeriod::STATUS_OPEN);
        $product = $this->createProductWithThreeVariants('Chanel No. 5', 62000, 105000, 158000);

        $order = Order::create([
            'order_number' => 'UJ-SNAP-001',
            'customer_id' => $customer->id,
            'po_period_id' => $po->id,
            'total_amount' => 158000,
            'status' => Order::STATUS_WAITING_PAYMENT,
            'recipient_name' => $customer->full_name,
            'recipient_phone' => $customer->phone_number,
            'shipping_address' => 'Jl. Braga No. 12, Bandung',
        ]);
        $detail = OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'size_ml' => 100,
            'unit_price' => 158000,
            'cost_price' => 94000,
            'quantity' => 1,
            'subtotal' => 158000,
        ]);

        $this->actingAs($owner)
            ->put(route('owner.products.update', $product->id), [
                'name' => 'Chanel No. 5',
                'brand' => 'In Parfume Fragrance',
                'category' => 'Amber Floral',
                'is_active' => 1,
                'variants' => [
                    35 => ['price' => 65000, 'cost_price' => 38000],
                    60 => ['price' => 112000, 'cost_price' => 66000],
                    100 => ['price' => 169000, 'cost_price' => 100000],
                ],
            ])
            ->assertRedirect(route('owner.products.index'));

        $product->refresh()->load('variants');
        $this->assertSame(65000, (int) $product->variantForSize(35)->price);
        $this->assertSame(112000, (int) $product->variantForSize(60)->price);
        $this->assertSame(169000, (int) $product->variantForSize(100)->price);

        // Historical order detail remains untouched.
        $detail->refresh();
        $this->assertSame(158000, (int) $detail->unit_price);
        $this->assertSame(158000, (int) $detail->subtotal);
    }
}
