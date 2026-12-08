<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Exceptions\BookingBlockedException;
use App\Models\BookingQuestion;
use App\Repositories\Contracts\ServiceRepositoryContract;

/**
 * Creates or edits one booking question for a service category: a label
 * and a fixed list of answers, which the booking form shows as a select.
 */
final class SaveBookingQuestionAction
{
    public const MAX_OPTIONS = 12;

    public function __construct(private readonly ServiceRepositoryContract $services) {}

    /** @param list<string> $options */
    public function handle(int $categoryId, string $label, array $options, bool $required, int $position, ?BookingQuestion $question = null): BookingQuestion
    {
        if (! $this->services->serviceCategories()->contains('id', $categoryId)) {
            throw new BookingBlockedException('Choose a category in a Services vertical.', 'categoryId');
        }

        $label = trim($label);
        $options = array_values(array_unique(array_filter(array_map(fn ($o): string => mb_substr(trim((string) $o), 0, 60), $options), fn (string $o): bool => $o !== '')));

        if ($label === '') {
            throw new BookingBlockedException('Enter the question.', 'label');
        }

        if (count($options) < 2 || count($options) > self::MAX_OPTIONS) {
            throw new BookingBlockedException('Give between 2 and '.self::MAX_OPTIONS.' answers, one per line.', 'options');
        }

        $question ??= new BookingQuestion;
        $question->fill([
            'category_id' => $categoryId,
            'label' => mb_substr($label, 0, 80),
            'options' => $options,
            'is_required' => $required,
            'position' => max(0, $position),
        ])->save();

        return $question;
    }
}
