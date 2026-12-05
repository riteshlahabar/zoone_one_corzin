<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\DeliverOrderAction;
use App\Actions\Order\DispatchOrderAction;
use App\Actions\Order\MarkOrderReadyAction;
use App\Actions\Order\StartPreparingOrderAction;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Support\OrderNumber;
use Livewire\Features\SupportTesting\Testable;

/**
 * The customer order screens' own fixture, on top of BuildsAnOrder: a second
 * customer whose order must be unreachable, the seller-side walk that moves an
 * order along, and the download reader every export assertion needs.
 *
 * Shared by CustomerOrdersSmokeTest and CustomerOrderHistorySmokeTest, which
 * are split because one tests four screens and the other tests a list.
 */
trait DrivesCustomerOrders
{
    use BuildsAnOrder;

    /** An order belonging to a different customer entirely. */
    private function makeStrangersOrder(): Order
    {
        $stranger = User::query()->create([
            'name' => 'Someone Else',
            'email' => 'smoke-customer-orders-stranger-'.uniqid().'@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        return Order::query()->create([
            'order_number' => OrderNumber::generate(),
            'customer_id' => $stranger->id,
            'seller_id' => $this->store->id,
            'delivery_type' => $this->store->delivery_type->value,
            'items_total_paise' => 40000,
            'grand_total_paise' => 40000,
        ]);
    }

    /** Each step through its own Action, so the state machine is consulted. */
    private function walkToDispatched(Order $order): void
    {
        app(AcceptOrderAction::class)->handle($order, $this->owner);
        app(StartPreparingOrderAction::class)->handle($order, $this->owner);
        app(MarkOrderReadyAction::class)->handle($order, $this->owner);
        app(DispatchOrderAction::class)->handle($order, $this->owner);
    }

    private function walkToDelivered(Order $order): void
    {
        $this->walkToDispatched($order);

        app(DeliverOrderAction::class)->handle($order, $this->owner);
    }

    /** Livewire hands a streamed download back as a base64 effect. */
    private function csvFrom(Testable $screen): string
    {
        $download = $screen->effects['download'] ?? null;

        $this->assertNotNull($download, 'The export produced no download.');

        return base64_decode((string) $download['content'], true) ?: '';
    }
}
