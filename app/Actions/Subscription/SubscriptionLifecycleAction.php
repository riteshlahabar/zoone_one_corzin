<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Enums\SubscriptionStatus;
use App\Mail\SubscriptionExpiringMail;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Support\SubscriptionGate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Daily subscription housekeeping (requirements 6.13–6.17):
 *
 * - remind(): one email per store 7 days before its period ends, unless a
 *   later period is already bought;
 * - enforce(): once the grace period after expiry is over, a store whose
 *   revenue model needs a subscription is unpublished. Orders and bookings it
 *   already has stay manageable — nothing else changes.
 */
final class SubscriptionLifecycleAction
{
    public const REMIND_DAYS = 7;

    public function __construct(private readonly SubscriptionGate $gate) {}

    public function remind(): int
    {
        $sent = 0;

        SellerSubscription::query()
            ->with('seller.owner:id,email')
            ->where('status', SubscriptionStatus::Active->value)
            ->whereNull('reminder_sent_at')
            ->where('ends_at', '>', now())
            ->where('ends_at', '<=', now()->addDays(self::REMIND_DAYS))
            ->each(function (SellerSubscription $s) use (&$sent): void {
                $later = SellerSubscription::query()->where('seller_id', $s->seller_id)
                    ->where('status', SubscriptionStatus::Active->value)
                    ->where('starts_at', '>=', $s->ends_at)->exists();

                if ($later) {
                    return;
                }

                $email = $s->seller?->email ?: $s->seller?->owner?->email;

                try {
                    if ($email) {
                        Mail::to($email)->send(new SubscriptionExpiringMail($s, (string) $s->seller->store_name, $this->gate->graceDays()));
                    }

                    $s->forceFill(['reminder_sent_at' => now()])->save();
                    $sent++;
                } catch (Throwable $e) {
                    Log::warning('Subscription reminder not sent; will retry.', ['subscription' => $s->id, 'error' => $e->getMessage()]);
                }
            });

        return $sent;
    }

    public function enforce(): int
    {
        $unpublished = 0;

        Seller::query()->where('is_published', true)->each(function (Seller $store) use (&$unpublished): void {
            if ($this->gate->allowsSelling((int) $store->id)) {
                return;
            }

            DB::transaction(function () use ($store): void {
                $store->forceFill(['is_published' => false])->save();
                app(RecordSellerEventAction::class)->handle((int) $store->id, SellerEvent::StoreUnpublished, null,
                    'Subscription ended and the '.$this->gate->graceDays().'-day grace period is over.');
            });

            $unpublished++;
        });

        return $unpublished;
    }
}
