<?php

declare(strict_types=1);

namespace Modules\Admin\Http\Controllers;

use App\Invoice\GstInvoice;
use App\Repositories\Contracts\OrderRepositoryContract;
use Symfony\Component\HttpFoundation\Response;

/** Any order's GST invoice as a PDF. The admin panel gate (EnsureAdmin) is what makes that safe. */
final class OrderInvoiceController
{
    public function __invoke(int $id, OrderRepositoryContract $orders, GstInvoice $invoice): Response
    {
        $order = $orders->find($id);
        abort_if($order === null, 404);

        return $invoice->download($order);
    }
}
