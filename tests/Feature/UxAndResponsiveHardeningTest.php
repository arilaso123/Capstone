<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\PoPeriod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UxAndResponsiveHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_sorting_supports_price_asc_price_desc_name_asc_and_rejects_invalid_sort(): void
    {
        $mid = $this->createProductWithVariant('Beta Scent', 'Floral', 90000);
        $cheap = $this->createProductWithVariant('Zeta Scent', 'Fresh', 50000);
        $expensive = $this->createProductWithVariant('Alpha Scent', 'Woody', 140000);

        $ascResponse = $this->get(route('catalog', ['sort' => 'price_asc']));
        $ascResponse->assertOk();
        $ascIds = $ascResponse->viewData('products')->pluck('id')->all();
        $this->assertSame([$cheap->id, $mid->id, $expensive->id], $ascIds);

        $descResponse = $this->get(route('catalog', ['sort' => 'price_desc']));
        $descResponse->assertOk();
        $descIds = $descResponse->viewData('products')->pluck('id')->all();
        $this->assertSame([$expensive->id, $mid->id, $cheap->id], $descIds);

        $nameResponse = $this->get(route('catalog', ['sort' => 'name_asc']));
        $nameResponse->assertOk();
        $nameIds = $nameResponse->viewData('products')->pluck('id')->all();
        $this->assertSame([$expensive->id, $mid->id, $cheap->id], $nameIds);

        $this->get(route('catalog', ['sort' => 'malicious_sql']))
            ->assertSessionHasErrors(['sort']);
    }

    public function test_product_detail_shows_related_products_prioritizing_same_category(): void
    {
        $main = $this->createProductWithVariant('Delina Utama', 'Floral Rose', 100000);
        $sameCat = $this->createProductWithVariant('Rose Satin', 'Floral Rose', 85000);
        $otherCat = $this->createProductWithVariant('Cedar Wood', 'Woody', 95000);

        $response = $this->get(route('product.detail', $main->id));
        $response->assertOk();
        $related = $response->viewData('relatedProducts');

        $this->assertNotContains($main->id, $related->pluck('id')->all());
        $this->assertSame($sameCat->id, $related->first()->id);
        $this->assertContains($otherCat->id, $related->pluck('id')->all());
    }

    public function test_customer_can_view_and_update_profile_with_phone_normalization_and_rbac(): void
    {
        $customerUser = $this->createUser(User::ROLE_CUSTOMER, 'Budi Awal');
        $adminUser = $this->createUser(User::ROLE_ADMIN, 'Admin Uji');

        $this->actingAs($adminUser)
            ->get(route('customer.profile.edit'))
            ->assertForbidden();

        $this->actingAs($customerUser)
            ->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee('Profil &amp; alamat pengiriman', false);

        $this->actingAs($customerUser)
            ->put(route('customer.profile.update'), [
                'full_name' => 'Budi Santoso',
                'phone_number' => '12345',
                'default_address' => 'Jl. Braga No. 10',
                'city' => 'Bandung',
                'postal_code' => '40111',
            ])
            ->assertSessionHasErrors(['phone_number']);

        $this->actingAs($customerUser)
            ->put(route('customer.profile.update'), [
                'full_name' => 'Budi Santoso',
                'phone_number' => '0812-3456-7890',
                'default_address' => 'Jl. Braga No. 10, Bandung',
                'city' => 'Bandung',
                'postal_code' => '40111',
            ])
            ->assertRedirect(route('customer.profile.edit'));

        $customerUser->refresh();
        $this->assertSame('Budi Santoso', $customerUser->name);
        $this->assertDatabaseHas('customers', [
            'user_id' => $customerUser->id,
            'full_name' => 'Budi Santoso',
            'phone_number' => '081234567890',
            'city' => 'Bandung',
            'postal_code' => '40111',
        ]);
    }

    public function test_cart_json_update_recalculates_totals_and_rotates_checkout_token(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER, 'Owner Cart');
        PoPeriod::create([
            'name' => 'Batch Cart Test',
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'end_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
            'status' => PoPeriod::STATUS_OPEN,
            'created_by' => $owner->id,
        ]);

        $customerUser = $this->createUser(User::ROLE_CUSTOMER, 'Pelanggan Cart');
        $product = $this->createProductWithVariant('Baccarat 540', 'Amber Floral', 75000);
        $variant = $product->variants()->firstOrFail();

        $this->actingAs($customerUser)
            ->post(route('customer.cart.add'), [
                'product_id' => $product->id,
                'size_ml' => $variant->size_ml,
                'quantity' => 1,
            ])
            ->assertRedirect();

        $initialToken = session('checkout_token');
        $cartKey = $product->id . '_' . $variant->size_ml;

        $jsonResponse = $this->actingAs($customerUser)
            ->putJson(route('customer.cart.update', $cartKey), [
                'quantity' => 3,
            ]);

        $jsonResponse->assertOk()
            ->assertJson([
                'success' => true,
                'quantity' => 3,
                'item_subtotal' => 225000,
                'total' => 225000,
                'total_bottles' => 3,
            ]);

        $rotatedToken = $jsonResponse->json('checkout_token');
        $this->assertNotEmpty($rotatedToken);
        $this->assertNotSame($initialToken, $rotatedToken);

        $this->actingAs($customerUser)
            ->putJson(route('customer.cart.update', '99999_35'), ['quantity' => 2])
            ->assertNotFound();
    }

    public function test_owner_recap_csv_export_includes_only_verified_payments_sanitizes_formulas_and_enforces_rbac(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER, 'Owner Uji');
        $customerUser = $this->createUser(User::ROLE_CUSTOMER, 'Customer Uji');
        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'full_name' => 'Customer Uji',
            'phone_number' => '6281234567800',
            'default_address' => 'Jl. Asia Afrika No. 1',
            'city' => 'Bandung',
        ]);

        $poPeriod = PoPeriod::create([
            'name' => 'Batch Ekspor CSV',
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'end_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
            'status' => PoPeriod::STATUS_OPEN,
            'created_by' => $owner->id,
        ]);

        $verifiedProduct = $this->createProductWithVariant('=CMD() Verified Perfume', 'Woody', 100000);
        $unpaidProduct = $this->createProductWithVariant('Unpaid Perfume', 'Fresh', 75000);

        $verifiedOrder = Order::create([
            'order_number' => 'ORD-CSV-VALID-1',
            'customer_id' => $customer->id,
            'po_period_id' => $poPeriod->id,
            'status' => Order::STATUS_PAYMENT_VERIFIED,
            'total_amount' => 200000,
            'recipient_name' => 'Customer Uji',
            'recipient_phone' => '081234567800',
            'shipping_address' => 'Jl. Asia Afrika No. 1',
        ]);
        OrderDetail::create([
            'order_id' => $verifiedOrder->id,
            'product_id' => $verifiedProduct->id,
            'product_name' => $verifiedProduct->name,
            'size_ml' => 35,
            'quantity' => 2,
            'unit_price' => 100000,
            'cost_price' => 60000,
            'subtotal' => 200000,
        ]);
        Payment::create([
            'order_id' => $verifiedOrder->id,
            'amount' => 200000,
            'payment_method' => 'Transfer Bank',
            'proof_file_path' => 'payment_proofs/dummy.jpg',
            'verification_status' => Payment::STATUS_VALID,
            'verified_at' => now('Asia/Jakarta'),
        ]);

        $unpaidOrder = Order::create([
            'order_number' => 'ORD-CSV-UNPAID-1',
            'customer_id' => $customer->id,
            'po_period_id' => $poPeriod->id,
            'status' => Order::STATUS_WAITING_PAYMENT,
            'total_amount' => 75000,
            'recipient_name' => 'Customer Uji',
            'recipient_phone' => '081234567800',
            'shipping_address' => 'Jl. Asia Afrika No. 1',
        ]);
        OrderDetail::create([
            'order_id' => $unpaidOrder->id,
            'product_id' => $unpaidProduct->id,
            'product_name' => $unpaidProduct->name,
            'size_ml' => 35,
            'quantity' => 1,
            'unit_price' => 75000,
            'cost_price' => 45000,
            'subtotal' => 75000,
        ]);

        $this->actingAs($customerUser)
            ->get(route('owner.recap.export', ['po_period_id' => $poPeriod->id]))
            ->assertForbidden();

        $response = $this->actingAs($owner)
            ->get(route('owner.recap.export', ['po_period_id' => $poPeriod->id]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $csvContent = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString("'=CMD() Verified Perfume", $csvContent);
        $this->assertStringNotContainsString('Unpaid Perfume', $csvContent);
    }

    public function test_layouts_render_cross_device_meta_tags_and_csp_safe_back_navigation(): void
    {
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('viewport-fit=cover', false);
        $homeResponse->assertSee('data-nav-root="true"', false);
        $homeResponse->assertDontSee('editorial-back-btn', false);
        $homeResponse->assertDontSee('onclick=', false);

        $catalogResponse = $this->get(route('catalog'));
        $catalogResponse->assertOk();
        $catalogResponse->assertSee('viewport-fit=cover', false);
        $catalogResponse->assertSee('data-nav-root="false"', false);
        $catalogResponse->assertSee('editorial-back-btn', false);
        $catalogResponse->assertSee('data-scent-finder', false);
        $catalogResponse->assertDontSee('onclick=', false);
    }

    public function test_owner_audit_log_page_filters_records_and_enforces_owner_rbac(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER, 'Owner Audit');
        $admin = $this->createUser(User::ROLE_ADMIN, 'Admin Audit');
        $customer = $this->createUser(User::ROLE_CUSTOMER, 'Customer Audit');
        $product = $this->createProductWithVariant('Oud Satin Mood', 'Woody', 110000);

        $this->actingAs($owner);
        AuditLog::record('product.created', $product, null, ['name' => $product->name]);

        $this->actingAs($customer)->get(route('owner.audit-logs.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('owner.audit-logs.index'))->assertForbidden();

        $response = $this->actingAs($owner)->get(route('owner.audit-logs.index', ['event' => 'product.created']));
        $response->assertOk()
            ->assertSee('Riwayat aktivitas sistem')
            ->assertSee('product.created')
            ->assertSee('Owner Audit')
            ->assertDontSee('onclick=', false);
    }

    public function test_owner_dashboard_renders_verified_revenue_trends_and_top_products_analytics(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER, 'Owner Analitik');
        $customerUser = $this->createUser(User::ROLE_CUSTOMER, 'Pelanggan Analitik');
        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'full_name' => 'Pelanggan Analitik',
            'phone_number' => '081234567891',
            'city' => 'Bandung',
        ]);

        $poPeriod = PoPeriod::create([
            'name' => 'Batch Analitik 1',
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'end_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
            'status' => PoPeriod::STATUS_OPEN,
            'created_by' => $owner->id,
        ]);

        $verifiedPerfume = $this->createProductWithVariant('Delina Terlaris', 'Floral', 100000);
        $unpaidPerfume = $this->createProductWithVariant('Parfum Belum Bayar', 'Fresh', 70000);

        $verifiedOrder = Order::create([
            'order_number' => 'ORD-ANL-1',
            'customer_id' => $customer->id,
            'po_period_id' => $poPeriod->id,
            'status' => Order::STATUS_PAYMENT_VERIFIED,
            'total_amount' => 300000,
            'recipient_name' => 'Pelanggan Analitik',
            'recipient_phone' => '081234567891',
            'shipping_address' => 'Jl. Riau No. 2',
        ]);
        OrderDetail::create([
            'order_id' => $verifiedOrder->id,
            'product_id' => $verifiedPerfume->id,
            'product_name' => $verifiedPerfume->name,
            'size_ml' => 35,
            'quantity' => 3,
            'unit_price' => 100000,
            'cost_price' => 60000,
            'subtotal' => 300000,
        ]);
        Payment::create([
            'order_id' => $verifiedOrder->id,
            'amount' => 300000,
            'payment_method' => 'Transfer Bank',
            'verification_status' => Payment::STATUS_VALID,
            'verified_at' => now('Asia/Jakarta'),
        ]);

        $unpaidOrder = Order::create([
            'order_number' => 'ORD-ANL-2',
            'customer_id' => $customer->id,
            'po_period_id' => $poPeriod->id,
            'status' => Order::STATUS_WAITING_PAYMENT,
            'total_amount' => 70000,
            'recipient_name' => 'Pelanggan Analitik',
            'recipient_phone' => '081234567891',
            'shipping_address' => 'Jl. Riau No. 2',
        ]);
        OrderDetail::create([
            'order_id' => $unpaidOrder->id,
            'product_id' => $unpaidPerfume->id,
            'product_name' => $unpaidPerfume->name,
            'size_ml' => 35,
            'quantity' => 5,
            'unit_price' => 70000,
            'cost_price' => 40000,
            'subtotal' => 350000,
        ]);

        $response = $this->actingAs($owner)->get(route('owner.dashboard'));
        $response->assertOk()
            ->assertSee('Tren omzet terverifikasi')
            ->assertSee('Top 5 parfum terlaris')
            ->assertSee('Delina Terlaris')
            ->assertDontSee('Parfum Belum Bayar');
    }

    public function test_admin_order_detail_renders_shipping_label_and_whatsapp_templates(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER, 'Owner Label');
        $admin = $this->createUser(User::ROLE_ADMIN, 'Admin Label');
        $customerUser = $this->createUser(User::ROLE_CUSTOMER, 'Pelanggan Label');
        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'full_name' => 'Siti Rahma',
            'phone_number' => '081355556666',
            'city' => 'Jakarta',
        ]);

        $poPeriod = PoPeriod::create([
            'name' => 'Batch Label',
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'end_date' => now('Asia/Jakarta')->addDays(4)->toDateString(),
            'status' => PoPeriod::STATUS_OPEN,
            'created_by' => $owner->id,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-LBL-001',
            'customer_id' => $customer->id,
            'po_period_id' => $poPeriod->id,
            'status' => Order::STATUS_SHIPPED,
            'total_amount' => 150000,
            'recipient_name' => 'Siti Rahma',
            'recipient_phone' => '081355556666',
            'shipping_address' => 'Jl. Sudirman No. 12',
            'courier' => 'JNE',
            'tracking_number' => 'JNE123456789',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.orders.show', $order->id));
        $response->assertOk()
            ->assertSee('data-print-shipping-label', false)
            ->assertSee('admin-shipping-label-sheet', false)
            ->assertSee('FRAGILE')
            ->assertSee('https://wa.me/6281355556666?text=', false)
            ->assertSee('Kirim info resi')
            ->assertDontSee('onclick=', false);
    }

    public function test_customer_payment_page_renders_live_deadline_countdown_and_size_guide_renders(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER, 'Owner Countdown');
        $customerUser = $this->createUser(User::ROLE_CUSTOMER, 'Pelanggan Countdown');
        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'full_name' => 'Pelanggan Countdown',
            'phone_number' => '081200001111',
            'city' => 'Bandung',
        ]);
        $poPeriod = PoPeriod::create([
            'name' => 'Batch Countdown',
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'end_date' => now('Asia/Jakarta')->addDays(3)->toDateString(),
            'status' => PoPeriod::STATUS_OPEN,
            'created_by' => $owner->id,
        ]);
        $order = Order::create([
            'order_number' => 'ORD-PAY-CD-1',
            'customer_id' => $customer->id,
            'po_period_id' => $poPeriod->id,
            'status' => Order::STATUS_WAITING_PAYMENT,
            'total_amount' => 85000,
            'recipient_name' => 'Pelanggan Countdown',
            'recipient_phone' => '081200001111',
            'shipping_address' => 'Jl. Merdeka No. 5',
            'payment_deadline_at' => now('Asia/Jakarta')->addHours(12),
        ]);

        $this->actingAs($customerUser)
            ->get(route('customer.orders.payment', $order->id))
            ->assertOk()
            ->assertSee('data-payment-countdown', false)
            ->assertDontSee('onclick=', false);

        $product = $this->createProductWithVariant('White Musk Guide', 'Fresh', 75000);
        $this->get(route('product.detail', $product->id))
            ->assertOk()
            ->assertSee('Perkiraan pemakaian tiap ukuran')
            ->assertDontSee('onclick=', false);
    }

    public function test_customer_can_reorder_active_variants_respecting_po_window_and_idor(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER, 'Owner Reorder');
        $customerA = $this->createUser(User::ROLE_CUSTOMER, 'Pelanggan A');
        $customerB = $this->createUser(User::ROLE_CUSTOMER, 'Pelanggan B');
        $profileA = Customer::create([
            'user_id' => $customerA->id,
            'full_name' => 'Pelanggan A',
            'phone_number' => '081211112222',
            'city' => 'Bandung',
        ]);

        $poPeriod = PoPeriod::create([
            'name' => 'Batch Reorder',
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'end_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
            'status' => PoPeriod::STATUS_CLOSED,
            'created_by' => $owner->id,
        ]);

        $product = $this->createProductWithVariant('Black Opium Reorder', 'Gourmand', 95000);
        $order = Order::create([
            'order_number' => 'ORD-REORDER-1',
            'customer_id' => $profileA->id,
            'po_period_id' => $poPeriod->id,
            'status' => Order::STATUS_COMPLETED,
            'total_amount' => 190000,
            'recipient_name' => 'Pelanggan A',
            'recipient_phone' => '081211112222',
            'shipping_address' => 'Jl. Dago No. 9',
        ]);
        OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'size_ml' => 35,
            'quantity' => 2,
            'unit_price' => 80000,
            'cost_price' => 50000,
            'subtotal' => 160000,
        ]);

        // IDOR protection: Customer B cannot reorder Customer A's order
        $this->actingAs($customerB)
            ->post(route('customer.orders.reorder', $order->id))
            ->assertForbidden();

        // Closed PO rejects reorder cleanly
        $this->actingAs($customerA)
            ->post(route('customer.orders.reorder', $order->id))
            ->assertRedirect(route('customer.orders.show', $order->id))
            ->assertSessionHas('error');

        // Open PO allows reorder with current authoritative variant price
        $poPeriod->update(['status' => PoPeriod::STATUS_OPEN]);
        $this->actingAs($customerA)
            ->post(route('customer.orders.reorder', $order->id))
            ->assertRedirect(route('customer.cart'))
            ->assertSessionHas('success');

        $cart = session('cart');
        $cartKey = $product->id . '_35';
        $this->assertArrayHasKey($cartKey, $cart);
        $this->assertSame(2, $cart[$cartKey]['quantity']);
        $this->assertSame(95000.0, (float) $cart[$cartKey]['price']);
        $this->assertNotEmpty(session('checkout_token'));
    }

    public function test_customer_can_update_password_with_current_password_verification_and_audit_log(): void
    {
        $customerUser = $this->createUser(User::ROLE_CUSTOMER, 'Pelanggan Password');
        $adminUser = $this->createUser(User::ROLE_ADMIN, 'Admin Password');

        $this->actingAs($adminUser)
            ->put(route('customer.profile.password'), [
                'current_password' => 'password123',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertForbidden();

        $this->actingAs($customerUser)
            ->put(route('customer.profile.password'), [
                'current_password' => 'wrongpassword',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertSessionHasErrors(['current_password']);

        $this->actingAs($customerUser)
            ->put(route('customer.profile.password'), [
                'current_password' => 'password123',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('newsecret123', $customerUser->fresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'user.password_updated',
            'actor_id' => $customerUser->id,
        ]);
    }

    public function test_owner_customers_csv_export_supports_search_sanitizes_formulas_and_enforces_rbac(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER, 'Owner Export Pelanggan');
        $admin = $this->createUser(User::ROLE_ADMIN, 'Admin Export Pelanggan');
        $userA = $this->createUser(User::ROLE_CUSTOMER, 'Nadia Bandung');
        $userB = $this->createUser(User::ROLE_CUSTOMER, 'Raka Surabaya');

        Customer::create([
            'user_id' => $userA->id,
            'full_name' => '=SUM(1,2) Nadia',
            'phone_number' => '081233334444',
            'city' => 'Bandung',
            'default_address' => 'Jl. Setiabudi No. 5',
            'postal_code' => '40154',
        ]);
        Customer::create([
            'user_id' => $userB->id,
            'full_name' => 'Raka Pratama',
            'phone_number' => '081277778888',
            'city' => 'Surabaya',
            'default_address' => 'Jl. Darmo No. 8',
        ]);

        $this->actingAs($userA)->get(route('owner.customers.export'))->assertForbidden();
        $this->actingAs($admin)->get(route('owner.customers.export'))->assertForbidden();

        $response = $this->actingAs($owner)
            ->get(route('owner.customers.export', ['search' => 'Bandung']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=SUM(1,2) Nadia", $csv);
        $this->assertStringNotContainsString('Raka Pratama', $csv);
    }

    public function test_custom_editorial_error_pages_render_for_404_and_403_without_inline_scripts(): void
    {
        $this->get('/halaman-yang-tidak-ada-uyuy-jastip')
            ->assertNotFound()
            ->assertSee('Tautan yang Anda cari tidak tersedia.')
            ->assertDontSee('onclick=', false);

        $customer = $this->createUser(User::ROLE_CUSTOMER, 'Customer Error Check');
        $this->actingAs($customer)
            ->get(route('owner.dashboard'))
            ->assertForbidden()
            ->assertSee('Anda tidak memiliki izin membuka halaman ini.')
            ->assertDontSee('onclick=', false);
    }

    private function createUser(string $role, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => Str::lower(Str::random(10)) . '@example.com',
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    private function createProductWithVariant(string $name, string $category, float $price): Product
    {
        $product = Product::create([
            'name' => $name,
            'brand' => 'In Parfume Fragrance',
            'category' => $category,
            'description' => 'Parfum uji untuk verifikasi fitur.',
            'price' => $price,
            'size_ml' => 35,
            'is_active' => true,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'size_ml' => 35,
            'price' => $price,
            'cost_price' => $price * 0.6,
        ]);

        return $product;
    }
}
