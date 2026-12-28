<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Booking\DayTimes;
use App\Booking\ServiceBundler;
use App\Enums\BookingStatus;
use App\Enums\ItemStatus;
use App\Enums\ServicePriceType;
use App\Models\Booking;
use App\Models\BookingQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\BookingCheckout;
use Modules\Customer\Service\Livewire\BookingForm;
use Modules\Customer\Service\Livewire\BookingSlot;
use Modules\Customer\Service\Support\BookingDraft;
use Modules\Seller\Booking\Livewire\BookingDetail as SellerBookingDetail;
use Modules\Seller\Booking\Livewire\BookingQueue;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * Ticking more services on `/book/{id}` and carrying them through the time
 * and review steps, and what the shop sees of the booking.
 *
 *   php artisan test --filter=SeveralServicesScreenSmokeTest
 */
final class SeveralServicesScreenSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('several-screen');
        $this->buildSofaCleaning();
        $this->actingAs($this->customer);
    }

    public function test_ticked_services_go_through_every_step_into_one_booking(): void
    {
        $question = BookingQuestion::query()->create([
            'category_id' => $this->upholstery->id, 'label' => 'Seats', 'options' => ['Two', 'Three'], 'is_required' => true, 'position' => 1,
        ]);
        $answer = "moreAnswers.{$this->sofa->id}.{$question->id}";

        $form = $this->form()->assertSee('Add more services from Smoke Kitchen')->assertSee('Sofa Cleaning')->assertDontSee('in total')
            ->set('moreServices', [(string) $this->sofa->id])
            ->assertSee('2 services')->assertSee('₹1,799.00')->assertSee('2.5–3.8 hours')
            ->assertSee('A visit fee of ₹99.00 is added once for the whole visit.')
            ->set("morePackages.{$this->sofa->id}", $this->large->id)->assertSee('₹2,099.00');
        $form->call('continue')->assertHasErrors($answer)->assertSee('Answer “Seats” for Sofa Cleaning.');
        $form->set($answer, 'Three')->call('continue')->assertHasNoErrors()->assertRedirect(route('customer.book.time', ['id' => $this->service->id]));

        $this->slot('09:00')->assertSee('Price of 2 services')->call('continue')
            ->assertRedirect(route('customer.book.review', ['id' => $this->service->id]));

        $this->review()->assertSee('Sofa Cleaning')->assertSee('Three')->assertSee('Visit fee (charged once)')->assertSee('₹2,198.00')
            ->call('confirm')->assertHasNoErrors();

        $booking = Booking::query()->sole();
        $this->assertSame([219800, 255], [(int) $booking->total_paise, $booking->duration_max_minutes]);
        $this->assertSame([(int) $this->basic->id, (int) $this->large->id], $booking->services->pluck('package_item_id')->map(fn ($id): int => (int) $id)->all());

        foreach (['customer.booking', 'customer.booking.confirmation', 'customer.booking.tracking', 'customer.booking.manage'] as $page) {
            $this->get(route($page, ['id' => $booking->id]))->assertOk()->assertSee('Sofa Cleaning')->assertSee('Large');
        }
    }

    public function test_the_form_opens_again_with_the_ticks(): void
    {
        $this->form()->set('moreServices', [$this->sofa->id])->set("morePackages.{$this->sofa->id}", $this->large->id)->call('continue');

        $this->form()->assertSet('moreServices', [$this->sofa->id])->assertSet("morePackages.{$this->sofa->id}", $this->large->id)
            ->set('moreServices', [])->call('continue');
        $this->assertSame([], app(BookingDraft::class)->others((int) $this->service->id));
    }

    public function test_what_cannot_be_added_says_why(): void
    {
        $rival = $this->rivalService();
        $quoted = $this->addService('Curtain Cleaning', $this->upholstery);
        $quoted->forceFill(['price_type' => ServicePriceType::Quotation->value])->save();
        $this->addPackage($quoted, 'Any', '0', 30, 30);
        $this->sofa->forceFill(['serves_at_provider' => false])->save();

        $form = $this->form()->assertDontSee('Rival Cleaning')->assertSee('Curtain Cleaning')->assertSee(ServiceBundler::QUOTATION_ALONE)
            ->set('moreServices', [$this->sofa->id])->assertHasNoErrors()
            ->set('location', 'at_provider')->assertHasErrors('moreServices')->assertSet('moreServices', [])
            ->assertSee('“Sofa Cleaning” was removed.')->assertSee('not done at the provider location');

        // Ids the page never offered: another shop's service, the quoted one, one that does not exist, and text.
        foreach ([$rival->id, $quoted->id, 999999] as $id) {
            $form->set('moreServices', [$id])->assertHasErrors('moreServices')->assertSet('moreServices', []);
        }
        $form->set('moreServices', ['<b>x</b>', [1]])->assertSet('moreServices', []);
    }

    public function test_a_quotation_service_offers_no_ticks(): void
    {
        $this->service->forceFill(['price_type' => ServicePriceType::Quotation->value])->save();

        $this->form()->assertSee(ServiceBundler::QUOTATION_ALONE)->assertDontSeeHtml('wire:model.live="moreServices"')
            ->set('moreServices', [$this->sofa->id])->assertSet('moreServices', []);
    }

    public function test_a_service_switched_off_midway_stops_the_later_steps(): void
    {
        $this->form()->set('moreServices', [$this->sofa->id])->call('continue');
        $this->slot('09:00')->call('continue');
        $this->sofa->forceFill(['status' => ItemStatus::Draft->value])->save();

        $gone = '“Sofa Cleaning” can no longer be booked together';
        $this->slot('09:00')->assertSee($gone)->call('continue')->assertHasErrors('moreServices')->assertNoRedirect();
        $this->review()->assertSee($gone)->assertSee('Edit your services')->call('confirm')->assertHasErrors('moreServices');
        $this->assertSame(0, Booking::query()->count());

        // Back on the first step it is taken out, and the rest can be booked.
        $this->form()->assertSee('“Sofa Cleaning” was removed.')->assertSet('moreServices', [])->call('continue')->assertHasNoErrors();
        $this->review()->call('confirm')->assertHasNoErrors();
        $this->assertFalse(Booking::query()->sole()->hasSeveralServices());
    }

    public function test_only_times_with_room_for_all_are_offered(): void
    {
        $this->bookTogether([], '13:00');
        $this->form()->set('moreServices', [$this->sofa->id])->set("morePackages.{$this->sofa->id}", $this->large->id)->call('continue');

        $this->slot('09:00')->assertHasErrors('time')->assertSee(DayTimes::TOO_SHORT_FOR_ALL)->assertSet('time', '')
            ->assertDontSeeHtml("pickTime('09:00')")->assertSeeHtml("pickTime('17:00')");
    }

    public function test_the_shop_sees_every_service_and_answers_for_all(): void
    {
        $booking = $this->bookTogether([$this->withSofa()]);
        $this->actingAs($this->owner);

        Livewire::test(BookingQueue::class)->assertSee('Deep Home Cleaning + Sofa Cleaning')->assertSee('Basic + Small');
        Livewire::test(SellerBookingDetail::class, ['id' => $booking->id])
            ->assertSee('Services (2)')->assertSee('1. Deep Home Cleaning · Basic')->assertSee('2. Sofa Cleaning · Small')
            ->assertSee('Visit fee (charged once)')->assertSee('₹1,898.00')
            ->call('move', BookingStatus::Confirmed->value);

        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
    }

    public function test_names_are_escaped(): void
    {
        $this->sofa->forceFill(['name' => 'Sofa <script>alert(1)</script>'])->save();

        $form = $this->form()->set('moreServices', [$this->sofa->id])->assertDontSeeHtml('<script>alert(1)</script>');
        $form->call('continue');
        $this->slot('09:00')->assertDontSeeHtml('<script>alert(1)</script>')->call('continue');
        $this->review()->assertDontSeeHtml('<script>alert(1)</script>');
    }

    private function form(): Testable
    {
        return Livewire::test(BookingForm::class, ['id' => $this->service->id]);
    }

    private function slot(string $time): Testable
    {
        return Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->call('pickDate', $this->tomorrowAt($time)->format('Y-m-d'))->call('pickTime', $time);
    }

    private function review(): Testable
    {
        return Livewire::test(BookingCheckout::class, ['id' => $this->service->id]);
    }
}
