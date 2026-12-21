<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Engagement\SubmitReviewAction;
use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\Review;
use App\Models\ReviewPrompt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Engagement\Livewire\ReviewPopup;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * "How was your order?" (owner, 21-12-2026): once a day after delivery until
 * something is reviewed, and the same form behind "Rate & Review".
 *
 *   php artisan test --filter=ReviewPopupSmokeTest
 */
final class ReviewPopupSmokeTest extends TestCase
{
    use DrivesCustomerOrders, RefreshDatabase;

    private Item $item;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('review-popup');
        $this->item = $this->makePublishedItem('Masala dosa');
        $this->order = $this->deliveredOrder();
    }

    private function deliveredOrder(): Order
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($order);

        return $order->refresh();
    }

    /** A new visit: what the session remembered is gone. */
    private function popup(): Testable
    {
        Session::flush();

        return Livewire::actingAs($this->customer)->test(ReviewPopup::class);
    }

    private function itemKey(): string
    {
        return 'i'.$this->item->id;
    }

    public function test_it_opens_once_a_day_until_something_is_reviewed(): void
    {
        $this->popup()->assertSet('due', true)->call('showDue')->assertSet('open', true)
            ->assertSee('How was your order?')->assertSee($this->order->order_number)
            ->call('later')->assertSet('open', false);

        $this->popup()->assertSet('due', false)->call('showDue')->assertSet('open', false);

        $this->travel(1)->days();
        $this->popup()->assertSet('due', true)->call('showDue')
            ->set('ratings.store', '5')->call('submit')->assertHasNoErrors()->assertSet('open', false)
            ->assertDispatched('purchase-reviewed');

        $this->assertNotNull(ReviewPrompt::query()->sole()->closed_at);
        $this->travel(1)->days();
        $this->popup()->assertSet('due', false);
    }

    public function test_the_newest_order_is_asked_about_and_only_one_a_day(): void
    {
        $newer = $this->deliveredOrder();

        $this->popup()->call('showDue')->assertSee($newer->order_number)->assertDontSee($this->order->order_number)
            ->set('ratings.store', '4')->call('submit')->assertHasNoErrors();
        $this->popup()->assertSet('due', false);

        $this->travel(1)->days();
        $this->popup()->call('showDue')->assertSee($this->order->order_number);
    }

    public function test_an_order_refunded_since_is_skipped_for_good(): void
    {
        $this->order->forceFill(['status' => OrderStatus::Refunded->value])->saveQuietly();

        $this->popup()->call('showDue')->assertSet('open', false);
        $this->assertNotNull(ReviewPrompt::query()->sole()->closed_at);
    }

    public function test_an_order_from_before_the_release_has_the_button_and_no_popup(): void
    {
        ReviewPrompt::query()->delete();

        $this->popup()->assertSet('due', false);
        $this->actingAs($this->customer)->get(route('customer.orders'))->assertOk()->assertSee('Rate & Review');
        $this->get(route('customer.order', ['id' => $this->order->id]))->assertOk()->assertSee('Rate & Review');
        $this->popup()->dispatch('rate-purchase', source: 'order', id: $this->order->id)->assertSet('open', true);
    }

    public function test_pages_and_deliveries_survive_a_table_not_migrated_yet(): void
    {
        Schema::drop('review_prompts');
        Session::flush();

        $this->actingAs($this->customer)->get(route('customer.home'))->assertOk();
        $this->assertSame(OrderStatus::Delivered, $this->deliveredOrder()->status);
    }

    public function test_guests_sellers_and_quiet_pages_are_never_asked(): void
    {
        $this->get('/')->assertOk()->assertDontSeeLivewire(ReviewPopup::class);
        $this->actingAs($this->owner)->get('/')->assertDontSeeLivewire(ReviewPopup::class);
        Livewire::actingAs($this->owner)->test(ReviewPopup::class)->assertSet('due', false)
            ->call('showDue')->assertSet('open', false);

        $this->actingAs($this->customer);
        $this->get('/')->assertOk()->assertSeeLivewire(ReviewPopup::class);
        $this->get(route('customer.cart'))->assertOk()->assertDontSeeLivewire(ReviewPopup::class);
        $this->get(route('customer.account.reviews'))->assertOk()->assertDontSeeLivewire(ReviewPopup::class);
    }

    public function test_an_ordinary_page_asks_one_query_and_then_none_for_a_while(): void
    {
        ReviewPrompt::query()->delete();
        Livewire::actingAs($this->customer);
        $asked = 0;
        DB::listen(function ($query) use (&$asked): void {
            $asked += (int) str_contains($query->sql, 'review_prompts');
        });

        Livewire::test(ReviewPopup::class);
        Livewire::test(ReviewPopup::class);

        $this->assertSame(1, $asked);
    }

    public function test_one_submit_files_the_shop_and_the_product(): void
    {
        $this->popup()->call('showDue')
            ->set('ratings.store', '2')->set('comments.store', 'Late.')
            ->set('ratings.'.$this->itemKey(), '5')
            ->call('submit')->assertHasNoErrors();

        $shop = Review::query()->whereNull('item_id')->sole();
        $product = Review::query()->where('item_id', $this->item->id)->sole();

        $this->assertSame(ReviewStatus::Pending, $shop->status, 'A low shop rating waits for the admin.');
        $this->assertSame('Late.', $shop->body);
        $this->assertSame((int) $this->store->id, (int) $shop->seller_id);
        $this->assertSame(ReviewStatus::Published, $product->status);
        $this->assertSame('', $product->body);
        $this->actingAs($this->customer)->get(route('customer.orders'))->assertDontSee('Rate & Review')->assertSee('Reviewed');
    }

    public function test_what_was_skipped_stays_on_the_button_and_what_was_done_shows_as_done(): void
    {
        app(SubmitReviewAction::class)->handle($this->customer, $this->order->id, $this->item->id, 5, 'Crisp and hot dosa.');

        $this->popup()->assertSet('due', false)
            ->dispatch('rate-purchase', source: 'order', id: $this->order->id)
            ->assertSet('ratings', ['store' => null])->assertSee('Masala dosa')->assertSee('Reviewed');
    }

    public function test_each_mistake_is_told_at_its_field(): void
    {
        $key = $this->itemKey();
        $popup = $this->popup()->call('showDue');

        $popup->call('submit')->assertHasErrors('ratings.store')
            ->assertDispatched('crud-focus-invalid', field: 'ratings.store');
        $popup->set("comments.{$key}", 'No stars yet')->call('submit')
            ->assertHasErrors("ratings.{$key}")->assertDispatched('crud-focus-invalid', field: "ratings.{$key}");

        foreach (['0', '6', '4.5', 'five'] as $wrong) {
            $popup->set("ratings.{$key}", $wrong)->call('submit')->assertHasErrors("ratings.{$key}");
        }

        $popup->set("ratings.{$key}", '4')->set("comments.{$key}", str_repeat('a', 2001))->call('submit')
            ->assertHasErrors("comments.{$key}");
        $this->assertSame(0, Review::query()->count());
    }

    public function test_two_open_forms_write_each_review_once(): void
    {
        $late = $this->popup()->call('showDue')->set('ratings.store', '5');
        $this->popup()->dispatch('rate-purchase', source: 'order', id: $this->order->id)
            ->set('ratings.store', '4')->set('ratings.'.$this->itemKey(), '4')->call('submit')->assertHasNoErrors();

        $late->call('submit')->assertHasErrors('form');
        $this->assertSame(2, Review::query()->count());
        $this->assertSame(4, Review::query()->whereNull('item_id')->sole()->rating);
    }

    public function test_only_the_buyer_of_a_delivered_order_gets_the_form(): void
    {
        $waiting = $this->makePlacedOrder([[$this->item, 1]]);
        $strangers = $this->makeStrangersOrder();
        $strangers->forceFill(['status' => OrderStatus::Delivered->value])->saveQuietly();

        foreach ([['order', $waiting->id], ['order', $strangers->id], ['booking', 1], ['seller', $this->order->id]] as [$source, $id]) {
            $this->popup()->dispatch('rate-purchase', source: $source, id: $id)->assertSet('open', false);
        }
    }

    public function test_a_product_that_was_not_on_the_order_is_never_reviewed(): void
    {
        $other = $this->makePublishedItem('Idli');

        $this->popup()->call('showDue')->set('ratings.i'.$other->id, '1')->call('submit')->assertHasErrors('ratings.store');
        $this->assertSame(0, Review::query()->count());
    }

    public function test_the_order_cannot_be_swapped_from_the_browser(): void
    {
        $popup = $this->popup()->call('showDue');

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $popup->set('subjectId', 999);
    }
}
