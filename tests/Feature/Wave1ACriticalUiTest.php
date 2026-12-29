<?php

namespace Tests\Feature;

use App\Models\CancellationRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PoPeriod;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class Wave1ACriticalUiTest extends TestCase
{
    use RefreshDatabase;

    private function seedActorsAndOrder(bool $withCancellation = false): array
    {
        $owner = User::create([
            'name' => 'Owner Wave 1A',
            'email' => 'owner.w1a@uyuyjastip.test',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_OWNER,
        ]);
        $admin = User::create([
            'name' => 'Admin Wave 1A',
            'email' => 'admin.w1a@uyuyjastip.test',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_ADMIN,
        ]);
        $customerUser = User::create([
            'name' => 'Pelanggan Wave 1A',
            'email' => 'customer.w1a@uyuyjastip.test',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_CUSTOMER,
        ]);
        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'full_name' => 'Pelanggan Wave 1A',
            'phone_number' => '081234567890',
            'default_address' => 'Jl. Braga No. 1',
            'city' => 'Bandung',
            'postal_code' => '40111',
        ]);
        $po = PoPeriod::create([
            'name' => 'PO Batch Wave 1A',
            'start_date' => now('Asia/Jakarta')->subDay()->toDateString(),
            'end_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
            'status' => PoPeriod::STATUS_OPEN,
            'created_by' => $owner->id,
        ]);
        PoPeriod::clearActiveCache();

        $product = Product::create([
            'name' => 'Baccarat Rouge 540',
            'brand' => 'In Parfume',
            'category' => 'Amber Floral',
            'size_ml' => 60,
            'price' => 125000,
            'is_active' => true,
        ]);
        $product->variants()->create(['size_ml' => 60, 'price' => 125000, 'cost_price' => 74000]);

        $order = Order::create([
            'order_number' => 'UJ-W1A-001',
            'customer_id' => $customer->id,
            'po_period_id' => $po->id,
            'total_amount' => 125000,
            'status' => Order::STATUS_WAITING_PAYMENT,
            'recipient_name' => $customer->full_name,
            'recipient_phone' => $customer->phone_number,
            'shipping_address' => 'Jl. Braga No. 1, Bandung',
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'BCA Merchant',
            'amount' => 125000,
            'proof_file_path' => 'payments/sample-w1a.jpg',
            'uploaded_at' => now(),
            'verification_status' => Payment::STATUS_PENDING,
            'admin_notes' => 'Mohon unggah bukti yang lebih jelas.',
        ]);
        $cancellation = null;
        if ($withCancellation) {
            $cancellation = CancellationRequest::create([
                'order_id' => $order->id,
                'reason' => 'Ingin ganti ukuran ke 100 ml.',
                'status' => CancellationRequest::STATUS_PENDING,
                'admin_notes' => 'Sedang ditinjau tim Admin.',
            ]);
        }

        return compact('owner', 'admin', 'customerUser', 'customer', 'po', 'product', 'order', 'payment', 'cancellation');
    }

    public function test_ux_crit_01_payment_amount_binds_validation_and_hints_cleanly(): void
    {
        $ctx = $this->seedActorsAndOrder();

        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'amount' => 'Nominal transfer harus sesuai total tagihan.',
            'proof_file' => 'Berkas bukti wajib diunggah.',
        ]));

        $response = $this->actingAs($ctx['customerUser'])
            ->withSession(['errors' => $errors])
            ->get(route('customer.orders.payment', $ctx['order']->id))
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="amount-hint amount-error"', false)
            ->assertSee('id="amount-hint"', false)
            ->assertSee('id="amount-error" role="alert"', false)
            ->assertSee('id="proof-file-error" role="alert"', false);

        $this->assertMatchesRegularExpression('/class="customer-payment-amount-box\s+is-invalid-box\s*"/', $response->getContent());
    }

    public function test_ux_crit_02_cart_renders_sync_alert_live_regions_and_confirmed_qty(): void
    {
        $ctx = $this->seedActorsAndOrder();

        $this->actingAs($ctx['customerUser'])
            ->post(route('customer.cart.add'), [
                'product_id' => $ctx['product']->id,
                'size_ml' => 60,
                'quantity' => 2,
            ])
            ->assertRedirect(route('customer.cart'));

        $this->actingAs($ctx['customerUser'])
            ->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('id="cartSyncAlert"', false)
            ->assertSee('id="cartSyncStatus"', false)
            ->assertSee('data-confirmed-qty="2"', false)
            ->assertSee('aria-label="Kurangi jumlah Baccarat Rouge 540 ukuran 60 ml"', false)
            ->assertSee('aria-label="Tambah jumlah Baccarat Rouge 540 ukuran 60 ml"', false)
            ->assertSee('id="navbarCartLink"', false)
            ->assertSee('aria-live="polite" aria-atomic="true"', false);
    }

    public function test_ux_crit_03_customer_profile_binds_validation_aria_and_password_toggles(): void
    {
        $ctx = $this->seedActorsAndOrder();

        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'full_name' => 'Nama lengkap wajib diisi.',
            'phone_number' => 'Nomor WhatsApp tidak valid.',
            'current_password' => 'Kata sandi saat ini salah.',
            'password' => 'Kata sandi baru minimal 8 karakter.',
        ]));

        $this->actingAs($ctx['customerUser'])
            ->withSession(['errors' => $errors])
            ->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee('aria-describedby="full-name-error"', false)
            ->assertSee('aria-describedby="phone-number-help phone-number-error"', false)
            ->assertSee('aria-describedby="current-password-error"', false)
            ->assertSee('aria-describedby="new-password-help new-password-error"', false)
            ->assertSee('id="full-name-error" role="alert"', false)
            ->assertSee('data-password-toggle="current_password"', false)
            ->assertSee('data-password-toggle="new_password"', false)
            ->assertSee('data-password-toggle="password_confirmation"', false);
    }

    public function test_ux_crit_04_admin_payment_verify_uses_button_trigger_and_confirmation(): void
    {
        $ctx = $this->seedActorsAndOrder();

        $this->actingAs($ctx['admin'])
            ->get(route('admin.payments.verify', $ctx['payment']->id))
            ->assertOk()
            ->assertSee('class="admin-proof-preview-trigger"', false)
            ->assertDontSee('class="admin-proof-preview-img"'."\n".'                                    data-bs-toggle="modal"', false)
            ->assertSee('data-confirm="Simpan hasil verifikasi pembayaran ini?', false)
            ->assertSee('aria-describedby="admin-notes-help"', false);
    }

    public function test_admin_cancellation_show_binds_invalid_notes_and_confirmation(): void
    {
        $ctx = $this->seedActorsAndOrder(true);

        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'admin_notes' => 'Catatan wajib diisi.',
        ]));

        $response = $this->actingAs($ctx['admin'])
            ->withSession(['errors' => $errors])
            ->get(route('admin.cancellations.show', $ctx['cancellation']->id))
            ->assertOk()
            ->assertSee('data-confirm="Simpan dan kirim keputusan pembatalan ini?', false)
            ->assertSee('id="admin-notes-error" role="alert"', false);

        $this->assertMatchesRegularExpression('/<textarea[^>]+class="form-control\s+is-invalid\s*"[^>]+id="admin_notes"/', $response->getContent());
    }

    public function test_ux_crit_05_customer_order_show_separates_note_labels_and_uses_dl(): void
    {
        $ctx = $this->seedActorsAndOrder(true);

        $this->actingAs($ctx['customerUser'])
            ->get(route('customer.orders.show', $ctx['order']->id))
            ->assertOk()
            ->assertSee('<strong class="customer-note-label">Catatan Admin</strong>', false)
            ->assertSee('<p class="customer-note-body">Mohon unggah bukti yang lebih jelas.</p>', false)
            ->assertSee('<dl class="customer-cancellation-meta">', false)
            ->assertDontSee('<strong>Catatan Admin</strong>Mohon unggah', false)
            ->assertDontSee('<b>Alasan</b>Ingin ganti', false);
    }
}
