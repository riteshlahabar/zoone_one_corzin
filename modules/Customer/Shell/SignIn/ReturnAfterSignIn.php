<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Where the storefront sign-in returns to. A button or the account gate names
 * the page with remember(); an ordinary link to /login names nothing, so the
 * sign-in screen reads the page it was opened from in arrive().
 *
 * The newest action wins and drops an older pending purchase or booking.
 * The key is not `url.intended`: the admin login reads that one, on the same
 * session.
 */
final class ReturnAfterSignIn
{
    private const KEY = 'customer.return_after_sign_in';

    /** A redirect reaches the sign-in screen at once; a later visit is a new one. */
    private const REDIRECT_SECONDS = 120;

    private const SIGN_IN_SCREENS = ['customer.login', 'customer.login.code'];

    public function __construct(
        private readonly Session $session,
        private readonly Request $request,
        private readonly PendingPurchase $purchases,
        private readonly PendingWishlistSave $saves,
        private readonly PendingFavouriteStore $stores,
        private readonly PendingBooking $bookings,
    ) {}

    /** Call just before sending a guest to sign in. */
    public function remember(string $url): void
    {
        $this->store($this->page($url), sentAt: now()->getTimestamp());
    }

    /**
     * For a button press, which arrives on Livewire's own URL: the browser
     * names the page, filters and all, in the Referer.
     */
    public function rememberThisPage(string $fallback): void
    {
        $this->remember($this->page($this->referer()) ?? $fallback);
    }

    /** A sign-in screen was opened. */
    public function arrive(): void
    {
        $stored = $this->session->get(self::KEY);
        $referer = $this->referer();

        if ($stored !== null && $stored['sent_at'] !== null) {
            if (now()->getTimestamp() - $stored['sent_at'] <= self::REDIRECT_SECONDS) {
                $this->session->put(self::KEY, ['url' => $stored['url'], 'from' => $referer, 'sent_at' => null]);

                return;
            }
        } elseif ($stored !== null && $this->isSameVisit($stored['from'], $referer)) {
            return;
        }

        // The header link, or /login typed in: any earlier errand is abandoned.
        $this->store($this->page($referer), from: $referer);
    }

    /** The page to go back to, removed as it is read. Null means the home page. */
    public function take(): ?string
    {
        return $this->page($this->session->pull(self::KEY)['url'] ?? null);
    }

    private function store(?string $url, ?string $from = null, ?int $sentAt = null): void
    {
        $this->purchases->forget();
        $this->saves->forget();
        $this->stores->forget();
        $this->bookings->forget();
        $this->session->put(self::KEY, ['url' => $url, 'from' => $from, 'sent_at' => $sentAt]);
    }

    /** Moving between the two sign-in screens, or refreshing one (the browser repeats the Referer). */
    private function isSameVisit(?string $from, ?string $referer): bool
    {
        if ($referer === null) {
            // A browser that sends no Referer: same visit unless a page was opened since.
            return $from === null && $this->page($this->session->previousUrl()) === null;
        }

        return $referer === $from || in_array($this->screen($referer), self::SIGN_IN_SCREENS, true);
    }

    private function referer(): ?string
    {
        return $this->request->headers->get('referer');
    }

    /** The URL rebuilt on this site when it is a storefront page to return to, else null. */
    private function page(?string $url): ?string
    {
        $screen = $this->screen($url);

        return $screen === null || in_array($screen, self::SIGN_IN_SCREENS, true)
            ? null
            : url((string) SameSiteUrl::path((string) $url, url('/')));
    }

    /**
     * The route name of a storefront SCREEN on this site. Screens are the
     * Livewire page routes, so logout, files, pictures, Livewire's own
     * endpoints and both panels never qualify.
     */
    private function screen(?string $url): ?string
    {
        $path = $url === null ? null : SameSiteUrl::path($url, url('/'));

        if ($path === null) {
            return null;
        }

        try {
            $route = Route::getRoutes()->match(Request::create($path));
        } catch (HttpExceptionInterface) {
            return null;
        }

        return isset($route->action['livewire_component']) && str_starts_with((string) $route->getName(), 'customer.')
            ? $route->getName()
            : null;
    }
}
