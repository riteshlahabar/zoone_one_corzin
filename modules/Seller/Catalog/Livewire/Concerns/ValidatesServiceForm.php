<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Booking\SaveServicePackageAction;
use App\Enums\ServicePriceType;
use App\Livewire\Crud\Config\Field;
use Illuminate\Validation\Rule;

/**
 * The seller service form's fields, rules and messages, kept apart from the
 * screen's load/save flow so neither file has two reasons to change.
 */
trait ValidatesServiceForm
{
    /** Paise are an unsignedInteger, so a larger rupee amount cannot be stored. */
    private const MAX_RUPEES = 42949672;

    /** The places a service can be done (decision #55). */
    private const LOCATIONS = [
        'shop' => 'At my shop',
        'customer' => "At the customer's location",
        'both' => 'Both — my shop or the customer\'s location',
        'online' => 'Online',
    ];

    private function quotation(): bool
    {
        return ($this->form['price_type'] ?? '') === ServicePriceType::Quotation->value;
    }

    protected function rules(): array
    {
        $maxMinutes = SaveServicePackageAction::MAX_DURATION_MINUTES;

        return [
            ...$this->kindRules(),
            'form.name' => ['required', 'string', 'max:150'],
            ...$this->subcategoryRules(),
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.price_type' => ['required', Rule::enum(ServicePriceType::class)],
            ...($this->quotation() ? [] : [
                'form.price_rupees' => ['required', 'numeric', 'min:1', 'max:'.self::MAX_RUPEES],
                'form.compare_at_rupees' => ['nullable', 'numeric', 'gt:form.price_rupees', 'max:'.self::MAX_RUPEES],
            ]),
            'form.duration_min_minutes' => ['required', 'integer', 'min:15', 'max:'.$maxMinutes],
            'form.duration_max_minutes' => ['required', 'integer', 'gte:form.duration_min_minutes', 'max:'.$maxMinutes],
            'form.service_location' => ['required', Rule::in(array_keys(self::LOCATIONS))],
            'form.visit_fee_rupees' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'form.is_in_stock' => ['boolean'],
            ...$this->photoRules(),
            ...$this->attributeRules(),
            'form.short_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            ...$this->kindMessages(),
            'form.name.required' => 'Enter the service name customers will see.',
            'form.name.max' => 'The service name cannot exceed 150 characters.',
            ...$this->subcategoryMessages(),
            'form.description.max' => 'Keep what is included under 2000 characters.',
            'form.price_rupees.required' => 'Enter the price in rupees.',
            'form.price_type.required' => 'Choose how the service is priced.',
            'form.service_location.required' => 'Choose where the service is done.',
            'form.service_location.in' => 'Choose one of the listed places.',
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
            ...$this->attributeMessages(),
            'form.short_description.max' => 'Keep the short description under 255 characters.',
        ];
    }

    /** @return list<Field> */
    private function priceAndTimeFields(): array
    {
        return [
            Field::select('price_type', 'Pricing', ServicePriceType::options())->required()->width(6)->live()
                ->hint('Request quotation: customers book without a price and you send a quote.'),
            ...($this->quotation() ? [] : [
                Field::money('price_rupees', ($this->form['price_type'] ?? '') === ServicePriceType::Fixed->value ? 'Price' : 'Starting price')
                    ->required()->width(6)
                    ->hint('The lowest price a customer pays. Higher tiers go in Packages.')
                    ->below('seller-catalog::receive-line', ['for' => 'booking']),
                Field::money('compare_at_rupees', 'Original price')->width(6)
                    ->hint('Optional. Shown struck out, with a discount badge.'),
            ]),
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
            Field::select('service_location', 'Where the service is done', self::LOCATIONS)->required()->width(6)->live(),
            ...(in_array($this->form['service_location'] ?? '', ['customer', 'both'], true) ? [
                Field::money('visit_fee_rupees', 'Visit fee')->width(6)
                    ->hint('Optional. Added only when you go to the customer.')
                    ->below('seller-catalog::receive-line', ['for' => 'visit']),
            ] : []),
            Field::checkbox('is_in_stock', 'Taking bookings')->width(6)
                ->hint('Switch off to pause new bookings.'),
        ];
    }
}
