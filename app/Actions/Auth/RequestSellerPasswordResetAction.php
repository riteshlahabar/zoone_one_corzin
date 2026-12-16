<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Mail\SellerPasswordResetMail;
use App\Repositories\Contracts\SellerPasswordResetRepositoryContract;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mails a password reset code to a seller who may sign in.
 *
 * Returns nothing, for the reason RequestEmailOtpAction gives: an unknown
 * address, another role's, a deactivated account and a failed send must all
 * look the same to the person asking. Unlike that Action there is no standing
 * code for test accounts: every reset code is random and mailed.
 */
final class RequestSellerPasswordResetAction
{
    public const VALID_MINUTES = 10;

    public function __construct(
        private readonly SellerPasswordResetRepositoryContract $resets,
    ) {}

    public function handle(string $email): void
    {
        $seller = $this->resets->activeSellerFor($email);

        if ($seller === null) {
            return;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = Hash::make($code);

        $this->resets->exclusively(
            $seller,
            fn () => $this->resets->storeCode($seller, $hash, self::VALID_MINUTES),
        );

        try {
            // The stored address, never the typed one.
            Mail::to($seller->email)->send(new SellerPasswordResetMail($code, self::VALID_MINUTES));
        } catch (Throwable $e) {
            Log::warning('Seller password reset code could not be mailed.', [
                'user_id' => $seller->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
