<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Repositories\Contracts\AddressRepositoryContract;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\CommissionRepositoryContract;
use App\Repositories\Contracts\CustomerRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\PaymentRepositoryContract;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use Illuminate\Support\ServiceProvider;

/**
 * Binds every repository interface to its implementation. Nothing outside this
 * file may name a concrete repository class.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    private array $repositories = [
        AddressRepositoryContract::class => AddressRepository::class,
        CartRepositoryContract::class => CartRepository::class,
        CatalogRepositoryContract::class => CatalogRepository::class,
        CommissionRepositoryContract::class => CommissionRepository::class,
        CustomerRepositoryContract::class => CustomerRepository::class,
        ItemRepositoryContract::class => ItemRepository::class,
        OrderRepositoryContract::class => OrderRepository::class,
        PaymentRepositoryContract::class => PaymentRepository::class,
        PayoutRepositoryContract::class => PayoutRepository::class,
        PincodeRepositoryContract::class => PincodeRepository::class,
        ReportRepositoryContract::class => ReportRepository::class,
        ReviewRepositoryContract::class => ReviewRepository::class,
        SellerRepositoryContract::class => SellerRepository::class,
        ServingStoreRepositoryContract::class => ServingStoreRepository::class,
    ];

    public function register(): void
    {
        foreach ($this->repositories as $contract => $implementation) {
            $this->app->singleton($contract, $implementation);
        }
    }

    /** @return list<class-string> */
    public function provides(): array
    {
        return array_keys($this->repositories);
    }
}
