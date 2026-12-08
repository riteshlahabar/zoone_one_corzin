<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Booking\StoredTime;
use App\Exceptions\BookingBlockedException;
use App\Models\Enquiry;

/** The provider answers. A later reply replaces the earlier one. */
final class ReplyToEnquiryAction
{
    public function handle(Enquiry $enquiry, ?string $reply): Enquiry
    {
        $reply = trim((string) $reply);

        if ($reply === '') {
            throw new BookingBlockedException('Write your reply.', 'reply');
        }

        $enquiry->forceFill([
            'reply' => mb_substr($reply, 0, SendEnquiryAction::MAX_LENGTH),
            'replied_at' => StoredTime::now(),
        ])->save();

        return $enquiry->refresh();
    }
}
