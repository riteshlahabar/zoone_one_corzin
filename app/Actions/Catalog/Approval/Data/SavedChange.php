<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval\Data;

use App\Enums\ChangeOutcome;

/** What saving an approved product did, and the sentence that tells its seller. */
final readonly class SavedChange
{
    public function __construct(
        /** Price, stock or another setting changed for customers at once. */
        public bool $appliedNow,
        public ChangeOutcome $outcome,
    ) {}

    public function message(string $name): string
    {
        $now = $this->appliedNow ? ' Price, availability and order settings changed at once.' : '';

        return match ($this->outcome) {
            ChangeOutcome::Sent => "Your changes to \"{$name}\" were sent to ZooneOne for approval. Customers see the current version until then.{$now}",
            ChangeOutcome::Waiting => "\"{$name}\" saved.{$now} Your earlier changes are still waiting for approval.",
            ChangeOutcome::Refused => "\"{$name}\" saved.{$now} The changes ZooneOne rejected were not sent again: correct them first, or discard them.",
            ChangeOutcome::Dropped => "\"{$name}\" saved.{$now} It is the same as customers see now, so your waiting changes were withdrawn.",
            ChangeOutcome::None => $this->appliedNow
                ? "\"{$name}\" saved.{$now}"
                : "\"{$name}\" saved. Nothing was changed, so nothing was sent for approval.",
        };
    }
}
