<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\EmailOtpPurpose;
use App\Mail\LoginOtpMail;
use App\Models\EmailOtp;
use App\Repositories\Contracts\EmailOtpRepositoryContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mails a fresh sign-in code to a customer, or to a seller or staff user when
 * the purpose is SellerSignIn.
 *
 * **It returns nothing, and that is the security property.** An unknown
 * address, another role's address, a deactivated account and a real one all
 * produce the same silence, so the screen can only ever say "if that address
 * has an account, the code is on its way". A method that returned false for
 * "no such account" would hand an attacker a list of every registered
 * address, one request at a time.
 *
 * A send failure is swallowed for the same reason — a visible error on a real
 * address and silence on a fake one is the same oracle wearing a different
 * hat. It is logged, and the customer is covered by the Resend button.
 */
final class RequestEmailOtpAction
{
    /** Long enough to fetch a phone, short enough that a stolen code is stale. */
    public const VALID_MINUTES = 10;

    public function __construct(
        private readonly EmailOtpRepositoryContract $codes,
    ) {}

    public function handle(
        string $email,
        ?string $ip = null,
        EmailOtpPurpose $purpose = EmailOtpPurpose::SignIn,
    ): void {
        $email = mb_strtolower(trim($email));

        if ($this->codes->activeAccountFor($email, $purpose) === null) {
            return;
        }

        // Asking for a new code kills every older one. Without this, each
        // resend would widen the set of digits that still open the account.
        $this->codes->supersede($email, $purpose);

        $isTestAddress = $this->isTestAddress($email);

        // random_int, not rand or mt_rand: this is a credential, so it needs
        // the CSPRNG. Zero-padded, because 004213 is a valid code and a
        // customer typing six characters must not be told six is wrong.
        $code = $isTestAddress
            ? (string) config('login_otp.test_code')
            : str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailOtp::query()->create([
            'email' => $email,
            'purpose' => $purpose,
            // Only the hash is ever stored. See the migration.
            'code_hash' => Hash::make($code),
            'expires_at' => Carbon::now()->addMinutes(self::VALID_MINUTES),
            'requested_ip' => $ip,
        ]);

        // A test address knows its own code, and no mailbox is waiting for it.
        if ($isTestAddress) {
            return;
        }

        try {
            Mail::to($email)->send(new LoginOtpMail($code, self::VALID_MINUTES));
        } catch (Throwable $e) {
            // Never rethrown: the caller must not learn that this address was
            // real enough to attempt a send. Mail settings being unconfigured
            // shows up here, which is why the admin screen has a test button.
            Log::warning('Login code could not be mailed.', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Named test accounts get a standing code instead of a mailed one, so the
     * storefront and the seller panel can be signed into while no SMTP account
     * is configured.
     *
     * Only the code changes. The row is still hashed, still expires, still
     * dies after five wrong guesses and is still consumed on use, so a test
     * address is no weaker than a real one against anything except someone
     * who already knows which addresses are on the list.
     */
    private function isTestAddress(string $email): bool
    {
        return in_array($email, (array) config('login_otp.test_emails', []), true);
    }
}
