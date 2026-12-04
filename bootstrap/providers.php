<?php

use App\Providers\AppServiceProvider;
use App\Repositories\RepositoryServiceProvider;
use Modules\Admin\AdminServiceProvider;
use Modules\Seller\SellerServiceProvider;

return [
    AppServiceProvider::class,
    RepositoryServiceProvider::class,
    AdminServiceProvider::class,
    SellerServiceProvider::class,
];
