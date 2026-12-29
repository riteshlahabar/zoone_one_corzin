<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\EmailCodeOutcome;
use App\Enums\EmailOtpPurpose;
use App\Mail\LoginOtpMail;
use App\Models\EmailOtp;
use App\Repositories\Contracts\EmailOtpRepositoryContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Mails a fresh sign-in code to a customer, or to a seller or staff user when
 * the purpose is SellerSignIn.
 *
 * It says what happened (owner's decision 29/12/2026: an unregistered address
 * is told to create an account first). Only Sent creates a code. An address
 * that only another kind of account has reads as NotRegistered, so those
 * accounts stay unseen. Callers must rate-limit every lookup, unknown
 * addresses included, so the answer cannot be harvested in bulk (see
 * ThrottlesOtpLogin and ThrottlesEmailCode).
 *
 * The mail goes after the response, so the screen never waits for the mail
 * server. A send failure is logged, and the person is covered by Resend.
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
    ): EmailCodeOutcome {
        $email = mb_strtolower(trim($email));
        $account = $this->codes->accountFor($email, $purpose);

        if ($account === null) {
            return EmailCodeOutcome::NotRegistered;
        }

        if (! $account->canSignIn()) {
            return EmailCodeOutcome::SwitchedOff;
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
        if (! $isTestAddress) {
            defer(fn () => $this->mail($email, $code), always: true);
        }

        return EmailCodeOutcome::Sent;
    }

    private function mail(string $email, string $code): void
    {
        try {
            Mail::to($email)->send(new LoginOtpMail($code, self::VALID_MINUTES));
        } catch (Throwable $e) {
            // Never rethrown: the response has already gone. Mail settings
            // being unconfigured shows up here, which is why the admin screen
            // has a test button.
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
