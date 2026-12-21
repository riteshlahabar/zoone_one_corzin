<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\ReviewSource;
use App\Exceptions\ReviewBlockedException;
use App\Models\Review;
use App\Models\User;
use App\Support\Review\ReviewChecklistFinder;
use Illuminate\Support\Facades\DB;

/**
 * Files the reviews one form gives for an order or booking: the shop, its
 * products or its service, all or none.
 *
 * The record is loaded for this customer, and the shop and the items are read
 * off it. A key that is not on it is refused; a part reviewed meanwhile is
 * skipped, so a second submit writes nothing twice.
 */
final class RatePurchaseAction
{
    public function __construct(
        private readonly ReviewChecklistFinder $checklists,
        private readonly ReviewWriter $writer,
    ) {}

    /**
     * @param  array<string, array{rating: int, body: string}>  $answers  by ReviewPart key
     * @return list<Review>
     */
    public function handle(User $customer, ReviewSource $source, int $id, array $answers): array
    {
        $checklist = $this->checklists->find($source, $id, (int) $customer->id);
        $known = array_column($checklist?->parts ?? [], null, 'key');

        if ($checklist === null || ! $checklist->finished || array_diff_key($answers, $known) !== []) {
            throw $source === ReviewSource::Order
                ? ReviewBlockedException::notReviewable()
                : ReviewBlockedException::bookingNotReviewable();
        }

        $parts = array_intersect_key($checklist->remaining(), $answers);

        if ($parts === []) {
            throw ReviewBlockedException::everythingReviewed();
        }

        return DB::transaction(fn (): array => array_values(array_map(
            fn (string $key): Review => $this->writer->write($customer, [
                'seller_id' => $checklist->sellerId,
                'item_id' => $parts[$key]->itemId,
                $source->column() => $checklist->id,
            ], $answers[$key]['rating'], $answers[$key]['body'], ReviewBlockedException::everythingReviewed()),
            array_keys($parts),
        )));
    }
}
