<?php

declare(strict_types=1);

namespace Modules\Admin\Banner\Livewire;

use App\Actions\Banner\DeleteHomeBannerAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Admin → Home banners: the images in the storefront hero (desktop image,
 * optional mobile image, link, order, on/off). The export carries the image
 * paths; there is no import (rule 6).
 */
#[Layout('cuba.layouts.master')]
class HomeBannerList extends DataTable
{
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
                Column::text('mobile_image_path', 'Mobile image path')->exportOnly(),
                Column::view('link', 'Link', 'admin::banner.link-cell')->notExportable(),
                Column::text('link_type', 'Link type')->exportOnly(),
                Column::text('link_target_id', 'Link target id')->exportOnly(),
                Column::text('link_url', 'Link URL')->exportOnly()->searchable(),
                Column::text('sort_order', 'Sort order')->sortable()->alignEnd(),
                Column::boolean('is_active', 'Active')->sortable(),
            ])
            ->filters([Filter::boolean('is_active', 'Active')])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm('Delete this banner?', 'Its image files are deleted and it leaves the home page. Switch it off instead to keep it.', 'Delete'),
            ])
            ->defaultSort('sort_order', 'asc')
            ->searchPlaceholder('Link URL…')
            ->emptyMessage('No banners yet. The home page shows neutral placeholders until you add one.')
            ->createButton('New banner', 'admin.banner.create')
            ->exportAs('home-banners');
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
}
