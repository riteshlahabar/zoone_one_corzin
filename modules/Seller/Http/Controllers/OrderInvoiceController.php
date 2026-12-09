<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Controllers;

use App\Invoice\GstInvoice;
use App\Repositories\Contracts\OrderRepositoryContract;
use Modules\Seller\Shell\CurrentStore;
use Symfony\Component\HttpFoundation\Response;

/** The order's GST invoice as a PDF. Only this store's orders: another store's id is a 404. */
final class OrderInvoiceController
{
    public function __invoke(int $id, OrderRepositoryContract $orders, CurrentStore $store, GstInvoice $invoice): Response
    {
        $order = $orders->findForSeller($id, (int) $store->orFail()->id);
        abort_if($order === null, 404);

        return $invoice->download($order);
    }
}
