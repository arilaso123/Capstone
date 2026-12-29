<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class Wave2SharedComponentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_x_input_renders_label_hint_error_aria_and_password_toggle(): void
    {
        $bag = new ViewErrorBag;
        $bag->put('default', new MessageBag([
            'password' => ['Kata sandi minimal 8 karakter.'],
        ]));
        view()->share('errors', $bag);

        $html = Blade::render(
            '<x-input variant="editorial" id="reg-pass" name="password" type="password" label="Kata sandi" hint="Gunakan kombinasi huruf dan angka." autocomplete="new-password" required />'
        );

        $this->assertStringContainsString('for="reg-pass"', $html);
        $this->assertStringContainsString('id="reg-pass"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="reg-pass-help reg-pass-error"', $html);
        $this->assertStringContainsString('id="reg-pass-help"', $html);
        $this->assertStringContainsString('id="reg-pass-error"', $html);
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringContainsString('data-password-toggle="reg-pass"', $html);
        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringContainsString('aria-pressed="false"', $html);
        $this->assertStringContainsString('Kata sandi minimal 8 karakter.', $html);
    }

    public function test_x_status_badge_maps_all_verified_statuses_and_unknown_fallback(): void
    {
        $cases = [
            'Dibuka' => 'badge-po-open',
            'Ditutup' => 'badge-po-closed',
            'Aktif' => 'badge-po-open',
            'Nonaktif' => 'badge-po-closed',
            'Terjadwal' => 'badge-status-waiting',
            'Menunggu Pembayaran' => 'badge-status-waiting',
            'Pembayaran Diverifikasi' => 'badge-status-verified',
            'Diproses' => 'badge-status-processing',
            'Barang Dikirim' => 'badge-status-shipped',
            'Dikirim' => 'badge-status-shipped',
            'Selesai' => 'badge-status-completed',
            'Dibatalkan' => 'badge-status-cancelled',
            'Ditolak' => 'badge-status-cancelled',
            'Status Tidak Dikenal' => 'badge-po-closed',
        ];

        foreach ($cases as $status => $expectedClass) {
            $html = Blade::render('<x-status-badge :status="$status" />', ['status' => $status]);
            $this->assertStringContainsString($expectedClass, $html, "Failed semantic mapping for {$status}");
            $this->assertStringContainsString('aria-hidden="true"', $html);
            $this->assertStringContainsString($status, $html);
        }
    }

    public function test_x_proof_status_badge_renders_all_payment_proof_states(): void
    {
        $validHtml = Blade::render('<x-proof-status-badge :status="$status" />', ['status' => Payment::STATUS_VALID]);
        $pendingHtml = Blade::render('<x-proof-status-badge :status="$status" />', ['status' => Payment::STATUS_PENDING]);
        $rejectedHtml = Blade::render('<x-proof-status-badge :status="$status" />', ['status' => Payment::STATUS_REJECTED]);
        $supersededHtml = Blade::render('<x-proof-status-badge :status="$status" />', ['status' => PaymentAttempt::STATUS_SUPERSEDED]);
        $emptyHtml = Blade::render('<x-proof-status-badge :payment="null" />');

        $this->assertStringContainsString('is-valid', $validHtml);
        $this->assertStringContainsString(Payment::STATUS_VALID, $validHtml);
        $this->assertStringContainsString('is-pending', $pendingHtml);
        $this->assertStringContainsString(Payment::STATUS_PENDING, $pendingHtml);
        $this->assertStringContainsString('is-rejected', $rejectedHtml);
        $this->assertStringContainsString(Payment::STATUS_REJECTED, $rejectedHtml);
        $this->assertStringContainsString('is-empty', $supersededHtml);
        $this->assertStringContainsString('customer-proof-status-empty is-empty', $emptyHtml);
        $this->assertStringContainsString('Belum diunggah', $emptyHtml);
    }

    public function test_x_breadcrumb_renders_semantic_nav_ol_aria_current_and_parent_links(): void
    {
        $items = [
            ['label' => 'Beranda', 'url' => '/'],
            ['label' => 'Katalog Parfum', 'url' => '/katalog'],
            ['label' => 'Creed Aventus'],
        ];

        $html = Blade::render('<x-breadcrumb variant="public" :items="$items" />', ['items' => $items]);

        $this->assertStringContainsString('<nav class="product-breadcrumb" aria-label="Jejak navigasi">', $html);
        $this->assertStringContainsString('<ol class="uyuy-breadcrumb-list">', $html);
        $this->assertStringContainsString('<a href="/">Beranda</a>', $html);
        $this->assertStringContainsString('<a href="/katalog">Katalog Parfum</a>', $html);
        $this->assertMatchesRegularExpression('/aria-current="page"\s*>Creed Aventus<\/span>/', $html);
        $this->assertStringNotContainsString('<a href="#">Creed Aventus', $html);
    }

    public function test_x_confirm_modal_renders_accessible_dialog_semantics_across_all_layouts(): void
    {
        $customer = User::where('role', User::ROLE_CUSTOMER)->firstOrFail();
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $owner = User::where('role', User::ROLE_OWNER)->firstOrFail();

        foreach ([
            [$customer, route('customer.dashboard')],
            [$admin, route('admin.dashboard')],
            [$owner, route('owner.dashboard')],
        ] as [$user, $url]) {
            $response = $this->actingAs($user)->get($url)->assertOk();
            $response->assertSee('id="uyuyConfirmModal"', false)
                ->assertSee('role="dialog"', false)
                ->assertSee('aria-modal="true"', false)
                ->assertSee('aria-labelledby="uyuyConfirmModalTitle"', false)
                ->assertSee('aria-describedby="uyuyConfirmModalMessage"', false)
                ->assertSee('data-confirm-cancel', false)
                ->assertSee('data-confirm-accept', false);
        }
    }

    public function test_x_order_timeline_renders_semantic_ol_five_stages_and_cancelled_state(): void
    {
        $activeHtml = Blade::render('<x-order-timeline :status="$status" />', [
            'status' => Order::STATUS_PROCESSING,
        ]);

        $this->assertStringContainsString('<ol class="order-stepper my-4" aria-label="Tahapan status pesanan">', $activeHtml);
        $this->assertStringContainsString('Menunggu Pembayaran', $activeHtml);
        $this->assertStringContainsString('Pembayaran Diverifikasi', $activeHtml);
        $this->assertStringContainsString('Pesanan Diproses', $activeHtml);
        $this->assertStringContainsString('Barang Dikirim', $activeHtml);
        $this->assertStringContainsString('Pesanan Selesai', $activeHtml);
        $this->assertStringContainsString('aria-current="step"', $activeHtml);
        $this->assertStringContainsString('aria-hidden="true"', $activeHtml);

        $cancelledHtml = Blade::render('<x-order-timeline :status="$status" />', [
            'status' => Order::STATUS_CANCELLED,
        ]);

        $this->assertStringContainsString('order-timeline-cancelled', $cancelledHtml);
        $this->assertStringContainsString('Pesanan Dibatalkan', $cancelledHtml);
        $this->assertStringNotContainsString('<h6', $cancelledHtml);
    }

    public function test_x_product_card_uses_single_primary_link_and_explicit_image_dimensions(): void
    {
        $product = Product::with('variants')->firstOrFail();

        $html = Blade::render('<x-product-card :product="$product" />', ['product' => $product]);

        $this->assertSame(1, substr_count($html, '<a '), 'Product card should expose exactly one primary link tab stop');
        $this->assertStringContainsString('class="product-tile-stretched-link"', $html);
        $this->assertStringContainsString(route('product.detail', $product->id), $html);
        $this->assertStringContainsString('width="400"', $html);
        $this->assertStringContainsString('height="400"', $html);
        $this->assertStringContainsString($product->name, $html);
    }

    public function test_x_pagination_uyuy_preserves_query_params_and_has_no_nested_nav(): void
    {
        $response = $this->get(route('catalog', ['sort' => 'price_asc', 'page' => 2]))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('aria-label="Navigasi halaman"', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('sort=price_asc', $html);

        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);
        $this->assertSame(0, $xpath->query('//nav//nav')->length, 'Rendered catalog page must not contain nested <nav> landmarks');
    }

    public function test_global_skip_links_and_indonesian_landmarks_render_across_all_layouts(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $owner = User::where('role', User::ROLE_OWNER)->firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<a href="#main-content" class="skip-link">Lewati ke konten utama</a>', false)
            ->assertSee('id="main-content"', false)
            ->assertSee('aria-label="Navigasi utama"', false)
            ->assertDontSee('aria-label="Toggle navigation"', false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<a href="#main-content" class="skip-link">Lewati ke konten utama</a>', false)
            ->assertSee('id="main-content"', false)
            ->assertSee('aria-label="Navigasi atas Admin"', false)
            ->assertDontSee('aria-label="Toggle navigation"', false);

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('<a href="#main-content" class="skip-link">Lewati ke konten utama</a>', false)
            ->assertSee('id="main-content"', false)
            ->assertSee('aria-label="Navigasi atas Owner"', false)
            ->assertDontSee('aria-label="Toggle navigation"', false);
    }
}
