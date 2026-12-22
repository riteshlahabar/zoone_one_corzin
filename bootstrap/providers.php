<?php

use App\Banking\BankingServiceProvider;
use App\Mail\MailServiceProvider;
use App\Payment\PaymentServiceProvider;
use App\Providers\AppServiceProvider;
use App\Repositories\RepositoryServiceProvider;
use App\WhatsApp\WhatsAppServiceProvider;
use Modules\Admin\AdminServiceProvider;
use Modules\Customer\CustomerServiceProvider;
use Modules\Seller\SellerServiceProvider;

return [
    AppServiceProvider::class,
    RepositoryServiceProvider::class,
    PaymentServiceProvider::class,
    MailServiceProvider::class,
    BankingServiceProvider::class,
    WhatsAppServiceProvider::class,
    AdminServiceProvider::class,
    SellerServiceProvider::class,
    CustomerServiceProvider::class,
];
