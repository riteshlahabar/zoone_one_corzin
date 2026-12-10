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
use App\Repositories\Contracts\CmsPageRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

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
                Column::text('slug', 'Web address')->sortable()->searchable(),
                Column::boolean('is_published', 'Published')->sortable(),
                Column::dateTime('updated_at', 'Updated')->sortable(),
            ])
            ->filters([Filter::boolean('is_published', 'Published')])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm('Delete this page?', 'Its footer link goes and its web address becomes a 404. Unpublish it instead to keep the text.', 'Delete'),
            ])
            ->defaultSort('title', 'asc')
            ->searchPlaceholder('Title or web address…')
            ->emptyMessage('No content pages yet.')
            ->createButton('New page', 'admin.cms.create')
            ->exportAs('content-pages')
            ->importable(['title', 'slug', 'body', 'is_published'])
            ->importSample(
                ['title' => 'Shipping Policy', 'slug' => 'shipping-policy', 'body' => '<p>Orders are delivered by the store within the time shown at checkout.</p>', 'is_published' => 'yes'],
                ['title' => 'Cancellation Policy', 'slug' => 'cancellation-policy', 'body' => '<p>You can cancel an order until the store accepts it.</p>', 'is_published' => 'no'],
            )
            ->importNotes([
                'slug' => 'Web address part, lowercase with hyphens. An existing slug updates that page.',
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
        return CmsPageRules::rules();
    }

    protected function importMessages(): array
    {
        return CmsPageRules::messages();
    }

    /** A row whose web address exists updates that page. */
    protected function persistImportRows(array $rows): int
    {
        $pages = app(CmsPageRepositoryContract::class);
        $save = app(SaveCmsPageAction::class);

        foreach ($rows as $row) {
            $slug = trim((string) $row['slug']);
            $published = in_array(strtolower(trim((string) ($row['is_published'] ?? '1'))), ['1', 'yes', 'true'], true);
            $save->handle((string) $row['title'], $slug, (string) $row['body'], $published, $pages->findBySlug($slug));
        }

        return count($rows);
    }
}
