<?php

declare(strict_types=1);

namespace App\Actions\Refund;

use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Enums\RefundRequestType;
use App\Exceptions\RefundBlockedException;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\RefundRequestLine;
use App\Models\User;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Support\RefundWindow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A customer asking for money back on a delivered order of theirs.
 *
 * The rules live here, not on the screen: the order must be the customer's
 * own and delivered, the refund window must still be open, and no other
 * request of the order may be waiting. A later request covers only products
 * and quantities still open (RefundableProducts); PickRefundLines prices them
 * from the order's snapshot. The optional photo is reduced by PictureStore and
 * stored under a generated name on the private disk, outside the webroot.
 *
 * Checked before the photo is stored, and again under a lock on the order
 * row, so two tabs pressing at once raise one request.
 */
final class RequestRefundAction
{
    /** Accepted photo types. Shared by the screen's rules and this guard. */
    public const PHOTO_MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public const PHOTO_MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    public function __construct(
        private readonly RefundWindow $window,
        private readonly PickRefundLines $pickLines,
        private readonly PictureStore $pictures,
    ) {}

    /**
     * @param  array<int|string, int|string>  $quantities  order line id => qty, at least one
     *
     * @throws RefundBlockedException
     */
    public function handle(
        Order $order,
        User $customer,
        RefundRequestType $type,
        RefundReason $reason,
        array $quantities,
        ?string $note = null,
        ?UploadedFile $photo = null,
    ): RefundRequest {
        if ((int) $order->customer_id !== (int) $customer->getKey() || $order->status !== OrderStatus::Delivered) {
            throw RefundBlockedException::notRequestable();
        }

        if (! $this->window->isOpen($order)) {
            throw RefundBlockedException::windowClosed($this->window->days());
        }

        $this->pickLines->handle($order->load(['lines', 'refundRequests.lines']), $quantities);
        $path = $photo === null ? null : $this->pictures->store($photo, PicturePurpose::ReturnPhoto, 'local', 'refund-photos/'.$order->getKey());

        try {
            return DB::transaction(function () use ($order, $customer, $type, $reason, $quantities, $note, $path): RefundRequest {
                $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());

                if ($locked->status !== OrderStatus::Delivered) {
                    throw RefundBlockedException::notRequestable();
                }

                $lines = $this->pickLines->handle($locked, $quantities);

                $request = new RefundRequest([
                    'order_id' => $order->getKey(),
                    'customer_id' => $customer->getKey(),
                    'seller_id' => $order->seller_id,
                    'request_type' => $type->value,
                    'reason' => $reason->value,
                    'note' => ($note = trim((string) $note)) === '' ? null : mb_substr($note, 0, 1000),
                ]);
                $request->forceFill(['photo_path' => $path])->save();

                foreach ($lines as $line) {
                    (new RefundRequestLine($line + ['refund_request_id' => $request->getKey()]))->save();
                }

                return $request;
            });
        } catch (RefundBlockedException $e) {
            $this->discard($path);

            throw $e;
        }
    }

    private function discard(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}
