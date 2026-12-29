<?php

namespace Tests\Feature;

use App\Models\PoPeriod;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Wave1B1HotfixVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_defect_01_mobile_sidebars_use_responsive_flex_row_to_column_class(): void
    {
        $owner = User::where('role', User::ROLE_OWNER)->firstOrFail();
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('class="nav flex-row flex-lg-column"', false)
            ->assertDontSee('class="nav flex-column"', false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('class="nav flex-row flex-lg-column"', false)
            ->assertDontSee('class="nav flex-column"', false);
    }

    public function test_defect_04_owner_destructive_and_activation_actions_use_semantic_button_classes(): void
    {
        $owner = User::where('role', User::ROLE_OWNER)->firstOrFail();

        // Ensure at least one inactive product exists on page 1 to assert activation class
        $inactiveProduct = Product::orderBy('id')->firstOrFail();
        $inactiveProduct->update(['is_active' => false]);

        $this->actingAs($owner)
            ->get(route('owner.products.index'))
            ->assertOk()
            ->assertSee('btn-outline-danger', false)
            ->assertSee('btn-outline-success', false);

        $this->actingAs($owner)
            ->get(route('owner.po-periods.index'))
            ->assertOk()
            ->assertSee('btn-outline-danger', false)
            ->assertSee('btn-success', false);

        $openPeriod = PoPeriod::where('status', PoPeriod::STATUS_OPEN)->first();
        if ($openPeriod) {
            $this->actingAs($owner)
                ->get(route('owner.dashboard'))
                ->assertOk()
                ->assertSee('btn-outline-danger', false);
        }
    }

    public function test_defect_02_03_05_07_09_10_css_and_js_hotfix_contracts_are_present(): void
    {
        $baseCss = file_get_contents(resource_path('css/base.css'));
        $componentsCss = file_get_contents(resource_path('css/components.css'));
        $workspaceCss = file_get_contents(resource_path('css/workspace.css'));
        $customerCss = file_get_contents(resource_path('css/customer.css'));
        $printCss = file_get_contents(resource_path('css/print.css'));
        $wordRevealJs = file_get_contents(resource_path('js/animations/wordReveal.js'));

        // DEFECT-05: .table-responsive establishes containing block for .visually-hidden th labels
        $this->assertMatchesRegularExpression('/\.table-responsive\s*\{[^}]*position:\s*relative;/s', $baseCss);

        // DEFECT-02: Explicit .btn:focus-visible rule
        $this->assertStringContainsString('.btn:focus-visible', $componentsCss);
        $this->assertStringContainsString('.btn:focus-visible', $workspaceCss);

        // DEFECT-03 & DEFECT-10: Print invoice table reset & Owner recap filter suppression
        $this->assertStringContainsString('.customer-order-items-table', $printCss);
        $this->assertStringContainsString('.customer-order-panel .table-responsive', $printCss);
        $this->assertStringContainsString('.owner-recap-filter', $printCss);

        // DEFECT-07: Workspace buttons exclude disabled states
        $this->assertStringContainsString('.btn-dark:not(:disabled):not(.disabled)', $workspaceCss);
        $this->assertStringContainsString('.btn-outline-secondary:not(:disabled):not(.disabled)', $workspaceCss);

        // DEFECT-09: No duplicate ::before icon when Bootstrap <i> icon is already present
        $this->assertStringContainsString('.customer-checkout-error:not(:has(> i))::before', $customerCss);

        // DEFECT-06: GSAP wordReveal never reverse-hides headings on upward scroll
        $this->assertStringContainsString("toggleActions: 'play none none none'", $wordRevealJs);
        $this->assertStringContainsString('once: true', $wordRevealJs);
    }
}
