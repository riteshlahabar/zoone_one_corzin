<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Support;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\ReviewPromptRepositoryContract;
use App\Support\IstDate;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Whether this visit should be asked "How was your order?".
 *
 * The database holds the rule (ReviewPromptRepository::dueFor). The session
 * only saves asking it again: for the rest of the day once the popup was
 * shown, for ten minutes once nothing was due. A guest costs no query.
 */
final class ReviewPromptGate
{
    /** Never interrupted: buying, paying, booking, signing in, and the screens that already ask or thank. */
    public const QUIET_ROUTES = [
        'customer.cart', 'customer.checkout', 'customer.pay', 'customer.login', 'customer.login.*',
        'customer.book', 'customer.book.*', 'customer.order.confirmation', 'customer.booking.confirmation',
        'customer.table.book', 'customer.account.reviews',
    ];

    private const RECHECK_MINUTES = 10;

    public function __construct(private readonly ReviewPromptRepositoryContract $prompts) {}

    /** Sellers and admins share the session guard; only an active customer is asked. */
    public function customer(): ?User
    {
        $user = Auth::user();

        return $user?->role === UserRole::Customer && $user->canSignIn() ? $user : null;
    }

    public function isDue(): bool
    {
        $customer = $this->customer();

        if ($customer === null || (int) Session::get($this->key($customer), 0) > IstDate::now()->getTimestamp()) {
            return false;
        }

        try {
            if ($this->prompts->dueFor((int) $customer->id) !== null) {
                return true;
            }
        } catch (QueryException $e) {
            // This runs on every page: no popup is better than no page.
            report($e);
        }

        $this->quietUntil($customer, IstDate::now()->addMinutes(self::RECHECK_MINUTES)->getTimestamp());

        return false;
    }

    public function quietToday(User $customer): void
    {
        $this->quietUntil($customer, IstDate::now()->endOfDay()->getTimestamp());
    }

    private function quietUntil(User $customer, int $timestamp): void
    {
        Session::put($this->key($customer), $timestamp);
    }

    private function key(User $customer): string
    {
        return 'review_prompt_quiet_until_'.$customer->id;
    }
}
