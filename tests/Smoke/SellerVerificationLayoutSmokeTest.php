<?php

declare(strict_types=1);

namespace Tests\Smoke;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\OpensAStore;
use Tests\TestCase;

/**
 * The verification step and the approval-status page lay out in place: the
 * code box sits inside the registration card (not pinned to the corner), and
 * the status page shows the four-step tracker and what to do next.
 */
final class SellerVerificationLayoutSmokeTest extends TestCase
{
    use OpensAStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAVerticalAndAPincode();
    }

    public function test_the_password_toggle_rule_does_not_catch_the_verification_box(): void
    {
        $css = (string) file_get_contents(public_path('assets/seller-auth/partner.css'));

        // `.show` alone also matched `.notice.show` and `.otpbox.show`, pinning
        // them to the top-right corner with position:absolute.
        $this->assertStringContainsString('.show[data-show]{position:absolute', $css);
        $this->assertDoesNotMatchRegularExpression('/(^|[}\s])\.show\{/', $css);
    }

    public function test_the_verification_step_renders_inside_the_form(): void
    {
        $this->fillTheForm(['otpSent' => false, 'otp' => ''])
            ->call('submit')
            ->assertSeeHtml('class="notice show"')
            ->assertSeeHtml('class="otpbox show"')
            ->assertSeeHtml('class="show" data-show="regPassword"');
    }

    public function test_the_status_page_shows_the_tracker_and_next_steps(): void
    {
        $this->register();

        $this->get(route('seller.status'))->assertOk()
            ->assertSee('data-approval-steps', false)
            ->assertSeeInOrder(['Registered', 'Documents', 'Admin review', 'Approved'])
            ->assertSee('data-step="done"', false)
            ->assertSee('aria-current="step"', false)
            ->assertSee('Pending')
            ->assertSee('href="'.route('seller.kyc').'"', false)
            ->assertSee('action="'.route('seller.logout').'"', false)
            ->assertSee('Log out');
    }
}
