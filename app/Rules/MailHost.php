<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A mail server name or IP address, with no scheme, port, spaces or symbols. */
final class MailHost implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $valid = is_string($value) && (
            filter_var($value, FILTER_VALIDATE_IP) !== false
            || filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
        );

        if (! $valid) {
            $fail('Enter only the server name, for example smtp.zoho.in: letters, digits, dots and hyphens, no spaces or https://.');
        }
    }
}
