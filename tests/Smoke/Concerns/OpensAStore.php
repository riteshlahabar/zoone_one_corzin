<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\BusinessType;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Models\PincodeCentroid;
use App\Support\IstDate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Auth\Livewire\Register;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;

/**
 * The fixture the two registration smoke tests share: the active Product super-category
 * to open a store in, one mapped pincode to put it on, and a filled-in form.
 *
 * BuildsASellerStore writes an approved store straight into the database,
 * which is what the panel tests need. This trait does the opposite — it drives
 * the real screen, because what is under test here is the screen.
 *
 * The throttle is cleared in the fixture rather than per test: the limiter is
 * keyed by IP and every test shares 127.0.0.1, so one test's successful
 * registrations would otherwise count against the next one's.
 */
trait OpensAStore
{
    use FakesWhatsAppEngine;

    private BusinessType $vertical;

    /** The live marketplace category a registration picks. */
    private Category $registrationCategory;

    /** Gives each registration its own mobile: phone is unique per seller. */
    private int $registrations = 0;

    private function seedAVerticalAndAPincode(): void
    {
        RateLimiter::clear('seller-register:127.0.0.1');
        $this->fakeEngine();

        CommissionSlab::query()->create([
            'name' => 'Registration smoke',
            'rate_bps' => 1000,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        $this->vertical = BusinessType::Product;
        $this->registrationCategory = Category::query()->create([
            'business_type' => $this->vertical->value, 'name' => 'Dairy', 'slug' => 'dairy', 'sort_order' => 0, 'is_active' => true,
        ]);

        PincodeCentroid::query()->create([
            'pincode' => '411001',
            'lat' => 18.5204,
            'lng' => 73.8567,
            'city' => 'Pune',
            'state' => 'Maharashtra',
        ]);
    }

    /**
     * One good registration, with only the named fields overridden.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function register(array $overrides = []): void
    {
        $this->fillTheForm($overrides)
            ->call('submit')
            ->assertHasNoErrors();
    }

    /**
     * The form filled in, the code sent on (fake) WhatsApp and typed into the
     * box, ready for the submit that creates the account. 'otpSent' => false
     * stops before sending; 'otp' types that instead of the code sent. A
     * refused form never sends, and its second submit is refused the same way.
     *
     * @param  array<string, mixed>  $overrides
     * @return Testable
     */
    private function fillTheForm(array $overrides = [])
    {
        $send = (bool) ($overrides['otpSent'] ?? true);
        $otp = $overrides['otp'] ?? null;
        unset($overrides['otpSent'], $overrides['otp']);

        // Multiple stores: registration opens the seller account only.
        $fields = array_merge([
            'ownerName' => 'Anil Sharma',
            'email' => 'anil@example.com',
            'phone' => (string) (9876543210 + $this->registrations++),
            'password' => 'opensesame',
            'acceptTerms' => true,
        ], $overrides);

        $component = Livewire::test(Register::class);

        foreach ($fields as $field => $value) {
            $component->set($field, $value);
        }

        if ($send) {
            $component->call('submit')->set('otp', $otp ?? $this->lastCodeSent());
        }

        return $component;
    }

    /** The six digits in the newest WhatsApp the fake engine took, or a dud when none went. */
    private function lastCodeSent(): string
    {
        $last = $this->sentToEngine === [] ? '' : $this->sentToEngine[array_key_last($this->sentToEngine)]['message'];

        return preg_match('/\b(\d{6})\b/', $last, $m) === 1 ? $m[1] : '000000';
    }
}
