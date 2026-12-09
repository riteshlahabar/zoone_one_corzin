<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use App\Invoice\GstInvoice;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The order's GST invoice as a PDF. Only the customer who placed it: another id is a 404. */
final class OrderInvoiceController
{
    public function __invoke(Request $request, int $id, OrderRepositoryContract $orders, GstInvoice $invoice): Response
    {
        $order = $orders->findForCustomer($id, (int) $request->user()->id);
        abort_if($order === null, 404);

        return $invoice->download($order);
    }
}
