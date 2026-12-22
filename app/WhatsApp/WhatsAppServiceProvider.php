<?php

declare(strict_types=1);

namespace App\WhatsApp;

use App\Actions\WhatsApp\SendWhatsAppMessagesNowAction;
use App\Models\BookingEvent;
use App\Models\OrderStatusEvent;
use App\Models\TableBooking;
use App\Repositories\Contracts\PhoneOtpRepositoryContract;
use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\Repositories\PhoneOtpRepository;
use App\Repositories\WhatsAppMessageRepository;
use App\Repositories\WhatsAppMessageSettingRepository;
use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Hooks\BookingEventObserver;
use App\WhatsApp\Hooks\OrderEventObserver;
use App\WhatsApp\Hooks\TableBookingObserver;
use Illuminate\Support\ServiceProvider;

/**
 * WhatsApp's wiring, in one place: the engine client, its repositories, and
 * the hooks on the order and booking event rows and the table booking row.
 * The Actions stay untouched — each already saves one row per change.
 */
final class WhatsAppServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        WhatsAppGateway::class => HttpWhatsAppGateway::class,
        WhatsAppMessageRepositoryContract::class => WhatsAppMessageRepository::class,
        PhoneOtpRepositoryContract::class => PhoneOtpRepository::class,
    ];

    /** @var array<class-string, class-string> */
    public array $singletons = [
        // Memoises the settings table for the request.
        WhatsAppMessageSettingRepositoryContract::class => WhatsAppMessageSettingRepository::class,
    ];

    public function register(): void
    {
        // One per request or job: it remembers what to send after the response.
        $this->app->scoped(SendWhatsAppMessagesNowAction::class);
    }

    public function boot(): void
    {
        OrderStatusEvent::observe(OrderEventObserver::class);
        BookingEvent::observe(BookingEventObserver::class);
        TableBooking::observe(TableBookingObserver::class);
    }
}
