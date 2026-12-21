<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ItemChangeStatus;
use App\Support\Approval\ProposedChange;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A seller's change to an approved product, not live until ZooneOne approves
 * it. Nothing is fillable: only the Actions in app/Actions/Catalog/Approval
 * write a row.
 */
class ItemChangeRequest extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => ItemChangeStatus::class,
            'proposed' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === ItemChangeStatus::Pending;
    }

    public function change(): ProposedChange
    {
        return ProposedChange::fromArray($this->proposed ?? []);
    }
}
