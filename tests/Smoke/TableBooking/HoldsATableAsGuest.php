<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Models\TableBooking;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Modules\Customer\Shell\SignIn\PendingBooking;
use Modules\Customer\TableBooking\Livewire\BookTable;

/** A guest fills the table form, presses Book and signs in. Needs SetsUpARestaurant. */
trait HoldsATableAsGuest
{
    /** @param  array<int, int>  $plates  item id => plates; none means table only */
    private function guestBooks(string $date = '2026-12-22', string $time = '19:00', array $plates = [], string $guests = '2'): void
    {
        $before = TableBooking::query()->count();
        $form = Livewire::test(BookTable::class, ['id' => $this->store->id])
            ->assertDontSeeHtml('id="contactPhone"')
            ->set('guests', $guests)->set('date', $date)->call('pickTime', $time)
            ->set('table', (string) $this->tableFor("{$date} {$time}", (int) $guests));

        if ($plates !== []) {
            $form->set('order', 'food');

            foreach ($plates as $itemId => $count) {
                foreach (range(1, $count) as $plate) {
                    $form->call('addPlate', $itemId);
                }
            }
        }

        $form->call('book')->assertHasNoErrors()->assertRedirect(route('customer.login'));

        $this->assertGuest();
        $this->assertTrue(app(PendingBooking::class)->isWaiting());
        $this->assertSame($before, TableBooking::query()->count(), 'Held, not booked.');
    }

    private function signInWithEmail(?string $referer = null): Testable
    {
        return ($referer === null ? Livewire::getFacadeRoot() : Livewire::withHeaders(['Referer' => $referer]))
            ->test(LoginRegister::class)
            ->set('via', 'email')
            ->set('email', $this->diner->email)
            ->set('password', 'password')
            ->call('signIn');
    }

    /** The sign-in screen opened at once and was left open for a while. */
    private function signInWithEmailAfter(int $minutes): Testable
    {
        $screen = Livewire::test(LoginRegister::class)->assertSee('continue with your booking');
        $this->travel($minutes)->minutes();

        return $screen->set('via', 'email')->set('email', $this->diner->email)->set('password', 'password')->call('signIn');
    }

    /** Signs out the way the header does, which empties the session. */
    private function signOut(): void
    {
        $this->post(route('customer.logout'))->assertRedirect(route('customer.home'));
        $this->assertGuest();
    }

    /** The form as it opens after sign-in. */
    private function keptForm(): Testable
    {
        return Livewire::test(BookTable::class, ['id' => $this->store->id]);
    }

    private function formUrl(): string
    {
        return route('customer.table.book', ['id' => $this->store->id]);
    }

    /** @return array{message: string, failed: bool, option: ?int}|null */
    private function notice(): ?array
    {
        return session(ContinueAfterSignIn::NOTICE);
    }
}
