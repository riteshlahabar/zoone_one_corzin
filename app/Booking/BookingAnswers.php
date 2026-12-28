<?php

declare(strict_types=1);

namespace App\Booking;

use App\Exceptions\BookingBlockedException;
use App\Models\Item;
use App\Repositories\Contracts\ServiceRepositoryContract;

/**
 * The customer's answers to the booking questions, as they are kept on the
 * booking. Each service asks its own category's questions; with several
 * services every label starts with the service it is about.
 */
final class BookingAnswers
{
    public function __construct(private readonly ServiceRepositoryContract $services) {}

    /**
     * @param  array<int, array<int, string>>  $given  service id => question id => chosen option
     * @return list<array{label: string, answer: string}>
     *
     * @throws BookingBlockedException
     */
    public function clean(ServiceBundle $bundle, array $given): array
    {
        $result = [];

        foreach ($bundle->services as $i => $bundled) {
            $service = $bundled->service;
            $rows = $this->forService($service, $given[(int) $service->id] ?? [], $i === 0 ? 'answers' : "moreAnswers.{$service->id}");

            foreach ($rows as $row) {
                $result[] = $bundle->hasSeveral() ? ['label' => "{$service->name}: {$row['label']}", 'answer' => $row['answer']] : $row;
            }
        }

        return $result;
    }

    /**
     * Keeps only answers to this category's questions, each one of the
     * offered options, and insists on every required one.
     *
     * @param  array<int, string>  $given
     * @param  string  $field  the form field the answers are typed under
     * @return list<array{label: string, answer: string}>
     */
    private function forService(Item $service, array $given, string $field): array
    {
        $result = [];

        foreach ($this->services->questionsForCategory((int) $service->category_id) as $question) {
            $answer = trim((string) ($given[$question->id] ?? ''));

            if ($answer === '') {
                if ($question->is_required) {
                    throw new BookingBlockedException("Answer “{$question->label}”.", "{$field}.{$question->id}");
                }

                continue;
            }

            if (! in_array($answer, $question->optionList(), true)) {
                throw new BookingBlockedException("Pick one of the listed answers for “{$question->label}”.", "{$field}.{$question->id}");
            }

            $result[] = ['label' => $question->label, 'answer' => $answer];
        }

        return $result;
    }
}
