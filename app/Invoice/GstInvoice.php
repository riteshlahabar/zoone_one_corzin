<?php

declare(strict_types=1);

namespace App\Invoice;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\GstSplit;
use App\Support\GstSupply;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * The customer's invoice for one order, issued in the store's name (the
 * store is the supplier; ZOONE ONE is the marketplace). A GST-registered
 * store issues a Tax Invoice with the GST inside each GST-inclusive line,
 * split CGST + SGST or IGST; a store without a GSTIN issues a Bill of Supply.
 *
 * Callers scope the order to its owner before calling — this class never
 * looks an order up by id.
 */
final class GstInvoice
{
    /** An invoice exists once an order is placed and while it stands. */
    public function isAvailable(Order $order): bool
    {
        return $order->placed_at !== null
            && ! in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Rejected, OrderStatus::Cancelled], true);
    }

    public function download(Order $order): Response
    {
        abort_unless($this->isAvailable($order), 404);

        $order->loadMissing(['lines', 'seller', 'customer', 'refundRequests.lines']);
        $registered = trim((string) $order->seller_gstin) !== '';
        $taxable = (int) $order->lines->sum('taxable_paise');
        $gst = (int) $order->lines->sum('gst_paise');
        [$cgst, $sgst] = GstSplit::halves($gst);

        return Pdf::loadView('invoice.gst', [
            'order' => $order,
            'registered' => $registered,
            'interState' => $order->gst_supply === GstSupply::INTER,
            'taxablePaise' => $taxable,
            'gstPaise' => $gst,
            'cgstPaise' => $cgst,
            'sgstPaise' => $sgst,
            'refund' => $order->refundGiven(),
        ])->setPaper('a4')->download('invoice-'.$order->order_number.'.pdf');
    }
}
