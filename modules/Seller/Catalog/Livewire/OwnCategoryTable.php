<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\SellerCategory\DeleteSellerCategoryAction;
use App\Actions\Catalog\SellerCategory\ToggleSellerCategoryAction;
use App\Enums\ItemKind;
use App\Exceptions\SellerCategoryBlockedException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Seller;
use App\Models\SellerCategory;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;
use App\Support\SellerItemKinds;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Seller\Shell\CurrentStore;

/**
 * The store's own product or service categories. A screen names its kind;
 * every query and every row id goes through SellerCategoryRepository with
 * the CurrentStore id and that kind, so another store's row — or a row of
 * the other kind — is never listed, edited, toggled or deleted.
 */
#[Layout('cuba.layouts.master')]
abstract class OwnCategoryTable extends DataTable
{
    use Concerns\ImportsOwnCategories;

    /** The last row action's result, shown above the table. */
    #[Locked]
    public ?string $notice = null;

    #[Locked]
    public string $noticeType = 'success';

    abstract protected function kind(): ItemKind;

    /** Route-name stem: seller.<stem>.create / edit. */
    abstract protected function routeStem(): string;

    /** Sidebar group the screen sits under: Catalog or Services. */
    abstract protected function menuGroup(): string;

    public function mount(): void
    {
        // A store that does not sell this kind has no such categories.
        if (! SellerItemKinds::allows($this->store()->loadMissing('superCategory'), $this->kind())) {
            $this->redirectRoute('seller.dashboard', navigate: true);

            return;
        }

        parent::mount();
    }

    protected function tableQuery(): Builder
    {
        return app(SellerCategoryRepositoryContract::class)->queryForSeller($this->storeId(), $this->kind());
    }

    protected function tableConfig(): TableConfig
    {
        $noun = strtolower($this->kind()->label());

        return TableConfig::make($this->title())
            ->columns([
                Column::text('name', 'Name')->sortable()->searchable(),
                Column::text('category.name', 'Linked category')->searchable(),
                Column::number('items_count', 'Items')->sortable()->notExportable(),
                Column::boolean('is_active', 'Active')->sortable(),
                Column::number('sort_order', 'Sort order')->sortable(),
            ])
            ->filters([Filter::boolean('is_active', 'Active')])
            ->rowActions([
                RowAction::edit(),
                RowAction::make('toggle', 'Activate / deactivate')->icon('check')->variant('secondary'),
                RowAction::delete()->confirm(
                    'Delete this category?',
                    'Only a category with no items can be deleted. Deactivate it instead to keep its items.',
                    'Delete',
                ),
            ])
            ->defaultSort('sort_order')
            ->searchPlaceholder('Category name…')
            ->emptyMessage("You have no {$noun} categories yet. Add one before adding {$noun}s.")
            ->createButton('Add '.$noun.' category', 'seller.'.$this->routeStem().'.create')
            ->exportAs('my-'.$noun.'-categories')
            ->importable(self::IMPORT_COLUMNS)
            ->importSample(fn (): array => $this->ownCategorySample())
            ->importNotes(self::SAMPLE_NOTES);
    }

    public function render(): View
    {
        $config = $this->tableConfig();

        return view('seller-catalog::category-list', [
            'config' => $config,
            'rows' => $this->rows($config),
        ])->layoutData([
            'pageTitle' => $this->title(),
            'breadcrumbs' => [['label' => $this->menuGroup()], ['label' => $this->title()]],
        ]);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $category = app(SellerCategoryRepositoryContract::class)->findOwned($id, $this->storeId(), $this->kind());

        if ($category === null) {
            $this->say('error', 'That category is not one of yours.');

            return;
        }

        match ($key) {
            'edit' => $this->redirectRoute('seller.'.$this->routeStem().'.edit', ['id' => $category->id], navigate: true),
            'toggle' => $this->toggle($category),
            'delete' => $this->delete($category),
            default => null,
        };
    }

    private function toggle(SellerCategory $category): void
    {
        $saved = app(ToggleSellerCategoryAction::class)->handle($category);

        $this->say('success', "\"{$saved->name}\" is now ".($saved->is_active ? 'active.' : 'inactive.'));
    }

    private function delete(SellerCategory $category): void
    {
        try {
            app(DeleteSellerCategoryAction::class)->handle($category);
        } catch (SellerCategoryBlockedException $e) {
            $this->say('error', $e->getMessage());

            return;
        }

        $this->say('success', "\"{$category->name}\" deleted.");
    }

    private function say(string $type, string $message): void
    {
        $this->noticeType = $type === 'error' ? 'danger' : 'success';
        $this->notice = $message;
    }

    private function title(): string
    {
        return $this->kind()->label().' categories';
    }

    protected function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }

    protected function storeId(): int
    {
        return (int) $this->store()->id;
    }
}
