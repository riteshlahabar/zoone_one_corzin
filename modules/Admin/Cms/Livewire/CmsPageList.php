<?php

declare(strict_types=1);

namespace Modules\Admin\Cms\Livewire;

use App\Actions\Cms\DeleteCmsPageAction;
use App\Actions\Cms\SaveCmsPageAction;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\CmsPage;
use App\Repositories\Contracts\CmsPageRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use RuntimeException;

/** Content pages: terms, privacy, refund, about, seller terms, and any admin adds. */
#[Layout('cuba.layouts.master')]
class CmsPageList extends DataTable
{
    use WithCrudImport;

    protected function tableQuery(): Builder
    {
        return app(CmsPageRepositoryContract::class)->listQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Content pages')
            ->columns([
                Column::text('title', 'Title')->sortable()->searchable(),
                Column::text('slug', 'Web address')->sortable()->searchable()->notExportable(),
                Column::boolean('is_published', 'Published')->sortable(),
                Column::dateTime('updated_at', 'Updated')->sortable(),
            ])
            ->filters([Filter::boolean('is_published', 'Published')])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm('Delete this page?', 'Its footer link goes and its web address stops working. Unpublish it instead to keep the text.', 'Delete'),
            ])
            ->defaultSort('title', 'asc')
            ->searchPlaceholder('Title or web address…')
            ->emptyMessage('No content pages yet.')
            ->createButton('New page', 'admin.cms.create')
            ->exportAs('content-pages')
            ->importable(['title', 'body', 'is_published'])
            ->importSample(
                ['title' => 'Shipping Policy', 'body' => '<p>Orders are delivered by the store within the time shown at checkout.</p>', 'is_published' => 'yes'],
                ['title' => 'Cancellation Policy', 'body' => '<p>You can cancel an order until the store accepts it.</p>', 'is_published' => 'no'],
            )
            ->importNotes([
                'title' => 'The title of an existing page updates that page; a new title adds one.',
                'body' => 'Page content; simple HTML such as <p> and <strong> is allowed.',
            ]);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $page = app(CmsPageRepositoryContract::class)->find($id);

        if ($page === null) {
            session()->flash('error', 'That page no longer exists.');

            return;
        }

        if ($key === 'edit') {
            $this->redirectRoute('admin.cms.edit', ['id' => $page->id], navigate: true);

            return;
        }

        app(DeleteCmsPageAction::class)->handle($page);
        session()->flash('success', "\"{$page->title}\" was deleted.");
    }

    protected function importRules(): array
    {
        return Arr::except(CmsPageRules::rules(), 'slug');
    }

    protected function importMessages(): array
    {
        return CmsPageRules::messages();
    }

    /** A row whose title exists updates that page and keeps its web address. */
    protected function persistImportRows(array $rows): int
    {
        $save = app(SaveCmsPageAction::class);

        foreach ($rows as $row) {
            $title = trim((string) $row['title']);
            $page = $this->pageTitled($title);
            $published = in_array(strtolower(trim((string) ($row['is_published'] ?? '1'))), ['1', 'yes', 'true'], true);
            $save->handle($title, (string) $page?->slug, (string) $row['body'], $published, $page);
        }

        return count($rows);
    }

    /** The page to update, or null for a new one, whose web address is made from its title. */
    private function pageTitled(string $title): ?CmsPage
    {
        $pages = app(CmsPageRepositoryContract::class);
        $found = $pages->titled($title);

        if ($found->count() > 1) {
            throw new RuntimeException("Two pages have the title \"{$title}\". Change it on its edit screen.");
        }

        $slug = Str::slug($title);

        if ($found->isEmpty() && ($slug === '' || $pages->findBySlug($slug) !== null)) {
            throw new RuntimeException("A web address cannot be made from the title \"{$title}\", or another page has it. Add this page with \"New page\".");
        }

        return $found->first();
    }
}
