<?php

declare(strict_types=1);

namespace Modules\Admin\Commission\Livewire;

use App\Actions\Commission\DeleteCommissionSlabAction;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\CommissionSlab;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\CommissionRepositoryContract;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Menu 6 — every commission slab, shared and per-seller override, in one list.
 *
 * One list rather than two, because the question an operator arrives with is
 * "what rate is this store on", and the answer may be either kind of row. The
 * Kind filter separates them when that is what is wanted.
 *
 * An override is read here but never edited here: closing the outgoing row and
 * opening the new one is one transaction belonging to
 * SetSellerCommissionAction, so the edit button sends an override to the
 * per-seller screen that owns it.
 */
#[Layout('cuba.layouts.master')]
class CommissionSlabList extends DataTable
{
    /** @var array<string, string> */
    private const SCOPES = [
        'shared' => 'Shared slab',
        'category' => 'Category commission',
        'override' => 'Per-seller override',
    ];

    /** @var array<string, string> */
    private const IN_FORCE = [
        'today' => 'In force today',
        'ended' => 'Window has closed',
        'future' => 'Starts later',
    ];

    protected function tableQuery(): Builder
    {
        return app(CommissionRepositoryContract::class)->slabQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Commission')
            ->columns([
                Column::text('name', 'Slab')->sortable()->searchable(),
                Column::text('vertical_label', 'Applies to'),
                Column::text('seller.store_name', 'Override for')->searchable(),
                Column::text('rate_display', 'Rate')->sortable('rate_bps'),
                Column::money('flat_fee_paise', 'Flat fee')->sortable(),
                Column::date('effective_from', 'From')->sortable(),
                Column::date('effective_to', 'To')->sortable(),
                Column::boolean('is_active', 'Active')->sortable(),
            ])
            ->filters([
                Filter::boolean('is_active', 'Active'),
                Filter::select(
                    'business_type',
                    'Business type',
                    app(CatalogRepositoryContract::class)->businessTypeOptions(),
                ),
                Filter::select('scope', 'Kind', self::SCOPES)
                    ->custom()->placeholder('Shared and overrides'),
                Filter::select('in_force', 'In force', self::IN_FORCE)
                    ->custom()->placeholder('Any date'),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm(
                    'Delete this commission slab?',
                    'Deletion is refused while it is the current default of a business type or any order line was charged on it. Deactivate it instead — the history stays readable.',
                    'Delete',
                ),
            ])
            // Newest window first: the slab an operator is asked about is
            // almost always the one that started most recently.
            ->defaultSort('effective_from', 'desc')
            ->searchPlaceholder('Slab name or store…')
            ->emptyMessage('No commission slabs yet. A platform-wide slab is needed before the first order.')
            ->createButton('New slab', 'admin.commission.create')
            ->exportAs('commission-slabs');
    }

    /**
     * Two filters the kit cannot express as a column compare: one asks whether
     * seller_id is set, the other compares today against a two-column window.
     */
    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        match ($key) {
            'scope' => match ($value) {
                'override' => $query->whereNotNull('seller_id'),
                'category' => $query->whereNull('seller_id')->whereNotNull('category_id'),
                default => $query->whereNull('seller_id'),
            },
            'in_force' => $this->applyInForce($query, (string) $value),
            default => null,
        };
    }

    /** Today in IST, because a `date` column holds the day a human picked. */
    private function applyInForce(Builder $query, string $value): void
    {
        $today = IstDate::today()->toDateString();

        match ($value) {
            'today' => $query->whereDate('effective_from', '<=', $today)
                ->where(fn (Builder $q) => $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $today)),
            'ended' => $query->whereNotNull('effective_to')
                ->whereDate('effective_to', '<', $today),
            'future' => $query->whereDate('effective_from', '>', $today),
            default => null,
        };
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $slab = app(CommissionRepositoryContract::class)->find($id);

        if ($slab === null) {
            session()->flash('error', 'That commission slab no longer exists.');

            return;
        }

        $key === 'edit'
            ? $this->editSlab($slab)
            : $this->deleteSlab($slab);
    }

    /**
     * An override's editor is the seller's own commission screen, which closes
     * the outgoing row as it writes the new one. Sending it to the shared form
     * would hand it an Action that refuses an override outright.
     */
    private function editSlab(CommissionSlab $slab): void
    {
        $slab->isSellerOverride()
            ? $this->redirectRoute('admin.seller.commission', ['id' => $slab->seller_id], navigate: true)
            : $this->redirectRoute('admin.commission.edit', ['id' => $slab->id], navigate: true);
    }

    private function deleteSlab(CommissionSlab $slab): void
    {
        try {
            app(DeleteCommissionSlabAction::class)->handle($slab);
            session()->flash('success', "\"{$slab->name}\" was deleted.");
        } catch (DeleteBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }
}
