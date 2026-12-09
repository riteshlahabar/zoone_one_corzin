<?php

declare(strict_types=1);

namespace Modules\Admin\Gst\Livewire;

/** Shared by the form and the import. */
final class GstRateRules
{
    /** @return array<string, list<string>> */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'name' => ['required', 'string', 'max:40'],
            $prefix.'percent' => ['required', 'numeric', 'between:0,100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            $prefix.'is_active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        return [
            $prefix.'name.required' => 'Give the rate a name, e.g. "GST 18%".',
            $prefix.'name.max' => 'Keep the name under 40 characters.',
            $prefix.'percent.required' => 'Enter the rate in percent, e.g. 18.',
            $prefix.'percent.numeric' => 'The rate must be a number, e.g. 18 or 2.5.',
            $prefix.'percent.between' => 'The rate must be between 0 and 100.',
            $prefix.'percent.regex' => 'Use at most two decimal places, e.g. 0.25.',
        ];
    }
}
