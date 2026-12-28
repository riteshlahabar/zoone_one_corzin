<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Enums\ServiceLocation;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Service\Livewire\BookingCheckout;
use Modules\Customer\Service\Livewire\BookingForm;
use Modules\Customer\Service\Livewire\BookingSlot;
use Modules\Customer\Service\Support\BookingDraft;
use Modules\Customer\Service\Support\ShopPicks;
use Modules\Customer\Store\Livewire\StoreProfile;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * Book Now in the bar of `/stores/{id}`: the booking page opens with the
 * added services ticked. Book Now on a card books that one alone.
 *
 *   php artisan test --filter=BookAddedServicesSmokeTest
 */
final class BookAddedServicesSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('book-added');
        $this->buildSofaCleaning();
    }

    public function test_the_added_services_become_one_booking(): void
    {
        $this->actingAs($this->customer);
        $this->shop([$this->service->id, $this->sofa->id])->assertSeeText('From ₹1,799.00')
            ->call('bookAdded')->assertRedirect($this->bookPage());

        // The same total as in the bar.
        $this->form()->assertSet('moreServices', [$this->sofa->id])->assertHasNoErrors()->assertSee('₹1,799.00')
            ->call('continue')->assertHasNoErrors();
        Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->call('pickDate', $this->tomorrowAt('09:00')->format('Y-m-d'))->call('pickTime', '09:00')->call('continue');
        $this->assertCount(2, $this->picks(), 'Kept until the booking is placed.');
        Livewire::test(BookingCheckout::class, ['id' => $this->service->id])->call('confirm')->assertHasNoErrors();

        $this->assertSame(['Deep Home Cleaning', 'Sofa Cleaning'], Booking::query()->sole()->services->pluck('service_name')->all());
        $this->assertSame([], $this->picks());
        $this->shop()->assertDontSeeHtml('class="addedbar"');
    }

    public function test_a_guest_signs_in_and_finds_them_ticked(): void
    {
        $this->shop([$this->service->id, $this->sofa->id])->call('bookAdded')->assertRedirect($this->bookPage());
        $this->get($this->bookPage())->assertRedirect(route('customer.login'));

        Livewire::test(LoginRegister::class)->set('email', $this->customer->email)->set('password', 'password')
            ->call('signIn')->assertRedirect($this->bookPage());

        $this->form()->assertSet('moreServices', [$this->sofa->id]);
        $this->assertCount(2, $this->picks());
    }

    public function test_an_older_draft_keeps_its_choices_but_not_its_services(): void
    {
        $this->actingAs($this->customer);
        $wash = $this->addService('Window Wash', $this->upholstery);
        $this->addPackage($wash, 'Only', '50', 30, 30);
        $this->form()->set('packageId', $this->deep->id)->set('notes', 'Ring twice')->set('location', 'at_provider')
            ->set('moreServices', [$this->sofa->id, $wash->id])->set("morePackages.{$this->sofa->id}", $this->large->id)->call('continue');

        $this->shop([$this->service->id, $this->sofa->id])->call('bookAdded');
        $this->form()->assertSet('moreServices', [$this->sofa->id])->assertSet("morePackages.{$this->sofa->id}", $this->large->id)
            ->assertSet('packageId', $this->deep->id)->assertSet('notes', 'Ring twice')->assertSet('location', 'at_provider');

        // One alone: nothing is left ticked.
        $this->shop()->call('dropService', $this->sofa->id)->call('bookAdded');
        $this->form()->assertSet('moreServices', []);
    }

    public function test_the_booking_page_opens_at_a_place_that_suits_them_all(): void
    {
        $this->actingAs($this->customer);
        $this->sofa->forceFill(['serves_at_customer' => false])->save();
        app(BookingDraft::class)->merge((int) $this->service->id, ['location' => ServiceLocation::AtCustomer->value]);

        $this->shop([$this->service->id, $this->sofa->id])->call('bookAdded');

        $this->form()->assertHasNoErrors()->assertSet('location', 'at_provider')->assertSet('moreServices', [$this->sofa->id]);
    }

    public function test_book_now_on_a_card_books_that_one_only(): void
    {
        $this->actingAs($this->customer);
        $this->shop([$this->service->id, $this->sofa->id])->call('bookAdded');

        $this->shop()->call('bookOnly', $this->service->id)->assertRedirect(route('customer.services.show', ['id' => $this->service->id]));
        $form = $this->form()->assertSet('moreServices', []);
        $this->assertCount(2, $this->picks(), 'The list on the shop page stays.');

        // This booking was not opened from the list, so ticking here leaves the list alone.
        $form->set('moreServices', [])->set('location', 'at_provider');
        $this->assertCount(2, $this->picks());
    }

    public function test_unticking_on_the_booking_page_shows_on_the_shop_page(): void
    {
        $this->actingAs($this->customer);
        $this->shop([$this->service->id, $this->sofa->id])->call('bookAdded');
        $form = $this->form()->set('moreServices', []);
        $this->shop()->assertSeeText('1 service')->assertSeeText('From ₹1,499.00');

        $form->set('moreServices', [$this->sofa->id]);
        $this->assertSame([$this->service->id, $this->sofa->id], array_keys($this->picks()));

        // Changed on the shop page since: the open booking page no longer writes to it.
        $this->shop()->call('dropService', $this->service->id);
        $form->set('moreServices', []);
        $this->assertSame([$this->sofa->id], array_keys($this->picks()));
    }

    public function test_no_draft_of_another_shop_is_touched_by_an_empty_bar(): void
    {
        $this->actingAs($this->customer);
        $rival = $this->rivalService();
        app(BookingDraft::class)->merge((int) $rival->id, ['notes' => 'Mine']);

        $this->shop()->call('bookAdded')->assertNoRedirect();

        $this->assertSame(['notes' => 'Mine'], app(BookingDraft::class)->get((int) $rival->id));
    }

    /** @param list<int> $add */
    private function shop(array $add = []): Testable
    {
        $page = Livewire::test(StoreProfile::class, ['id' => $this->store->id]);

        foreach ($add as $id) {
            $page->call('addService', $id);
        }

        return $page;
    }

    private function form(): Testable
    {
        return Livewire::test(BookingForm::class, ['id' => $this->service->id]);
    }

    private function bookPage(): string
    {
        return route('customer.book', ['id' => $this->service->id]);
    }

    /** @return array<int, string> */
    private function picks(): array
    {
        return app(ShopPicks::class)->of((int) $this->store->id);
    }
}
