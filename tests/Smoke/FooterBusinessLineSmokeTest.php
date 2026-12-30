<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Setting\Data\BusinessSettingsData;
use App\Actions\Setting\SaveBusinessSettingsAction;
use App\Enums\UserRole;
use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Have a business? Grow with ..." in the footer's about column and the top strip:
 * one link each to the seller signup. While that signup is closed the footer line
 * is gone and the strip keeps the words without a link.
 *
 *   php artisan test --filter=FooterBusinessLineSmokeTest
 */
final class FooterBusinessLineSmokeTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<string, mixed>  $overrides */
    private function save(array $overrides): void
    {
        app(SaveBusinessSettingsAction::class)->handle(
            BusinessSettingsData::fromArray([...BusinessSetting::DEFAULTS, ...$overrides]));
    }

    /** @return array{0: string, 1: string} the top strip and the footer's about column */
    private function parts(string $url): array
    {
        $html = (string) $this->get($url)->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<div class="announcement">.*?</div>#s', $html, $strip));
        $this->assertSame(1, preg_match('#<footer class="footer">.*?<h4>Explore</h4>#s', $html, $about));

        return [$strip[0], $about[0]];
    }

    private function assertLineShows(string $escapedName): void
    {
        $words = "Have a business? <b>Grow with {$escapedName}</b>";
        $link = '<a class="footer-business" href="'.route('seller.register').'">'.$words.'</a>';

        foreach ([route('customer.home'), route('customer.stores')] as $url) {
            [$strip, $about] = $this->parts($url);

            // The top strip: the same line as a link, the only one there (owner, 30-12-2026).
            $this->assertStringContainsString('<span><a href="'.route('seller.register').'">'.$words.'</a></span>', $strip, $url);
            $this->assertSame(1, substr_count($strip, '<a'), $url);

            // Under the paragraph, above the contact lines, once.
            $this->assertSame(1, substr_count($about, $link), $url);
            $this->assertMatchesRegularExpression(
                '#all in one place\.</p>\s*'.preg_quote($link, '#').'\s*<div class="footer-contact">#', $about, $url);
        }
    }

    public function test_a_guest_and_a_customer_see_the_line_with_the_signup_link(): void
    {
        $this->assertLineShows('ZOONE ONE');

        $this->actingAs(User::query()->create([
            'name' => 'Smoke Customer', 'email' => 'c@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer, 'is_active' => true,
        ]));
        $this->assertLineShows('ZOONE ONE');
        $this->assertAuthenticated();
    }

    public function test_the_name_comes_from_the_business_settings_and_is_escaped(): void
    {
        $this->save(['business_name' => 'Zoone <i>Market</i> & "Co"']);

        $this->assertLineShows('Zoone &lt;i&gt;Market&lt;/i&gt; &amp; &quot;Co&quot;');
    }

    public function test_the_line_is_gone_when_signup_is_off_and_the_strip_stays(): void
    {
        $this->save(['seller_signup_enabled' => false]);

        foreach ([route('customer.home'), route('customer.stores')] as $url) {
            [$strip, $about] = $this->parts($url);

            $this->assertStringContainsString('Have a business? <b>Grow with ZOONE ONE</b>', $strip, $url);
            $this->assertStringNotContainsString('<a', $strip, $url);
            $this->assertStringNotContainsString('Have a business?', $about, $url);
            $this->assertStringNotContainsString(route('seller.register'), $about, $url);
        }
    }
}
