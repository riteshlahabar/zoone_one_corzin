<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\Cart\AddToCartAction;
use App\Enums\ProductType;
use App\Exceptions\TableBookingRefusedException;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\TableBooking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\TableBooking\Livewire\BookTable;
use Tests\TestCase;

/**
 * The seller's "max per order" of a dish ordered with a table: on the +
 * button, on plates from the basket or kept through sign-in, and again when
 * the booking is placed.
 *
 *   php artisan test --filter=TableFoodOrderLimitSmokeTest
 */
final class TableFoodOrderLimitSmokeTest extends TestCase
{
    use HoldsATableAsGuest, PaysForTables, RefreshDatabase, SetsUpARestaurant;

    private const REFUSED = 'You can buy at most 3 of “Paneer Tikka · 1 plate” in one order.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant();
        $this->useSimulatedGateway();
        $this->diner->forceFill(['phone' => '9811122233'])->save();
    }

    public function test_plates_are_added_up_to_the_limit_and_not_past_it(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250, ['max_per_order' => 3]);
        $form = $this->foodForm()->assertSee('Limit 3 per order');

        $this->addPlates($form, $paneer, 2);
        $this->assertFalse($this->plusIsOff($form, $paneer), 'One more still fits.');
        $this->addPlates($form, $paneer, 1);
        $this->assertTrue($this->plusIsOff($form, $paneer));

        $this->addPlates($form, $paneer, 2);
        $form->assertSet('plates', [$paneer->id => 3])->assertSee('₹750.00')
            ->call('book')->assertHasNoErrors();
        $this->assertSame(75000, TableBooking::query()->sole()->total_paise);

        $this->assertFalse($this->plusIsOff($this->foodForm()->set('plates', [$paneer->id => 3])->call('removePlate', $paneer->id), $paneer));
    }

    public function test_an_option_uses_its_dishs_limit_without_a_query_for_each(): void
    {
        $biryani = $this->dish('Biryani', 200, ['max_per_order' => 2, 'product_type' => ProductType::Variable->value]);
        $half = $this->option($biryani, 'Half', 120);
        $full = $this->option($biryani, 'Full', 200, ['max_per_order' => 4]);

        $form = $this->foodForm()->assertSee(['Limit 2 per order', 'Limit 4 per order']);
        $this->addPlates($form, $half, 5);
        $this->addPlates($form, $full, 5);
        $form->assertSet('plates', [$half->id => 2, $full->id => 4]);
        $this->assertTrue($this->plusIsOff($form, $half));

        $form->set('plates', [$half->id => 3])->call('book')->assertHasErrors('dishes')
            ->assertSee('You can buy at most 2 of “Biryani · Half” in one order.');

        $before = $this->queriesOf(fn () => $form->call('$refresh'));
        foreach (['Quarter', 'Family', 'Jumbo'] as $label) {
            $this->option($biryani, $label, 90);
        }
        $this->assertSame($before, $this->queriesOf(fn () => $form->call('$refresh')), 'More options, no more queries.');
    }

    public function test_plates_from_the_basket_are_held_to_the_limit(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $naan = $this->dish('Butter Naan', 60);
        app(AddToCartAction::class)->handle($this->diner, $paneer, 5);
        app(AddToCartAction::class)->handle($this->diner, $naan, 5);
        // The seller set a limit after the dish went in the basket.
        $paneer->forceFill(['max_per_order' => 3])->save();

        $form = Livewire::actingAs($this->diner)->withQueryParams(['food' => 'cart'])
            ->test(BookTable::class, ['id' => $this->store->id])
            ->assertSet('plates', [$paneer->id => 3, $naan->id => 5]);
        $this->assertTrue($this->plusIsOff($form, $paneer));
    }

    public function test_plates_kept_through_sign_in_are_held_to_a_limit_lowered_meanwhile(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250, ['max_per_order' => 5]);
        $this->guestBooks(plates: [$paneer->id => 5]);
        $paneer->forceFill(['max_per_order' => 3])->save();

        $this->signInWithEmail()->assertRedirect($this->formUrl());

        $this->keptForm()->assertSet('plates', [$paneer->id => 3])->assertSee('Limit 3 per order')
            ->call('book')->assertHasNoErrors();
        $this->assertSame(75000, TableBooking::query()->sole()->total_paise);
    }

    public function test_tampered_or_outdated_plates_over_the_limit_book_nothing(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250, ['max_per_order' => 3]);

        $this->foodForm()->set('plates', [$paneer->id => 5])->call('book')
            ->assertHasErrors('dishes')->assertSee(self::REFUSED);

        // A guest is told before signing in.
        auth()->logout();
        Livewire::test(BookTable::class, ['id' => $this->store->id])->set('date', '2026-12-22')->call('pickTime', '19:00')->set('table', (string) $this->tables['T1']->id)
            ->set('order', 'food')->set('plates', [$paneer->id => 4])->call('book')
            ->assertHasErrors('dishes')->assertSee(self::REFUSED)->assertNoRedirect();

        try {
            $this->bookWithFood('2026-12-22 19:00', [$paneer->id => 4]);
            $this->fail('Over the limit.');
        } catch (TableBookingRefusedException $e) {
            $this->assertSame(['dishes', self::REFUSED], [$e->field, $e->getMessage()]);
        }

        $this->assertSame(0, TableBooking::query()->count());
    }

    public function test_a_dish_without_a_limit_stops_at_the_usual_ceiling(): void
    {
        $naan = $this->dish('Butter Naan', 60);
        $form = $this->foodForm()->assertDontSee('per order');

        $this->addPlates($form, $naan, 5);
        $this->assertFalse($this->plusIsOff($form, $naan));

        $form->set('plates', [$naan->id => CartLine::MAX_QUANTITY])->call('addPlate', $naan->id)
            ->assertSet('plates', [$naan->id => CartLine::MAX_QUANTITY])
            ->call('book')->assertHasNoErrors();
        $this->assertSame(CartLine::MAX_QUANTITY * 6000, TableBooking::query()->sole()->total_paise);
    }

    private function foodForm(): Testable
    {
        return Livewire::actingAs($this->diner)->test(BookTable::class, ['id' => $this->store->id])
            ->set('date', '2026-12-22')->call('pickTime', '19:00')->set('table', (string) $this->tables['T1']->id)->set('order', 'food');
    }

    private function addPlates(Testable $form, Item $dish, int $times): void
    {
        foreach (range(1, $times) as $plate) {
            $form->call('addPlate', $dish->id);
        }
    }

    /** Whether the dish's + button is drawn disabled. */
    private function plusIsOff(Testable $form, Item $dish): bool
    {
        $this->assertSame(1, preg_match('/<button[^>]*wire:click="addPlate\('.$dish->id.'\)"[^>]*>/', $form->html(), $button));

        return preg_match('/\sdisabled\b/', $button[0]) === 1;
    }

    /** @param  array<string, mixed>  $change */
    private function option(Item $dish, string $label, int $rupees, array $change = []): Item
    {
        return $this->dish($dish->name, $rupees, [
            'parent_item_id' => $dish->id, 'unit_label' => $label, 'slug' => $dish->slug.'-'.strtolower($label), ...$change,
        ]);
    }

    private function queriesOf(callable $work): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $work();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
