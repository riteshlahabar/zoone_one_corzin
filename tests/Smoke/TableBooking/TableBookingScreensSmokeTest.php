<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Enums\BusinessType;
use App\Enums\TableBookingStatus;
use App\Enums\UserRole;
use App\Models\TableBooking;
use App\Models\TableBookingSlot;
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
        $this->setUpRestaurant();
    }

    public function test_a_customer_books_from_the_store_page(): void
    {
        $page = route('customer.table.book', ['id' => $this->store->id]);
        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()->assertSee($page, false);
        // A guest fills the form in; Book asks them to sign in (HeldTableBookingSmokeTest).
        $this->get($page)->assertOk()->assertDontSee('id="contactPhone"', false);

        $this->actingAs($this->diner)->get($page)->assertOk()->assertSeeText(['12:00 PM', '01:30 PM', '10:00 PM']);
        $form = Livewire::test(BookTable::class, ['id' => $this->store->id])
            ->set('contactPhone', '123')->call('book')->assertHasErrors(['time', 'contactPhone'])
            ->set('guests', '')->assertOk()->set('guests', '9')->assertSee('Please call the restaurant')
            ->set('guests', '2')->set('date', '2026-12-22')->call('pickTime', '19:00')
            ->call('book')->assertHasErrors('table')->assertDispatched('crud-focus-invalid', field: 'table')
            ->set('table', (string) $this->tables['T1']->id)
            ->set('contactPhone', '9811122233')->call('book')->assertHasNoErrors();

        $booking = TableBooking::query()->sole();
        $form->assertRedirect(route('customer.table.show', ['id' => $booking->id]));
        $this->get(route('customer.bookings'))->assertOk()->assertSeeText($booking->reference);

        Livewire::test(TableBookingPage::class, ['id' => $booking->id])->call('startChanging')
            ->call('changeTime')->assertHasErrors('time')->call('pickTime', '20:30')->assertSee('08:30 PM to 09:30 PM')->call('changeTime')->assertHasNoErrors()
            ->call('cancel')->assertSee('Cancelled by you');
    }

    public function test_the_button_and_page_are_gone_when_bookings_are_off(): void
    {
        $this->takeBookings(enabled: false);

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

    public function test_the_slot_calendar_names_each_wrong_field(): void
    {
        $screen = Livewire::actingAs($this->owner)->test(TableBookingSetup::class)
            ->assertSet('form.gap', '10')->assertSet('form.length', 60)
            ->assertSee(['Gap between slots', 'minutes', 'Each slot lasts', '12:00 PM – 01:00 PM', '01:10 PM'])
            ->set('form.gap', '')->set('form.tables', '9')->call('create')->assertHasErrors(['form.gap', 'form.tables'])
            ->assertSee('Enter between 1 and 3 tables')
            ->set('form.gap', '200')->call('create')->assertSee('0 to 180')
            ->set('form.gap', '0')->set('form.tables', '1')->set('form.weekly', false)
            ->set('form.from', '2026-12-27')->set('form.to', '2026-12-27')->set('form.from_time', '19:00')->set('form.to_time', '22:00')
            ->set('form.breaks', [])->set('form.length', '90')->call('create')->assertHasNoErrors()
            ->assertSee(['2 slots created.', '07:00 PM – 08:30 PM', '08:30 PM – 10:00 PM', 'This date only'])
            ->call('create')->assertHasErrors('form.from_time')
            ->assertSee('This clashes with the 07:00 PM – 08:30 PM slot on Sunday 27/12/2026.');

        $slot = TableBookingSlot::query()->where('slot_date', '2026-12-27')->orderBy('starts_at')->firstOrFail();
        $screen->call('ask', 'edit', $slot->id)->set('editTables', '5')->call('applyTask')->assertHasErrors('task.tables')
            ->set('editTables', '2')->call('applyTask')->assertHasNoErrors()->assertSee('Slot saved.')
            ->call('addClosedDate')->assertHasErrors('closedOn')
            ->set('closedOn', '2026-12-25')->call('addClosedDate')->assertHasNoErrors()->assertSee('25/12/2026');
        $this->assertSame(2, $slot->refresh()->tables);
    }
}
