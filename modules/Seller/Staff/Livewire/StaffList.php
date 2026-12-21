<?php

declare(strict_types=1);

namespace Modules\Seller\Staff\Livewire;

use App\Actions\SellerStaff\DeleteStaffAction;
use App\Actions\SellerStaff\SetStaffActiveAction;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\SellerStaff;
use App\Repositories\Contracts\SellerStaffRepositoryContract;
use App\Support\LikePattern;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Account → Staff: the logins the account owner made for people who work in the
 * shops. Owner only (RouteAreas), and every id is looked up inside the owner's
 * own account.
 *
 * Export only. An import would need a password for each user in a file, so
 * staff are added one by one on the form.
 */
#[Layout('cuba.layouts.master')]
final class StaffList extends DataTable
{
    use Concerns\ManagesOwnStaff;

    protected function tableQuery(): Builder
    {
        return app(SellerStaffRepositoryContract::class)->queryForAccount((int) $this->account()->id);
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Staff')
            ->columns([
                Column::text('name', 'Name')->clamp()->searchable()->sortable(),
                Column::text('phone', 'Mobile')->searchable()->sortable(),
                Column::text('email', 'Email')->under('phone')->searchable()->sortable(),
                Column::text('store_names', 'Shops')->clamp(),
                Column::text('permission_names', 'May do')->clamp(),
                Column::view('active_switch', 'Active', 'seller-staff::active-cell')->notExportable(),
                Column::boolean('is_active', 'Active')->exportOnly(),
                Column::date('created_at', 'Added')->sortable(),
            ])
            ->filters([
                Filter::boolean('is_active', 'Active')->custom(),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm(
                    'Delete this user?',
                    'The user is signed out and cannot sign in again. A user who has worked on orders or products cannot be deleted, only switched off.',
                    'Delete',
                ),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Name, mobile or email…')
            ->emptyMessage('No staff yet. Add a user to let someone work in your shop with their own login.')
            ->createButton('Add staff', 'seller.staff.create')
            ->exportAs('staff');
    }

    public function render(): View
    {
        $config = $this->tableConfig();

        return view('seller-staff::list', [
            'config' => $config,
            'rows' => $this->rows($config),
            'inactivityDays' => (int) config('seller.inactivity.days', 30),
        ])->layoutData([
            'pageTitle' => 'Staff',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'Staff']],
        ]);
    }

    /** The Active switch in the row. */
    public function toggleActive(int $id): void
    {
        $staff = $this->ownStaff($id);
        $active = ! $staff->user->is_active;

        app(SetStaffActiveAction::class)->handle($staff, $this->account(), $active, $this->owner());

        $this->notice = ['variant' => 'success', 'text' => $active
            ? "\"{$staff->user->name}\" can sign in again."
            : "\"{$staff->user->name}\" is switched off and signed out on every device."];
    }

    /** The name, mobile and email shown here are the login's, so the search looks there. */
    protected function applySearch(Builder $query, TableConfig $config): void
    {
        $term = trim($this->search);

        if ($term !== '') {
            $query->whereHas('user', fn (Builder $user) => $user->where(fn (Builder $any) => $any
                ->where('name', 'like', LikePattern::contains($term))
                ->orWhere('phone', 'like', LikePattern::contains($term))
                ->orWhere('email', 'like', LikePattern::contains($term))));
        }
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key === 'is_active') {
            $query->whereHas('user', fn (Builder $q) => $q->where('is_active', (bool) $value));
        }
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $staff = $this->ownStaff($id);

        match ($key) {
            'edit' => $this->redirectRoute('seller.staff.edit', ['id' => $staff->id], navigate: true),
            'delete' => $this->delete($staff),
            default => null,
        };
    }

    private function delete(SellerStaff $staff): void
    {
        $name = $staff->user->name;

        try {
            app(DeleteStaffAction::class)->handle($staff, $this->account(), $this->owner());
            session()->flash('success', "\"{$name}\" was deleted.");
        } catch (DeleteBlockedException) {
            session()->flash('error', "\"{$name}\" has worked on orders or products, so the user cannot be deleted. Switch the user off instead.");
        }
    }
}
