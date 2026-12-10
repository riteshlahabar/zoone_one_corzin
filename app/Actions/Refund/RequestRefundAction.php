<?php

declare(strict_types=1);

namespace App\Actions\Refund;

use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Exceptions\RefundBlockedException;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\User;
use App\Support\RefundWindow;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * A customer asking for money back on a delivered order of theirs.
 *
 * The rules live here, not on the screen: the order must be the customer's
 * own and delivered, the refund window must still be open, and one request
 * per order, ever. The optional photo is re-checked against the real file
 * and stored under a generated name on the private disk, outside the webroot.
 */
final class RequestRefundAction
{
    /** Accepted photo types. Shared by the screen's rules and this guard. */
    public const PHOTO_MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public const PHOTO_MAX_KILOBYTES = 4096;

    public function __construct(private readonly RefundWindow $window) {}

    /** @throws RefundBlockedException */
    public function handle(
        Order $order,
        User $customer,
        RefundReason $reason,
        ?string $note = null,
        ?UploadedFile $photo = null,
    ): RefundRequest {
        if ((int) $order->customer_id !== (int) $customer->getKey() || $order->status !== OrderStatus::Delivered) {
            throw RefundBlockedException::notRequestable();
        }

        if (! $this->window->isOpen($order)) {
            throw RefundBlockedException::windowClosed($this->window->days());
        }

        if ($order->refundRequest()->exists()) {
            throw RefundBlockedException::alreadyRequested();
        }

        $path = $photo === null ? null : $this->storePhoto($order, $photo);

        try {
            return DB::transaction(function () use ($order, $customer, $reason, $note, $path): RefundRequest {
                $request = new RefundRequest([
                    'order_id' => $order->getKey(),
                    'customer_id' => $customer->getKey(),
                    'seller_id' => $order->seller_id,
                    'reason' => $reason->value,
                    'note' => ($note = trim((string) $note)) === '' ? null : mb_substr($note, 0, 1000),
                ]);
                $request->forceFill(['photo_path' => $path])->save();

                return $request;
            });
        } catch (UniqueConstraintViolationException) {
            // Two tabs pressing at once: the unique index on order_id wins.
            $this->discard($path);

            throw RefundBlockedException::alreadyRequested();
        }
    }

    /** Mime and size from the real file, not the browser's headers. */
    private function storePhoto(Order $order, UploadedFile $photo): string
    {
        $extension = strtolower((string) $photo->guessExtension());

        if (! in_array($extension, self::PHOTO_MIMES, true)
            || $photo->getSize() > self::PHOTO_MAX_KILOBYTES * 1024) {
            throw RefundBlockedException::badPhoto();
        }

        $path = $photo->store('refund-photos/'.$order->getKey(), 'local');

        if ($path === false) {
            throw new RuntimeException('The photo could not be stored. Please try again.');
        }

        return $path;
    }

    private function discard(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}
