<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Enums\BusinessType;
use App\Enums\TableBookingStatus;
use App\Enums\UserRole;
use App\Models\TableBooking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\TableBooking\Livewire\TableBookingDetail as AdminDetail;
use Modules\Customer\TableBooking\Livewire\BookTable;
use Modules\Customer\TableBooking\Livewire\TableBookingPage;
use Modules\Seller\TableBooking\Livewire\TableBookingDetail as SellerDetail;
use Modules\Seller\TableBooking\Livewire\TableBookingSetup;
use Tests\TestCase;

/**
 * The screens of the three surfaces, who may open them, and their messages.
 *
 *   php artisan test --filter=TableBookingScreensSmokeTest
 */
final class TableBookingScreensSmokeTest extends TestCase
{
    use RefreshDatabase, SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant(auto: false);
    }

    public function test_a_customer_books_from_the_store_page(): void
    {
        $page = route('customer.table.book', ['id' => $this->store->id]);
        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()->assertSee($page, false);
        $this->get($page)->assertRedirect(route('customer.login'));

        $this->actingAs($this->diner)->get($page)->assertOk()->assertSeeText(['12:00 PM', '09:30 PM']);
        $form = Livewire::test(BookTable::class, ['id' => $this->store->id])
            ->set('contactPhone', '123')->call('book')->assertHasErrors(['time', 'contactPhone'])
            ->set('guests', '')->assertOk()->set('guests', '9')->assertSee('Please call the restaurant')
            ->set('guests', '2')->set('date', '2026-12-22')->call('pickTime', '19:00')
            ->set('contactPhone', '9811122233')->call('book')->assertHasNoErrors();

        $booking = TableBooking::query()->sole();
        $form->assertRedirect(route('customer.table.show', ['id' => $booking->id]));
        $this->get(route('customer.bookings'))->assertOk()->assertSeeText($booking->reference);

        Livewire::test(TableBookingPage::class, ['id' => $booking->id])->call('startChanging')
            ->call('changeTime')->assertHasErrors('time')->call('pickTime', '20:00')->call('changeTime')->assertHasNoErrors()
            ->call('cancel')->assertSee('Cancelled by you');
    }

    public function test_the_button_and_page_are_gone_when_bookings_are_off(): void
    {
        $this->confirms(auto: true, enabled: false);

        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()->assertDontSeeText('Book a Table');
        $this->actingAs($this->diner)->get(route('customer.table.book', ['id' => $this->store->id]))->assertNotFound();
    }

    public function test_bookings_belong_to_their_customer_and_store(): void
    {
        $booking = $this->book('2026-12-22 12:00');
        $show = fn (string $name): string => route($name, ['id' => $booking->id]);

        $this->actingAs($this->person('Ravi'))->get($show('customer.table.show'))->assertNotFound();
        $this->actingAs($this->owner)->get($show('seller.table-booking.show'))->assertOk();

        $this->store->category->forceFill(['business_type' => BusinessType::Product->value])->save();
        $this->actingAs($this->owner->fresh())->get($show('seller.table-booking.show'))->assertNotFound();
        $this->get(route('seller.table-booking.setup'))->assertNotFound();
        $this->get(route('seller.table-booking.tables'))->assertNotFound();
    }

    public function test_the_seller_and_the_admin_give_a_reason(): void
    {
        $first = $this->book('2026-12-22 12:00');
        $second = $this->book('2026-12-22 12:00');

        Livewire::actingAs($this->owner)->test(SellerDetail::class, ['id' => $first->id])
            ->call('move', 'rejected')->assertSet('asking', 'rejected')
            ->call('move', 'rejected')->assertHasErrors('reason')
            ->set('reason', 'Kitchen closed')->call('move', 'rejected')->assertHasNoErrors();
        $this->assertSame(TableBookingStatus::Rejected, $first->refresh()->status);

        Livewire::actingAs($this->person('Boss', UserRole::Admin))->test(AdminDetail::class, ['id' => $second->id])
            ->call('cancel')->assertHasErrors('reason')
            ->set('reason', 'Store closed today')->call('cancel')->assertHasNoErrors();
        $this->assertSame(TableBookingStatus::Cancelled, $second->refresh()->status);
    }

    public function test_the_settings_name_each_wrong_timing(): void
    {
        Livewire::actingAs($this->owner)->test(TableBookingSetup::class)
            ->call('addSession', 7)->call('save')->assertHasErrors(['sessions.7.0.opens', 'sessions.7.0.closes'])
            ->set('sessions.7.0.opens', '12:00')->set('sessions.7.0.closes', '12:30')->call('save')->assertHasErrors('sessions.7.0.closes')
            ->set('sessions.7.0.closes', '15:00')->call('save')->assertHasNoErrors()
            ->call('addClosedDate')->assertHasErrors('closedOn')
            ->set('closedOn', '2026-12-25')->call('addClosedDate')->assertHasNoErrors()->assertSee('25/12/2026');
    }
}
