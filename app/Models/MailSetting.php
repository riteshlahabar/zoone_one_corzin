<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * The SMTP account the marketplace sends from. A single row — SaveMailSettings
 * Action is the only writer and it updates rather than inserts.
 *
 * Thin on purpose: the model knows the shape, MailConfigurator knows how to
 * turn it into mail config, and the repository knows how to find it.
 *
 * `password` is cast `encrypted`, so the secret is unreadable in a database
 * dump or a replica and is decrypted only when the mailer is built. That ties
 * it to `APP_KEY`: rotating the key without re-saving this row leaves mail
 * broken until an operator re-enters the password, which is the right failure
 * — the alternative is a plaintext credential in a backup file.
 */
#[Fillable(['mailer', 'host', 'port', 'encryption', 'username', 'password', 'from_address', 'from_name'])]
#[Hidden(['password'])]
final class MailSetting extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'password' => 'encrypted',
        ];
    }

    /** Is there enough here to authenticate, or is this an open relay entry? */
    public function hasCredentials(): bool
    {
        return $this->username !== null && $this->username !== '';
    }
}
