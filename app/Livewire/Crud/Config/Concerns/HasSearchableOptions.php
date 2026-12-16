<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config\Concerns;

/**
 * A dropdown, in a form or above a list, that opens with a search box.
 * Drawn by x-panel.search-select; what the server accepts does not change.
 */
trait HasSearchableOptions
{
    /** What one option is called ("category"), or null for a plain dropdown. */
    public ?string $searchNoun = null;

    /** @param  string  $noun  Singular, for "Search category…" and "No category found". */
    public function searchable(string $noun): self
    {
        $this->searchNoun = $noun;

        return $this;
    }
}
