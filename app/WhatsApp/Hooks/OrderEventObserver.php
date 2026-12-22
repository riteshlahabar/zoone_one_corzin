<?php

declare(strict_types=1);

namespace App\WhatsApp\Hooks;

use App\Models\OrderStatusEvent;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Queues the WhatsApp messages for each order status change. A failure here
 * is logged (ids only, no personal data) and swallowed: a message must never
 * stop an order from moving.
 */
final class OrderEventObserver
{
    public function __construct(private readonly OrderMessages $messages) {}

    public function created(OrderStatusEvent $event): void
    {
        try {
            $this->messages->forEvent($event);
        } catch (Throwable $e) {
            Log::warning('WhatsApp message for an order could not be queued.', [
                'order_status_event_id' => $event->id,
                'error' => $e::class,
            ]);
        }
    }
}
