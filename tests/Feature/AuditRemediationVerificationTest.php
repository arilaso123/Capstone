<?php

namespace Tests\Feature;

use App\Models\CancellationRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\PoPeriod;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AuditRemediationVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelled_and_refunded_paid_orders_are_excluded_from_owner_dashboard_and_recap_and_csv(): void
    {
        Storage::fake('local');

        $owner = $this->createUser(User::ROLE_OWNER);
        $admin = $this->createUser(User::ROLE_ADMIN);
        [, $customerA] = $this->createCustomer('Pelanggan Aktif');
        [, $customerB] = $this->createCustomer('Pelanggan Refund');
        $period = $this->createPo($owner);

        $activePerfume = $this->createProduct('Baccarat Aktif', 120000);
        $refundedPerfume = $this->createProduct('Sauvage Refunded', 95000);

        // 1. Verified active order (must be included)
        $activeOrder = $this->createOrder($customerA, $period, 240000, Order::STATUS_PAYMENT_VERIFIED);
        OrderDetail::create([
            'order_id' => $activeOrder->id,
            'product_id' => $activePerfume->id,
            'product_name' => $activePerfume->name,
            'size_ml' => 60,
            'quantity' => 2,
            'unit_price' => 120000,
            'cost_price' => 60000,
            'subtotal' => 240000,
        ]);
        Payment::create([
            'order_id' => $activeOrder->id,
            'payment_method' => 'BCA Merchant',
            'amount' => 240000,
            'verification_status' => Payment::STATUS_VALID,
            'verified_at' => now(),
        ]);

        // 2. Paid order that gets cancelled & refunded via Admin decision (must be excluded)
        $refundedOrder = $this->createOrder($customerB, $period, 285000, Order::STATUS_PAYMENT_VERIFIED);
        OrderDetail::create([
            'order_id' => $refundedOrder->id,
            'product_id' => $refundedPerfume->id,
            'product_name' => $refundedPerfume->name,
            'size_ml' => 60,
            'quantity' => 3,
            'unit_price' => 95000,
            'cost_price' => 50000,
            'subtotal' => 285000,
        ]);
        Payment::create([
            'order_id' => $refundedOrder->id,
            'payment_method' => 'BCA Merchant',
            'amount' => 285000,
            'verification_status' => Payment::STATUS_VALID,
            'verified_at' => now(),
        ]);
        $cancellation = CancellationRequest::create([
            'order_id' => $refundedOrder->id,
            'reason' => 'Meminta refund penuh sebelum pengadaan.',
            'status' => CancellationRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)->post(route('admin.cancellations.decide.post', $cancellation->id), [
            'status' => CancellationRequest::STATUS_APPROVED,
            'refund_amount' => 285000,
            'refund_reference' => 'BCA-REF-EXCL-001',
            'refund_proof' => UploadedFile::fake()->create('refund.jpg', 100, 'image/jpeg'),
            'admin_notes' => 'Dana dikembalikan penuh.',
        ])->assertRedirect(route('admin.cancellations.index'));

        $this->assertSame(Order::STATUS_CANCELLED, $refundedOrder->fresh()->status);

        // Owner Dashboard excludes refunded order from revenue, trends, and top products
        $dashboard = $this->actingAs($owner)->get(route('owner.dashboard'));
        $dashboard->assertOk()
            ->assertViewHas('totalRevenue', fn ($val) => (float) $val === 240000.0)
            ->assertSee('Baccarat Aktif')
            ->assertDontSee('Sauvage Refunded');

        $poTrend = $dashboard->viewData('poTrends')->firstWhere('id', $period->id);
        $this->assertSame(240000.0, (float) $poTrend['revenue']);
        $this->assertSame(1, (int) $poTrend['orders']);
        $this->assertSame(2, (int) $poTrend['bottles']);

        // Owner Recap excludes refunded order from procurement bottles, revenue, cost, verified orders & customers
        $recap = $this->actingAs($owner)->get(route('owner.recap.index', ['po_period_id' => $period->id]));
        $recap->assertOk()
            ->assertViewHas('summary', fn (array $summary) => (float) $summary['total_revenue'] === 240000.0
                && (int) $summary['total_items'] === 2
                && (float) $summary['total_cost'] === 120000.0
                && (int) $summary['verified_orders'] === 1
                && (int) $summary['total_customers'] === 1
                && (int) $summary['cancelled_orders'] === 1);

        // CSV Export also excludes refunded product
        $csvResponse = $this->actingAs($owner)->get(route('owner.recap.export', ['po_period_id' => $period->id]));
        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('Baccarat Aktif', $csv);
        $this->assertStringNotContainsString('Sauvage Refunded', $csv);
    }

    public function test_private_proof_endpoints_preserve_sandbox_csp_and_block_path_traversal(): void
    {
        Storage::fake('local');

        [$customerUser, $customer] = $this->createCustomer();
        $owner = $this->createUser(User::ROLE_OWNER);
        $period = $this->createPo($owner);
        $order = $this->createOrder($customer, $period, 120000);

        $proofPath = UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf')->store('payments', 'local');
        $refundPath = UploadedFile::fake()->create('refund.jpg', 100, 'image/jpeg')->store('refunds', 'local');
        Storage::disk('local')->put('backups/secret.sql.gz', 'sensitive-dump');

        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'BCA Merchant',
            'amount' => 120000,
            'proof_file_path' => $proofPath,
            'verification_status' => Payment::STATUS_PENDING,
        ]);
        $cancellation = CancellationRequest::create([
            'order_id' => $order->id,
            'reason' => 'Pembatalan uji.',
            'status' => CancellationRequest::STATUS_APPROVED,
            'refund_proof_path' => $refundPath,
        ]);

        // Sandbox CSP must NOT be overwritten by SecurityHeaders middleware
        $proofResp = $this->actingAs($customerUser)->get(route('payments.proof', $payment->id));
        $proofResp->assertOk();
        $this->assertStringContainsString('sandbox', (string) $proofResp->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("default-src 'none'", (string) $proofResp->headers->get('Content-Security-Policy'));

        $refundResp = $this->actingAs($customerUser)->get(route('cancellations.refund-proof', $cancellation->id));
        $refundResp->assertOk();
        $this->assertStringContainsString('sandbox', (string) $refundResp->headers->get('Content-Security-Policy'));

        // Disallowed private directory paths (e.g. backups/ or ../) must return 404
        $payment->update(['proof_file_path' => 'backups/secret.sql.gz']);
        $this->actingAs($customerUser)->get(route('payments.proof', $payment->id))->assertNotFound();

        $payment->update(['proof_file_path' => 'payments/../../.env']);
        $this->actingAs($customerUser)->get(route('payments.proof', $payment->id))->assertNotFound();

        $cancellation->update(['refund_proof_path' => 'backups/secret.sql.gz']);
        $this->actingAs($customerUser)->get(route('cancellations.refund-proof', $cancellation->id))->assertNotFound();
    }

    public function test_forgot_password_returns_uniform_response_to_prevent_account_enumeration(): void
    {
        Notification::fake();
        $user = $this->createUser(User::ROLE_CUSTOMER, 'terdaftar@example.test');

        $existing = $this->post(route('password.email'), ['email' => $user->email]);
        $existing->assertRedirect()->assertSessionHas('status')->assertSessionHasNoErrors();
        $existingMessage = session('status');

        $nonExisting = $this->post(route('password.email'), ['email' => 'tidak-ada@example.test']);
        $nonExisting->assertRedirect()->assertSessionHas('status')->assertSessionHasNoErrors();
        $nonExistingMessage = session('status');

        $this->assertSame($existingMessage, $nonExistingMessage);
    }

    public function test_admin_cannot_advance_order_with_pending_cancellation_and_can_reject_stale_cancellation(): void
    {
        [, $customer] = $this->createCustomer();
        $admin = $this->createUser(User::ROLE_ADMIN);
        $owner = $this->createUser(User::ROLE_OWNER);
        $order = $this->createOrder($customer, $this->createPo($owner), 100000, Order::STATUS_PAYMENT_VERIFIED);

        $cancellation = CancellationRequest::create([
            'order_id' => $order->id,
            'reason' => 'Ingin membatalkan pesanan.',
            'status' => CancellationRequest::STATUS_PENDING,
        ]);

        // Blocked from advancing while cancellation is pending
        $this->actingAs($admin)->post(route('admin.orders.status.update', $order->id), [
            'new_status' => Order::STATUS_PROCESSING,
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame(Order::STATUS_PAYMENT_VERIFIED, $order->fresh()->status);

        // Even if order status was already advanced externally, Admin can still reject the stale cancellation
        $order->update(['status' => Order::STATUS_PROCESSING]);

        $this->actingAs($admin)->post(route('admin.cancellations.decide.post', $cancellation->id), [
            'status' => CancellationRequest::STATUS_APPROVED,
        ])->assertRedirect(route('admin.cancellations.show', $cancellation->id))
            ->assertSessionHas('warning');

        $this->actingAs($admin)->post(route('admin.cancellations.decide.post', $cancellation->id), [
            'status' => CancellationRequest::STATUS_REJECTED,
            'admin_notes' => 'Pesanan sudah masuk proses pengadaan.',
        ])->assertRedirect(route('admin.cancellations.index'));

        $this->assertSame(CancellationRequest::STATUS_REJECTED, $cancellation->fresh()->status);
    }

    public function test_rejecting_payment_after_deadline_extends_grace_window_and_logs_payment_rejected(): void
    {
        Storage::fake('local');
        [$customerUser, $customer] = $this->createCustomer();
        $admin = $this->createUser(User::ROLE_ADMIN);
        $owner = $this->createUser(User::ROLE_OWNER);
        $order = $this->createOrder($customer, $this->createPo($owner), 120000);
        $order->update(['payment_deadline_at' => now()->subHours(2)]);

        $path = UploadedFile::fake()->create('blurry.jpg', 100, 'image/jpeg')->store('payments', 'local');
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'BCA Merchant',
            'amount' => 120000,
            'proof_file_path' => $path,
            'uploaded_at' => now()->subHours(3),
            'verification_status' => Payment::STATUS_PENDING,
        ]);
        PaymentAttempt::create([
            'payment_id' => $payment->id,
            'attempt_number' => 1,
            'amount' => 120000,
            'proof_file_path' => $path,
            'uploaded_at' => now()->subHours(3),
            'verification_status' => PaymentAttempt::STATUS_PENDING,
        ]);

        $this->actingAs($admin)->post(route('admin.payments.verify.post', $payment->id), [
            'verification_status' => Payment::STATUS_REJECTED,
            'admin_notes' => 'Foto buram, mohon unggah ulang bukti yang jelas.',
        ])->assertRedirect(route('admin.payments.index'));

        $order->refresh();
        $this->assertFalse($order->paymentDeadlinePassed());
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'payment.rejected',
            'subject_type' => Payment::class,
            'subject_id' => $payment->id,
        ]);

        // Hourly/5-min expiry job must NOT cancel the order during the re-upload grace window
        $this->artisan('orders:cancel-expired')->assertExitCode(0);
        $this->assertSame(Order::STATUS_WAITING_PAYMENT, $order->fresh()->status);

        // Customer can now re-upload a clear proof
        $this->actingAs($customerUser)->post(route('customer.orders.payment.post', $order->id), [
            'amount' => 120000,
            'proof_file' => UploadedFile::fake()->create('clear.jpg', 120, 'image/jpeg'),
        ])->assertRedirect(route('customer.orders.show', $order->id));
    }

    public function test_customer_cannot_upload_payment_while_cancellation_request_is_pending(): void
    {
        Storage::fake('local');
        [$customerUser, $customer] = $this->createCustomer();
        $owner = $this->createUser(User::ROLE_OWNER);
        $order = $this->createOrder($customer, $this->createPo($owner), 120000);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'BCA Merchant',
            'amount' => 120000,
            'verification_status' => Payment::STATUS_PENDING,
        ]);
        CancellationRequest::create([
            'order_id' => $order->id,
            'reason' => 'Ingin batal sebelum bayar.',
            'status' => CancellationRequest::STATUS_PENDING,
        ]);

        $this->actingAs($customerUser)->get(route('customer.orders.payment', $order->id))
            ->assertRedirect(route('customer.orders.show', $order->id))
            ->assertSessionHas('warning');

        $this->actingAs($customerUser)->post(route('customer.orders.payment.post', $order->id), [
            'amount' => 120000,
            'proof_file' => UploadedFile::fake()->create('proof.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('customer.orders.show', $order->id))
            ->assertSessionHas('warning');
    }

    public function test_owner_po_period_and_product_toggle_and_customer_cancellation_record_audit_logs(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER);
        [$customerUser, $customer] = $this->createCustomer();
        $today = now('Asia/Jakarta')->toDateString();
        $nextWeek = now('Asia/Jakarta')->addDays(7)->toDateString();

        $this->actingAs($owner)->post(route('owner.po-periods.store'), [
            'name' => 'PO Audit Batch',
            'start_date' => $today,
            'end_date' => $nextWeek,
            'status' => PoPeriod::STATUS_OPEN,
        ])->assertRedirect(route('owner.po-periods.index'));

        $po = PoPeriod::where('name', 'PO Audit Batch')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['event' => 'po_period.created', 'subject_id' => $po->id]);

        $this->actingAs($owner)->put(route('owner.po-periods.update', $po->id), [
            'name' => 'PO Audit Batch Updated',
            'start_date' => $today,
            'end_date' => $nextWeek,
        ])->assertRedirect(route('owner.po-periods.index'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'po_period.updated', 'subject_id' => $po->id]);

        $this->actingAs($owner)->post(route('owner.po-periods.status.toggle', $po->id))
            ->assertRedirect(route('owner.po-periods.index'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'po_period.toggled', 'subject_id' => $po->id]);

        $product = $this->createProduct('Parfum Audit', 95000);
        $this->actingAs($owner)->post(route('owner.products.toggle', $product->id))
            ->assertRedirect(route('owner.products.index'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'product.toggled', 'subject_id' => $product->id]);

        $order = $this->createOrder($customer, $po, 95000);
        $this->actingAs($customerUser)->post(route('customer.orders.cancellation.post', $order->id), [
            'reason' => 'Salah varian saat memesan.',
        ])->assertRedirect(route('customer.orders.show', $order->id));
        $this->assertDatabaseHas('audit_logs', ['event' => 'cancellation.requested']);
    }

    public function test_owner_product_forms_use_valid_step_and_unescaped_aria_attributes(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER);
        $product = $this->createProduct('Parfum Form Uji', 95000);

        $createResp = $this->actingAs($owner)->get(route('owner.products.create'));
        $createResp->assertOk()
            ->assertDontSee('min="1" step="1000"', false)
            ->assertSee('min="1" max="99999999" step="1"', false);

        $editResp = $this->actingAs($owner)
            ->withSession(['errors' => (new ViewErrorBag)->put('default', new MessageBag(['category' => 'Error kategori', 'description' => 'Error deskripsi']))])
            ->get(route('owner.products.edit', $product->id));

        $editResp->assertOk()
            ->assertDontSee('min="1" step="1000"', false)
            ->assertDontSee('aria-describedby=&quot;', false)
            ->assertSee('aria-describedby="category-error"', false);
    }

    public function test_email_registration_and_login_are_case_insensitive(): void
    {
        $this->post(route('register.post'), [
            'name' => 'Rina Case',
            'email' => 'Rina.Case@Example.TEST',
            'phone_number' => '081234567890',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'rina.case@example.test']);
        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->post(route('login.post'), [
            'email' => 'RINA.CASE@EXAMPLE.TEST',
            'password' => 'StrongPass123',
        ])->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_secure_payment_proofs_migrates_attempts_and_orphaned_public_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        [, $customer] = $this->createCustomer();
        $owner = $this->createUser(User::ROLE_OWNER);
        $order = $this->createOrder($customer, $this->createPo($owner), 120000);

        Storage::disk('public')->put('payments/attempt1.png', 'attempt-1-bytes');
        Storage::disk('local')->put('payments/attempt2.png', 'attempt-2-bytes');
        Storage::disk('public')->put('payments/orphan.png', 'orphan-bytes');

        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'BCA Merchant',
            'amount' => 120000,
            'proof_file_path' => 'payments/attempt2.png',
            'verification_status' => Payment::STATUS_PENDING,
        ]);
        PaymentAttempt::create([
            'payment_id' => $payment->id,
            'attempt_number' => 1,
            'amount' => 120000,
            'proof_file_path' => 'payments/attempt1.png',
            'verification_status' => PaymentAttempt::STATUS_SUPERSEDED,
        ]);

        $this->artisan('payments:secure-proofs --apply')->assertExitCode(0);

        Storage::disk('local')->assertExists('payments/attempt1.png');
        Storage::disk('public')->assertMissing('payments/attempt1.png');
        Storage::disk('local')->assertExists('payments/orphan.png');
        Storage::disk('public')->assertMissing('payments/orphan.png');
    }

    public function test_prune_payment_proofs_only_prunes_old_terminal_orders_and_preserves_active_orders(): void
    {
        Storage::fake('local');
        [, $customer] = $this->createCustomer();
        $owner = $this->createUser(User::ROLE_OWNER);
        $period = $this->createPo($owner);

        // Old completed order (>30 days) -> eligible for pruning
        $completedOrder = $this->createOrder($customer, $period, 120000, Order::STATUS_COMPLETED);
        Storage::disk('local')->put('payments/old-completed.jpg', 'old-bytes');
        $completedPayment = Payment::create([
            'order_id' => $completedOrder->id,
            'payment_method' => 'BCA Merchant',
            'amount' => 120000,
            'proof_file_path' => 'payments/old-completed.jpg',
            'uploaded_at' => now()->subDays(40),
            'verification_status' => Payment::STATUS_VALID,
        ]);
        $completedAttempt = PaymentAttempt::create([
            'payment_id' => $completedPayment->id,
            'attempt_number' => 1,
            'amount' => 120000,
            'proof_file_path' => 'payments/old-completed.jpg',
            'uploaded_at' => now()->subDays(40),
            'verification_status' => PaymentAttempt::STATUS_VALID,
        ]);

        // Old ACTIVE processing order (>30 days) -> MUST NOT be pruned
        $activeOrder = $this->createOrder($customer, $period, 120000, Order::STATUS_PROCESSING);
        Storage::disk('local')->put('payments/old-active.jpg', 'active-bytes');
        $activePayment = Payment::create([
            'order_id' => $activeOrder->id,
            'payment_method' => 'BCA Merchant',
            'amount' => 120000,
            'proof_file_path' => 'payments/old-active.jpg',
            'uploaded_at' => now()->subDays(40),
            'verification_status' => Payment::STATUS_VALID,
        ]);
        PaymentAttempt::create([
            'payment_id' => $activePayment->id,
            'attempt_number' => 1,
            'amount' => 120000,
            'proof_file_path' => 'payments/old-active.jpg',
            'uploaded_at' => now()->subDays(40),
            'verification_status' => PaymentAttempt::STATUS_VALID,
        ]);

        // Dry run deletes nothing
        $this->artisan('payments:prune-proofs --days=30')->assertExitCode(0);
        Storage::disk('local')->assertExists('payments/old-completed.jpg');
        Storage::disk('local')->assertExists('payments/old-active.jpg');

        // Apply prunes only completed order proof, preserves active order proof
        $this->artisan('payments:prune-proofs --days=30 --apply')->assertExitCode(0);
        Storage::disk('local')->assertMissing('payments/old-completed.jpg');
        $this->assertNull($completedAttempt->fresh()->proof_file_path);
        $this->assertNull($completedPayment->fresh()->proof_file_path);

        Storage::disk('local')->assertExists('payments/old-active.jpg');
        $this->assertSame('payments/old-active.jpg', $activePayment->fresh()->proof_file_path);
    }

    public function test_backup_database_rejects_public_directory_and_po_info_blocks_non_https_social_urls(): void
    {
        config(['backup.directory' => public_path('backups')]);
        $this->artisan('database:backup')->assertExitCode(1);

        config(['jastip.social.whatsapp' => 'javascript:alert(1)']);
        config(['jastip.social.instagram' => 'https://instagram.com/uyuyjastip']);

        $this->get(route('po.info'))
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', false)
            ->assertSee('https://instagram.com/uyuyjastip', false);
    }

    public function test_catalog_latest_sort_orders_newest_products_first(): void
    {
        $older = $this->createProduct('Parfum Lama', 80000);
        $newer = $this->createProduct('Parfum Baru', 90000);

        $response = $this->get(route('catalog', ['sort' => 'latest']));
        $response->assertOk();
        $ids = $response->viewData('products')->pluck('id')->all();
        $this->assertSame([$newer->id, $older->id], $ids);
    }

    private function createUser(string $role, ?string $email = null): User
    {
        return User::create([
            'name' => 'Audit User '.$role,
            'email' => $email ?? ($role.'-'.Str::uuid().'@example.test'),
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }

    private function createCustomer(string $name = 'Pelanggan Audit'): array
    {
        $user = $this->createUser(User::ROLE_CUSTOMER);
        $customer = Customer::create([
            'user_id' => $user->id,
            'full_name' => $name,
            'phone_number' => '081234567890',
            'default_address' => 'Jl. Audit No. 1',
            'city' => 'Bandung',
        ]);

        return [$user, $customer];
    }

    private function createPo(User $owner): PoPeriod
    {
        $period = PoPeriod::create([
            'name' => 'PO Audit Aktif',
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'end_date' => now('Asia/Jakarta')->addDays(7)->toDateString(),
            'status' => PoPeriod::STATUS_OPEN,
            'created_by' => $owner->id,
        ]);
        PoPeriod::clearActiveCache();

        return $period;
    }

    private function createProduct(string $name, float $price): Product
    {
        $product = Product::create([
            'name' => $name,
            'brand' => 'In Parfume',
            'category' => 'Amber Floral',
            'size_ml' => 60,
            'price' => $price,
            'is_active' => true,
        ]);
        $product->variants()->create(['size_ml' => 60, 'price' => $price, 'cost_price' => $price * 0.5]);

        return $product;
    }

    private function createOrder(Customer $customer, PoPeriod $period, float $totalAmount, string $status = Order::STATUS_WAITING_PAYMENT): Order
    {
        return Order::create([
            'order_number' => 'UJ-AUD-'.Str::upper(Str::random(8)),
            'customer_id' => $customer->id,
            'po_period_id' => $period->id,
            'total_amount' => $totalAmount,
            'status' => $status,
            'recipient_name' => $customer->full_name,
            'recipient_phone' => $customer->phone_number,
            'shipping_address' => $customer->default_address ?? 'Bandung',
        ]);
    }
}
