<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\ApproveRescheduleAction;
use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\Data\ChosenService;
use App\Actions\Booking\RequestRescheduleAction;
use App\Actions\Catalog\DeleteOwnListingAction;
use App\Booking\BundledService;
use App\Booking\DayTimes;
use App\Booking\ServiceBundle;
use App\Enums\ItemStatus;
use App\Enums\ServiceLocation;
use App\Enums\ServicePriceType;
use App\Exceptions\BookingBlockedException;
use App\Exceptions\DeleteBlockedException;
use App\Models\Booking;
use App\Models\BookingQuestion;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * Which services may be booked together, and the slot they need: the times
 * add up, and the whole of it must be free.
 *
 *   php artisan test --filter=SeveralServicesRulesSmokeTest
 */
final class SeveralServicesRulesSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('several-rules');
        $this->buildSofaCleaning();
    }

    public function test_the_slot_must_have_room_for_all_of_them(): void
    {
        $this->bookTogether([], '13:00');

        // 3 hours end at 12:00; 75 minutes more would run into the 13:00 job.
        $this->assertBlocked(fn () => $this->bookTogether([$this->withSofa($this->large)]), 'slot', DayTimes::TOO_SHORT_FOR_ALL);
        $booking = $this->bookTogether([$this->withSofa()]);

        $this->assertSame([150, 225], [$booking->duration_min_minutes, $booking->duration_max_minutes]);
        $this->assertSame(225, (int) $booking->starts_at->diffInMinutes($booking->ends_at));
        $this->assertBlocked(fn () => $this->bookTogether([]), 'slot', 'just taken');
    }

    public function test_a_new_time_moves_the_whole_booking(): void
    {
        $booking = $this->confirmedTogether();

        $asked = app(RequestRescheduleAction::class)->handle($booking, $this->tomorrowAt('13:00'), 'Personal schedule changed');
        $moved = app(ApproveRescheduleAction::class)->handle($asked);

        $this->assertTrue($this->tomorrowAt('13:00')->addMinutes(225)->equalTo($moved->ends_at));
        $this->assertCount(2, $moved->services);
    }

    public function test_only_this_shops_bookable_services_each_once(): void
    {
        $rival = $this->rivalService();
        $stranger = new ChosenService((int) $rival->id, (int) $rival->packages->first()->id);
        $this->assertBlocked(fn () => $this->bookTogether([$stranger]), 'moreServices', 'can no longer be booked');

        // A package of another service, the same service twice, and the first one again.
        $this->assertBlocked(fn () => $this->bookTogether([new ChosenService((int) $this->sofa->id, (int) $this->deep->id)]), 'moreServices', 'can no longer be booked');
        $this->assertBlocked(fn () => $this->bookTogether([$this->withSofa(), $this->withSofa($this->large)]), 'moreServices', 'already in this booking');
        $this->assertBlocked(fn () => $this->bookTogether([new ChosenService((int) $this->service->id, (int) $this->deep->id)]), 'moreServices', 'already in this booking');
        $this->assertBlocked(fn () => $this->bookTogether(array_fill(0, ServiceBundle::MAX_SERVICES, $this->withSofa())), 'moreServices', 'at most 10');

        $this->sofa->forceFill(['status' => ItemStatus::Draft->value])->save();
        $this->assertBlocked(fn () => $this->bookTogether([$this->withSofa()]), 'moreServices', 'can no longer be booked');
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_every_service_must_be_done_at_the_chosen_place(): void
    {
        $this->sofa->forceFill(['serves_at_provider' => false])->save();

        $this->assertBlocked(fn () => $this->bookTogether([$this->withSofa()], at: ServiceLocation::AtProvider), 'moreServices', 'not done at the provider location');
        $this->assertTrue($this->bookTogether([$this->withSofa()])->hasSeveralServices());
    }

    public function test_a_quotation_service_is_booked_on_its_own(): void
    {
        foreach ([$this->sofa, $this->service] as $quoted) {
            $before = $quoted->price_type;
            $quoted->forceFill(['price_type' => ServicePriceType::Quotation->value])->save();
            $this->assertBlocked(fn () => $this->bookTogether([$this->withSofa()]), 'moreServices', 'priced on quotation');
            $quoted->forceFill(['price_type' => $before])->save();
        }

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_every_service_asks_its_own_questions(): void
    {
        $question = BookingQuestion::query()->create([
            'category_id' => $this->upholstery->id, 'label' => 'Seats', 'options' => ['Two', 'Three'], 'is_required' => true, 'position' => 1,
        ]);
        $sofa = fn (string $answer): ChosenService => new ChosenService((int) $this->sofa->id, (int) $this->small->id, [$question->id => $answer]);

        $this->assertBlocked(fn () => $this->bookTogether([$this->withSofa()]), "moreAnswers.{$this->sofa->id}.{$question->id}", 'Seats');
        $this->assertBlocked(fn () => $this->bookTogether([$sofa('Ninety')]), "moreAnswers.{$this->sofa->id}.{$question->id}", 'listed answers');
        $this->assertSame([['label' => 'Sofa Cleaning: Seats', 'answer' => 'Two']], $this->bookTogether([$sofa('Two')])->answerList());
    }

    public function test_a_service_booked_as_an_extra_cannot_be_deleted(): void
    {
        $this->bookTogether([$this->withSofa()]);

        $this->expectException(DeleteBlockedException::class);
        app(DeleteOwnListingAction::class)->handle($this->sofa->refresh());
    }

    public function test_joined_names_always_fit_their_column(): void
    {
        $service = fn (int $length): BundledService => new BundledService(new Item(['name' => str_repeat('n', $length)]), new Item(['name' => 'Basic']));

        $this->assertSame(150, mb_strlen((new ServiceBundle([$service(150)]))->serviceName()));
        $this->assertSame(str_repeat('n', 60).' + '.str_repeat('n', 60).' + 1 more', (new ServiceBundle([$service(60), $service(60), $service(60)]))->serviceName());
        $long = (new ServiceBundle([$service(150), $service(150)]))->serviceName();
        $this->assertSame(150, mb_strlen($long));
        $this->assertStringEndsWith(' + 1 more', $long);
    }

    private function confirmedTogether(): Booking
    {
        $booking = $this->bookTogether([$this->withSofa()]);

        return app(ConfirmBookingAction::class)->handle($booking);
    }

    private function assertBlocked(callable $attempt, string $field, string $message): void
    {
        try {
            $attempt();
        } catch (BookingBlockedException $e) {
            $this->assertSame($field, $e->field);
            $this->assertStringContainsString($message, $e->getMessage());

            return;
        }

        $this->fail("Expected a refusal: {$message}");
    }
}
