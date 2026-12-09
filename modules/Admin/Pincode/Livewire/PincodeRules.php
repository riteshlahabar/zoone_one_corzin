<?php

declare(strict_types=1);

namespace Modules\Admin\Pincode\Livewire;

use App\Support\Pincode;

/** One set of rules for the form and the import, so they can never disagree. */
final class PincodeRules
{
    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'pincode' => ['required', Pincode::RULE],
            $prefix.'lat' => ['required', 'numeric', 'between:6,38'],
            $prefix.'lng' => ['required', 'numeric', 'between:68,98'],
            $prefix.'city' => ['required', 'string', 'max:80'],
            $prefix.'state' => ['required', 'string', 'max:80'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        return [
            $prefix.'pincode.required' => 'Enter the 6-digit pincode.',
            $prefix.'pincode.regex' => 'A pincode is 6 digits and cannot start with 0.',
            $prefix.'lat.required' => 'Enter the latitude, e.g. 18.5204.',
            $prefix.'lat.numeric' => 'Latitude must be a number, e.g. 18.5204.',
            $prefix.'lat.between' => 'That latitude is outside India (6 to 38).',
            $prefix.'lng.required' => 'Enter the longitude, e.g. 73.8567.',
            $prefix.'lng.numeric' => 'Longitude must be a number, e.g. 73.8567.',
            $prefix.'lng.between' => 'That longitude is outside India (68 to 98).',
            $prefix.'city.required' => 'Enter the city or district.',
            $prefix.'city.max' => 'Keep the city under 80 characters.',
            $prefix.'state.required' => 'Enter the state.',
            $prefix.'state.max' => 'Keep the state under 80 characters.',
        ];
    }
}
