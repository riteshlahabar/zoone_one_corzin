<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Booking\SaveServicePackageAction;
use App\Livewire\Crud\Config\Field;
use Closure;
use Illuminate\Validation\Rule;

/**
 * The seller service form's fields, rules and messages, kept apart from the
 * screen's load/save flow so neither file has two reasons to change.
 */
trait ValidatesServiceForm
{
    /** Paise are an unsignedInteger, so a larger rupee amount cannot be stored. */
    private const MAX_RUPEES = 42949672;

    protected function rules(): array
    {
        $maxMinutes = SaveServicePackageAction::MAX_DURATION_MINUTES;

        return [
            ...$this->kindRules(),
            'form.name' => ['required', 'string', 'max:150'],
            'form.category_id' => [
                'required',
                Rule::exists('categories', 'id')
                    ->where('super_category_id', (int) $this->store()->super_category_id),
            ],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.price_rupees' => ['required', 'numeric', 'min:1', 'max:'.self::MAX_RUPEES],
            'form.compare_at_rupees' => ['nullable', 'numeric', 'gt:form.price_rupees', 'max:'.self::MAX_RUPEES],
            'form.duration_min_minutes' => ['required', 'integer', 'min:15', 'max:'.$maxMinutes],
            'form.duration_max_minutes' => ['required', 'integer', 'gte:form.duration_min_minutes', 'max:'.$maxMinutes],
            'form.serves_at_customer' => ['boolean', $this->somePlaceRule()],
            'form.serves_at_provider' => ['boolean'],
            'form.visit_fee_rupees' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'form.is_in_stock' => ['boolean'],
            ...$this->photoRules(),
        ];
    }

    protected function validationMessages(): array
    {
        return [
            ...$this->kindMessages(),
            'form.name.required' => 'Enter the service name customers will see.',
            'form.name.max' => 'The service name cannot exceed 150 characters.',
            'form.category_id.required' => 'Choose the category this service belongs in.',
            'form.category_id.exists' => 'That category is not one your store can list under.',
            'form.description.max' => 'Keep what is included under 2000 characters.',
            'form.price_rupees.required' => 'Enter the starting price in rupees.',
            'form.price_rupees.numeric' => 'The price must be a number, such as 499 or 499.50.',
            'form.price_rupees.min' => 'Enter a price of at least ₹1.',
            'form.price_rupees.max' => 'That price is beyond what can be stored.',
            'form.compare_at_rupees.numeric' => 'The original price must be a number.',
            'form.compare_at_rupees.gt' => 'The original price must be higher than the starting price.',
            'form.compare_at_rupees.max' => 'That price is beyond what can be stored.',
            'form.duration_min_minutes.required' => 'Enter the shortest time the job takes, in minutes.',
            'form.duration_min_minutes.integer' => 'Enter whole minutes, such as 60.',
            'form.duration_min_minutes.min' => 'The shortest time must be at least 15 minutes.',
            'form.duration_min_minutes.max' => 'The shortest time cannot exceed 24 hours.',
            'form.duration_max_minutes.required' => 'Enter the longest time the job takes, in minutes.',
            'form.duration_max_minutes.integer' => 'Enter whole minutes, such as 90.',
            'form.duration_max_minutes.gte' => 'The longest time cannot be shorter than the shortest time.',
            'form.duration_max_minutes.max' => 'The longest time cannot exceed 24 hours.',
            'form.visit_fee_rupees.numeric' => 'The visit fee must be a number, such as 49.',
            'form.visit_fee_rupees.min' => 'The visit fee cannot be negative.',
            'form.visit_fee_rupees.max' => 'That visit fee is beyond what can be stored.',
            ...$this->photoMessages(),
        ];
    }

    /** @return list<Field> */
    private function priceAndTimeFields(): array
    {
        return [
            Field::money('price_rupees', 'Starting price')->required()->width(6)
                ->hint('The lowest price a customer pays. Higher tiers go in Packages.'),
            Field::money('compare_at_rupees', 'Original price')->width(6)
                ->hint('Optional. Shown struck out, with a discount badge.'),
            Field::number('duration_min_minutes', 'Shortest time (minutes)')->required()->width(6)
                ->placeholder('60'),
            Field::number('duration_max_minutes', 'Longest time (minutes)')->required()->width(6)
                ->placeholder('90')
                ->hint('What one booking blocks in your calendar.'),
        ];
    }

    /** @return list<Field> */
    private function placeFields(): array
    {
        return [
            Field::checkbox('serves_at_customer', "I visit the customer's address")->width(6),
            Field::checkbox('serves_at_provider', 'Customers come to my place')->width(6),
            Field::money('visit_fee_rupees', 'Visit fee')->width(6)
                ->hint('Optional. Added only when you go to the customer.'),
            Field::checkbox('is_in_stock', 'Taking bookings')->width(6)
                ->hint('Switch off to pause new bookings.'),
        ];
    }

    private function somePlaceRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! $value && ! ($this->form['serves_at_provider'] ?? false)) {
                $fail('Choose at least one place where the service is done.');
            }
        };
    }
}
