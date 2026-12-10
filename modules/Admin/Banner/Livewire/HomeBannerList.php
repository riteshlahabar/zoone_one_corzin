<?php

declare(strict_types=1);

namespace Modules\Admin\Banner\Livewire;

use App\Actions\Banner\Data\HomeBannerData;
use App\Actions\Banner\DeleteHomeBannerAction;
use App\Actions\Banner\SaveHomeBannerAction;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Admin → Home banners: the images in the storefront hero. The export
 * carries the image as its stored path; the import cannot carry images —
 * see HomeBannerImportRules.
 */
#[Layout('cuba.layouts.master')]
class HomeBannerList extends DataTable
{
    use WithCrudImport;

    protected function tableQuery(): Builder
    {
        return app(HomeBannerRepositoryContract::class)->listQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Home banners')
            ->columns([
                Column::text('id', 'ID')->exportOnly(),
                Column::view('thumbnail', 'Image', 'admin::banner.thumb-cell')->notExportable(),
                Column::text('image_path', 'Image path')->exportOnly(),
                Column::text('title', 'Title')->sortable()->searchable(),
                Column::view('link', 'Link', 'admin::banner.link-cell')->notExportable(),
                Column::text('link_type', 'Link type')->exportOnly(),
                Column::text('link_target_id', 'Link target id')->exportOnly(),
                Column::text('link_url', 'Link URL')->exportOnly(),
                Column::text('sort_order', 'Sort order')->sortable()->alignEnd(),
                Column::boolean('is_active', 'Active')->sortable(),
                Column::dateTime('starts_at', 'Starts at')->sortable(),
                Column::dateTime('ends_at', 'Ends at')->sortable(),
            ])
            ->filters([Filter::boolean('is_active', 'Active')])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm('Delete this banner?', 'Its image file is deleted and it leaves the home page. Switch it off instead to keep it.', 'Delete'),
            ])
            ->defaultSort('sort_order', 'asc')
            ->searchPlaceholder('Title…')
            ->emptyMessage('No banners yet. The home page shows neutral placeholders until you add one.')
            ->createButton('New banner', 'admin.banner.create')
            ->exportAs('home-banners')
            ->importable(HomeBannerImportRules::COLUMNS)
            ->importSample(fn (): array => [
                ['image_path' => 'banners/diwali-sale.jpg', 'title' => 'Diwali Sale: up to 40% off', 'link_type' => 'url', 'link_url' => '/offers', 'sort_order' => '1', 'active' => 'yes',
                    'starts_at' => IstDate::now()->addDay()->format('d-m-Y 00:00'), 'ends_at' => IstDate::now()->addDays(15)->format('d-m-Y 23:59')],
                ['image_path' => 'banners/fresh-fruits.png', 'title' => 'Fresh fruits delivered today', 'link_type' => 'none', 'sort_order' => '2', 'active' => 'yes'],
            ])
            ->importNotes([
                'id' => 'Blank for a new banner; an existing banner id updates it and keeps its image.',
                'image_path' => 'Example only: a new banner must name an image already uploaded under banners/ (as the export writes it).',
                'link_type' => 'none | store | category | offer | url',
                'link_target_id' => 'Id of the store, category or offer when link_type is one of those.',
                'link_url' => 'For link_type url: starts with https:// or / (a page on this site).',
                'starts_at' => 'Optional, IST, dd-mm-yyyy HH:mm.',
                'ends_at' => 'Optional, IST, dd-mm-yyyy HH:mm.',
            ]);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $banner = app(HomeBannerRepositoryContract::class)->find($id);

        if ($banner === null) {
            session()->flash('error', 'That banner no longer exists.');

            return;
        }

        if ($key === 'edit') {
            $this->redirectRoute('admin.banner.edit', ['id' => $banner->id], navigate: true);

            return;
        }

        app(DeleteHomeBannerAction::class)->handle($banner);
        session()->flash('success', 'The banner was deleted.');
    }

    protected function importRules(): array
    {
        return HomeBannerImportRules::rules();
    }

    protected function importMessages(): array
    {
        return HomeBannerImportRules::messages();
    }

    /** An existing id updates that banner (image kept); other rows copy image_path. */
    protected function persistImportRows(array $rows): int
    {
        $banners = app(HomeBannerRepositoryContract::class);
        $save = app(SaveHomeBannerAction::class);

        foreach ($rows as $row) {
            $id = trim((string) ($row['id'] ?? ''));
            $existing = ctype_digit($id) ? $banners->find((int) $id) : null;
            $data = HomeBannerData::fromArray([...$row, 'is_active' => trim((string) ($row['active'] ?? '')) === '' ? '1' : $row['active']]);

            $save->handle($data, null, $existing, $existing === null ? trim((string) $row['image_path']) : null);
        }

        return count($rows);
    }
}
