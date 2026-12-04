<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Support\ServiceProvider;

/**
 * Binds every repository interface to its implementation. Nothing outside this
 * file may name a concrete repository class.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    private array $repositories = [
        CatalogRepositoryContract::class => CatalogRepository::class,
        SellerRepositoryContract::class => SellerRepository::class,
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
