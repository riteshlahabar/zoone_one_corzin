<?php

use App\Payment\PaymentServiceProvider;
use App\Providers\AppServiceProvider;
use App\Repositories\RepositoryServiceProvider;
use Modules\Admin\AdminServiceProvider;
use Modules\Customer\CustomerServiceProvider;
use Modules\Seller\SellerServiceProvider;

return [
    AppServiceProvider::class,
    RepositoryServiceProvider::class,
    PaymentServiceProvider::class,
    AdminServiceProvider::class,
    SellerServiceProvider::class,
    CustomerServiceProvider::class,
];
