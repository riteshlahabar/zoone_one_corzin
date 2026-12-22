<?php

declare(strict_types=1);

namespace App\WhatsApp;

use App\Models\BookingEvent;
use App\Models\OrderStatusEvent;
use App\Repositories\Contracts\PhoneOtpRepositoryContract;
use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\Repositories\PhoneOtpRepository;
use App\Repositories\WhatsAppMessageRepository;
use App\Repositories\WhatsAppMessageSettingRepository;
use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Hooks\BookingEventObserver;
use App\WhatsApp\Hooks\OrderEventObserver;
use Illuminate\Support\ServiceProvider;

/**
 * WhatsApp's wiring, in one place: the engine client, its repositories, and
 * the two hooks on the order and booking event rows. The order and booking
 * Actions stay untouched — they already write one event row per change.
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

    public function boot(): void
    {
        OrderStatusEvent::observe(OrderEventObserver::class);
        BookingEvent::observe(BookingEventObserver::class);
    }
}
