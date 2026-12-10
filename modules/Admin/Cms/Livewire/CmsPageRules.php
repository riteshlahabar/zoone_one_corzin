<?php

declare(strict_types=1);

namespace Modules\Admin\Cms\Livewire;

/** Shared by the page form and the import. */
final class CmsPageRules
{
    public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** @return array<string, list<string>> */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'title' => ['required', 'string', 'max:120'],
            $prefix.'slug' => ['required', 'string', 'max:120', 'regex:'.self::SLUG_PATTERN],
            $prefix.'body' => ['required', 'string', 'max:100000'],
            $prefix.'is_published' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        return [
            $prefix.'title.required' => 'Give the page a title, e.g. "Privacy Policy".',
            $prefix.'title.max' => 'Keep the title under 120 characters.',
            $prefix.'slug.required' => 'Enter the web address part, e.g. "privacy-policy".',
            $prefix.'slug.max' => 'Keep the web address under 120 characters.',
            $prefix.'slug.regex' => 'Use lowercase letters, numbers and single hyphens only, e.g. "refund-policy".',
            $prefix.'slug.unique' => 'Another page already uses this web address.',
            $prefix.'body.required' => 'Write the page content.',
            $prefix.'body.max' => 'The content is too long — keep it under 100,000 characters.',
        ];
    }
}
