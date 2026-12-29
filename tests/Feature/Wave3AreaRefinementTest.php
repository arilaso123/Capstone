<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Wave3AreaRefinementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_wave_3b_storefront_has_explicit_image_dimensions_and_variant_checkmarks(): void
    {
        $product = Product::with('variants')->firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('width="960" height="600"', false)
            ->assertSee('home-period-card', false);

        $this->get(route('catalog'))
            ->assertOk()
            ->assertSee('catalog-po-status', false);

        $this->get(route('product.detail', $product->id))
            ->assertOk()
            ->assertSee('width="640" height="640"', false)
            ->assertSee('product-size-check', false);

        $this->get(route('po.info'))
            ->assertOk()
            ->assertSee('po-period-panel', false);
    }

    public function test_wave_3c_auth_and_customer_experience_refinements_render_cleanly(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('width="56" height="56"', false)
            ->assertSee('spellcheck="false"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('width="56" height="56"', false)
            ->assertSee('spellcheck="false"', false);

        $customer = User::where('role', User::ROLE_CUSTOMER)->firstOrFail();
        $hasWaiting = Order::whereHas('customer', fn ($q) => $q->where('user_id', $customer->id))
            ->where('status', Order::STATUS_WAITING_PAYMENT)
            ->exists();

        $dash = $this->actingAs($customer)->get(route('customer.dashboard'))->assertOk();
        if ($hasWaiting) {
            $dash->assertSee('customer-payment-attention-banner', false)
                ->assertSee('Selesaikan pembayaran', false);
        }

        $waitingOrder = Order::whereHas('customer', fn ($q) => $q->where('user_id', $customer->id))
            ->where('status', Order::STATUS_WAITING_PAYMENT)
            ->first();
        if ($waitingOrder) {
            $this->actingAs($customer)
                ->get(route('customer.orders.payment', $waitingOrder->id))
                ->assertOk()
                ->assertSee('translate="no">BCA</strong>', false);
        }
    }

    public function test_wave_3d_admin_workspace_breadcrumbs_and_nominal_match_indicator_render(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        foreach ([
            route('admin.orders.index'),
            route('admin.payments.index'),
            route('admin.cancellations.index'),
        ] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('aria-label="Jejak navigasi"', false);
        }

        $payment = Payment::firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.payments.verify', $payment->id))
            ->assertOk()
            ->assertSee('admin-nominal-match-bar', false)
            ->assertSee('admin-payment-status', false);
    }

    public function test_wave_3e_owner_workspace_breadcrumbs_clean_copy_and_variant_cost_separation(): void
    {
        $owner = User::where('role', User::ROLE_OWNER)->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($owner)
            ->get(route('owner.products.index'))
            ->assertOk()
            ->assertSee('aria-label="Jejak navigasi"', false)
            ->assertSee('width="48" height="48"', false)
            ->assertDontSee('(FR-05)');

        $this->actingAs($owner)
            ->get(route('owner.po-periods.index'))
            ->assertOk()
            ->assertSee('aria-label="Jejak navigasi"', false)
            ->assertDontSee('(FR-04)');

        $this->actingAs($owner)
            ->get(route('owner.products.create'))
            ->assertOk()
            ->assertSee('owner-product-variant-head', false)
            ->assertSee('owner-product-cost-group', false);

        $this->actingAs($owner)
            ->get(route('owner.products.edit', $product->id))
            ->assertOk()
            ->assertSee('owner-product-variant-head', false)
            ->assertSee('owner-product-cost-group', false);

        $this->actingAs($owner)
            ->get(route('owner.recap.index'))
            ->assertOk()
            ->assertSee('aria-label="Jejak navigasi"', false)
            ->assertSee('In Parfume Fragrance');

        $this->actingAs($owner)
            ->get(route('owner.customers.index'))
            ->assertOk()
            ->assertSee('aria-label="Jejak navigasi"', false);
    }
}
