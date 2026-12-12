<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Seller;
use App\Models\SellerAccountEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\OpensAStore;
use Tests\TestCase;

/**
 * Opening a store: what /seller/register refuses.
 *
 * Apart from SellerRegistrationSmokeTest because the two have different
 * reasons to change — one follows the fields a store is made of, this one
 * follows the rules. Every refusal here asserts that nothing was written as
 * well as that the message landed: a half-created store is worse than a
 * refused one, because the owner can neither use it nor register again.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerRegistrationRefusalsSmokeTest extends TestCase
{
    use OpensAStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAVerticalAndAPincode();
    }

    /**
     * Every required field reports its own message rather than one generic
     * refusal, per docs/rules/validation.md.
     */
    public function test_every_required_field_is_validated_on_its_own(): void
    {
        $this->fillTheForm([
            'storeName' => '',
            'businessType' => null,
            'addressLine' => '',
            'pincode' => '',
            'ownerName' => '',
            'email' => '',
            'phone' => '',
            'password' => '',
            'acceptTerms' => false,
        ])
            ->call('submit')
            ->assertHasErrors([
                'storeName' => 'required',
                'businessType' => 'required',
                'addressLine' => 'required',
                'pincode' => 'required',
                'ownerName' => 'required',
                'email' => 'required',
                'phone' => 'required',
                'password' => 'required',
                'acceptTerms' => 'accepted',
            ]);

        $this->assertNothingWasWritten();
    }

    /**
     * A pincode that is valid by the regex but absent from the dataset is
     * refused on the pincode field. Storing it at 0,0 instead would be a store
     * serviceable to nobody that looks perfectly fine in the database.
     */
    public function test_an_unmapped_pincode_is_refused(): void
    {
        $this->fillTheForm(['pincode' => '999999'])
            ->call('submit')
            ->assertHasErrors('pincode');

        $this->assertNothingWasWritten();
        $this->assertSame(0, SellerAccountEvent::query()->count());
    }

    /** A type whose only category was switched off is not offered, and is refused if posted anyway. */
    public function test_a_type_without_a_live_category_is_refused(): void
    {
        $this->registrationCategory->update(['is_active' => false]);

        $this->fillTheForm()
            ->call('submit')
            ->assertHasErrors('businessType');

        $this->assertNothingWasWritten();
    }

    /** A mobile number that is not ten digits starting 6-9 is refused. */
    public function test_a_malformed_phone_is_refused(): void
    {
        $this->fillTheForm(['phone' => '12345'])
            ->call('submit')
            ->assertHasErrors(['phone' => 'regex']);

        $this->assertNothingWasWritten();
    }

    /** The Partner Terms box must be ticked. */
    public function test_unaccepted_terms_are_refused(): void
    {
        $this->fillTheForm(['acceptTerms' => false])
            ->call('submit')
            ->assertHasErrors(['acceptTerms' => 'accepted']);

        $this->assertNothingWasWritten();
    }

    /** A password under eight characters is refused. */
    public function test_a_short_password_is_refused(): void
    {
        $this->fillTheForm(['password' => 'short'])
            ->call('submit')
            ->assertHasErrors(['password' => 'min']);

        $this->assertNothingWasWritten();
    }

    /** An address already in use is refused rather than taken over. */
    public function test_a_duplicate_email_is_refused(): void
    {
        $this->register(['email' => 'taken@zooneone.test']);

        $this->fillTheForm(['email' => 'taken@zooneone.test', 'storeName' => 'Second Try'])
            ->call('submit')
            ->assertHasErrors(['email' => 'unique']);

        $this->assertSame(1, User::query()->where('email', 'taken@zooneone.test')->count());
        $this->assertSame(1, Seller::query()->count());
    }

    /**
     * The signup is rate limited. Keyed by IP alone, because an attacker
     * varies the email by definition — an email-keyed limit on a signup would
     * reset on every attempt and limit nothing.
     */
    public function test_the_signup_is_rate_limited_per_ip(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->register(['email' => "store{$i}@zooneone.test"]);
        }

        $this->fillTheForm(['email' => 'sixth@zooneone.test'])
            ->call('submit')
            ->assertHasErrors('email');

        $this->assertSame(5, Seller::query()->count());
    }

    /** Neither half of the pair survives a refusal. */
    private function assertNothingWasWritten(): void
    {
        $this->assertSame(0, Seller::query()->count());
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }
}
