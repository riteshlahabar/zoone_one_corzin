<?php

declare(strict_types=1);

namespace App\Actions\Setting\Data;

/**
 * The SMTP account an operator may state from the panel.
 *
 * `password` is nullable and that nullability carries meaning the action
 * depends on: **null means "leave the stored password alone"**, because the
 * form never renders the secret back into the browser and so cannot resubmit
 * it. An operator changing the port must not silently wipe the password.
 * Clearing it on purpose is `''`, not null.
 */
final readonly class MailSettingsData
{
    public function __construct(
        public string $host,
        public int $port,
        public ?string $encryption,
        public ?string $username,
        public ?string $password,
        public string $fromAddress,
        public string $fromName,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $encryption = trim((string) ($input['encryption'] ?? ''));
        $username = trim((string) ($input['username'] ?? ''));

        return new self(
            host: trim((string) $input['host']),
            port: (int) $input['port'],
            encryption: $encryption === '' ? null : $encryption,
            username: $username === '' ? null : $username,
            // Not trimmed and not emptied: a password may legitimately begin or
            // end with a space, and '' is the deliberate "clear it" signal.
            password: array_key_exists('password', $input) && $input['password'] !== null
                ? (string) $input['password']
                : null,
            // Lowercased for the same reason account emails are: a capitalised
            // envelope sender is a needless source of provider mismatches.
            fromAddress: mb_strtolower(trim((string) $input['fromAddress'])),
            fromName: trim((string) $input['fromName']),
        );
    }

    /** Was a new secret actually typed, or is this an edit of everything else? */
    public function changesPassword(): bool
    {
        return $this->password !== null;
    }
}
