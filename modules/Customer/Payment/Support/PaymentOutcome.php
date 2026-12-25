<?php

declare(strict_types=1);

namespace Modules\Customer\Payment\Support;

use App\Actions\Payment\CancelUnpaidAction;
use App\Booking\BookingPaymentPosition;
use App\Enums\BookingStatus;
use App\Enums\LodgingBookingStatus;
use App\Enums\TableBookingStatus;
use App\Payment\CustomerPayable;
use App\Support\IstDate;

/**
 * Where the customer goes when Razorpay's window is done, and what they are
 * told there: the success page once paid, else the order's or booking's own
 * page, which has the Pay now button.
 */
final readonly class PaymentOutcome
{
    /** @param  array<string, int>  $parameters */
    private function __construct(
        public string $route,
        public array $parameters,
        public string $flashKey,
        public string $message,
    ) {}

    /** The payment was confirmed. */
    public static function paid(CustomerPayable $payable): self
    {
        return match (true) {
            $payable->table !== null => self::tablePaid($payable),
            $payable->lodging !== null => self::lodgingPaid($payable),
            $payable->booking !== null => self::bookingPaid($payable),
            default => self::ordersPaid($payable),
        };
    }

    /**
     * The window was closed without a payment, as far as the browser knows.
     * The webhook may know better, so what is true now decides.
     */
    public static function closed(CustomerPayable $payable): self
    {
        $what = match (true) {
            $payable->orders->isEmpty() => 'booking is',
            $payable->orders->count() === 1 => 'order is',
            default => 'orders are',
        };

        return match (true) {
            $payable->isPending() => self::refused($payable, 'Payment not completed. Tap Pay now by '.self::payBy($payable)." IST, or the {$what} cancelled."),
            $payable->isPaid() => self::paid($payable),
            default => self::refused($payable, "The {$what} not waiting for a payment any more."),
        };
    }

    /** Not paid: the order's or booking's own page, with the reason. */
    public static function refused(CustomerPayable $payable, string $message): self
    {
        [$route, $parameters] = self::details($payable);

        return new self($route, $parameters, 'error', $message);
    }

    public static function detailsUrl(CustomerPayable $payable): string
    {
        return route(...self::details($payable));
    }

    /** @return array{string, array<string, int>} the order or booking itself; My orders when one payment covers several stores */
    private static function details(CustomerPayable $payable): array
    {
        return match (true) {
            $payable->table !== null => ['customer.table.show', ['id' => (int) $payable->table->id]],
            $payable->lodging !== null => ['customer.lodging.show', ['id' => (int) $payable->lodging->id]],
            $payable->booking !== null => ['customer.booking', ['id' => (int) $payable->booking->id]],
            $payable->orders->count() === 1 => ['customer.order', ['id' => (int) $payable->orders->first()->id]],
            default => ['customer.orders', []],
        };
    }

    private static function ordersPaid(CustomerPayable $payable): self
    {
        $cancelled = CancelledBeforePaid::of($payable);

        if ($cancelled !== null) {
            return self::refused($payable, $cancelled->message());
        }

        $count = $payable->orders->count();
        $message = self::sentToStores($count);

        return $count === 1
            ? new self('customer.order.confirmation', ['id' => (int) $payable->orders->first()->id], 'success', $message)
            : new self('customer.orders', [], 'success', $message);
    }

    public static function sentToStores(int $count): string
    {
        return 'Payment received. '.$count.' '.str('order')->plural($count).' sent to the '.str('store')->plural($count).'.';
    }

    private static function bookingPaid(CustomerPayable $payable): self
    {
        return in_array($payable->booking->status, BookingStatus::stopped(), true)
            ? self::refused($payable, 'This booking was cancelled before your payment arrived. '.BookingPaymentPosition::of($payable->booking)->afterCancelling())
            : new self('customer.booking.confirmation', ['id' => (int) $payable->booking->id], 'success', 'Payment received. Your booking has been sent to the provider.');
    }

    private static function tablePaid(CustomerPayable $payable): self
    {
        return match ($payable->table->status) {
            TableBookingStatus::Requested => self::tableDone($payable, 'Payment received. Your booking was sent to the restaurant to accept.'),
            TableBookingStatus::Cancelled => self::refused($payable, 'This booking was cancelled before your payment arrived. The payment is refunded to where it came from.'),
            default => self::tableDone($payable, 'Payment received.'),
        };
    }

    private static function tableDone(CustomerPayable $payable, string $message): self
    {
        return new self('customer.table.show', ['id' => (int) $payable->table->id], 'table_booking_done', $message);
    }

    private static function lodgingPaid(CustomerPayable $payable): self
    {
        return match ($payable->lodging->status) {
            LodgingBookingStatus::Requested => self::lodgingDone($payable, 'Payment received. Your booking was sent to the lodge to accept.'),
            LodgingBookingStatus::Cancelled => self::refused($payable, 'This booking was cancelled before your payment arrived. The payment is refunded to where it came from.'),
            default => self::lodgingDone($payable, 'Payment received.'),
        };
    }

    private static function lodgingDone(CustomerPayable $payable, string $message): self
    {
        return new self('customer.lodging.show', ['id' => (int) $payable->lodging->id], 'lodging_booking_done', $message);
    }

    private static function payBy(CustomerPayable $payable): string
    {
        $placed = $payable->table?->created_at ?? $payable->lodging?->created_at ?? $payable->booking?->created_at ?? $payable->orders->min('created_at');

        return IstDate::dateTime($placed->copy()->addMinutes(CancelUnpaidAction::MINUTES));
    }
}
