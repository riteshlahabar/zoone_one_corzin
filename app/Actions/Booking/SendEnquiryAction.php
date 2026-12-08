<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Exceptions\BookingBlockedException;
use App\Models\Enquiry;
use App\Repositories\Contracts\ServiceRepositoryContract;

/** A signed-in customer asks the provider a question about a public service. */
final class SendEnquiryAction
{
    public const MAX_LENGTH = 1000;

    public function __construct(private readonly ServiceRepositoryContract $services) {}

    public function handle(int $customerId, int $serviceId, ?string $message): Enquiry
    {
        $service = $this->services->findPublicService($serviceId)
            ?? throw new BookingBlockedException('This service is no longer available.', 'message');

        $message = trim((string) $message);

        if ($message === '') {
            throw new BookingBlockedException('Write your question.', 'message');
        }

        return Enquiry::query()->create([
            'customer_id' => $customerId,
            'seller_id' => $service->seller_id,
            'item_id' => $service->id,
            'message' => mb_substr($message, 0, self::MAX_LENGTH),
        ]);
    }
}
