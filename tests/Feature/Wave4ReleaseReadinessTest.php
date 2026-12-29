<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Wave4ReleaseReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_topbar_toggler_uses_high_contrast_ivory_icon_and_320px_single_row_rule(): void
    {
        $workspaceCss = file_get_contents(resource_path('css/workspace.css'));
        $responsiveCss = file_get_contents(resource_path('css/responsive.css'));

        $this->assertNotFalse($workspaceCss);
        $this->assertNotFalse($responsiveCss);

        $this->assertStringContainsString('--bs-navbar-toggler-icon-bg', $workspaceCss);
        $this->assertStringContainsString('%23faf9f6', $workspaceCss);
        $this->assertStringNotContainsString('filter: invert(1) brightness(1.85);', $workspaceCss);
        $this->assertStringContainsString('.role-topbar > .container-fluid', $responsiveCss);
        $this->assertStringContainsString('flex-wrap: nowrap;', $responsiveCss);
    }

    public function test_cart_payment_and_verify_images_declare_explicit_dimensions_and_valid_preview_src(): void
    {
        $cartView = file_get_contents(resource_path('views/customer/cart.blade.php'));
        $paymentView = file_get_contents(resource_path('views/customer/orders/payment.blade.php'));
        $verifyView = file_get_contents(resource_path('views/admin/payments/verify.blade.php'));

        $this->assertNotFalse($cartView);
        $this->assertNotFalse($paymentView);
        $this->assertNotFalse($verifyView);

        $this->assertStringContainsString('width="64" height="64"', $cartView);
        $this->assertStringContainsString('id="customerPaymentPreviewImage" src="data:image/gif;base64,', $paymentView);
        $this->assertStringContainsString('width="88" height="88"', $paymentView);
        $this->assertStringContainsString('width="640"', $verifyView);
        $this->assertStringContainsString('height="480"', $verifyView);
        $this->assertStringContainsString('width="960" height="720"', $verifyView);
    }

    public function test_confirm_modal_escape_handler_and_cart_rollback_punctuation_are_wired(): void
    {
        $appJs = file_get_contents(resource_path('js/app.js'));

        $this->assertNotFalse($appJs);
        $this->assertStringContainsString("event.key === 'Escape' && parts.modalEl.classList.contains('show')", $appJs);
        $this->assertStringContainsString('const reason = /[.!?]$/.test(rawReason) ? rawReason : `${rawReason}.`;', $appJs);
        $this->assertStringContainsString('const emptyPreviewPlaceholder = \'data:image/gif;base64,', $appJs);
    }
}
