<?php

declare(strict_types=1);

namespace Modules\Admin\Commission\Livewire\Concerns;

use App\Actions\Commission\Data\CommissionSlabData;

/**
 * The one effective-window rule that is a refusal rather than a warning.
 *
 * A window closing before it opens is effective on no day at all, and no
 * `date_format` or `after_or_equal` rule can say so about a pair of fields — so
 * it is checked on the assembled DTO, which already knows how to answer, and
 * reported on the field the operator has to change.
 *
 * An overlap is deliberately **not** refused here. A shared slab is chosen by
 * the vertical's `default_commission_slab_id`, not by date, so two overlapping
 * windows are not ambiguous to anything that prices an order — they are only
 * confusing to read. CommissionSlabForm::overlaps() shows them instead.
 *
 * Expects the host component to provide addError() and the `form` array.
 */
trait ChecksTheEffectiveWindow
{
    /** False when the window has been refused and an error is already on a field. */
    protected function windowIsSane(CommissionSlabData $data): bool
    {
        if (! $data->closesBeforeItOpens()) {
            return true;
        }

        $this->addError(
            'form.effective_to',
            'The end date is before the start date, so this slab would be effective on no day at all.',
        );

        $this->dispatch('crud-focus-invalid', field: 'effective_to');

        return false;
    }
}
