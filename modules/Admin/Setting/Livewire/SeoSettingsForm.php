<?php

declare(strict_types=1);

namespace Modules\Admin\Setting\Livewire;

use App\Actions\Setting\SaveSeoSettingsAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\SeoSettingRepositoryContract;
use App\Support\HomePageTitle;
use Livewire\Attributes\Layout;

/**
 * Admin → Website Management → SEO Settings: what Google reads about the
 * storefront home page. One row; no other page uses it.
 */
#[Layout('cuba.layouts.master')]
final class SeoSettingsForm extends ResourceForm
{
    public function mount(SeoSettingRepositoryContract $settings): void
    {
        $row = $settings->current();

        $this->form = $this->blankForm();
        $this->fillForm([
            'title' => $row === null ? HomePageTitle::default() : $row->title,
            'description' => $row?->description,
            'keywords' => $row?->keywords,
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('SEO Settings')
            ->subtitle('What Google shows for the website home page.')
            ->fields([
                Field::text('title', 'Title')->required()->fullWidth(),
                Field::textarea('description', 'Description')->required(),
                Field::textarea('keywords', 'Keywords')->hint('Optional. Separate with commas.'),
            ]);
    }

    /** The longest each may be is its column's size in seo_settings. */
    protected function rules(): array
    {
        return [
            'form.title' => ['required', 'string', 'max:255'],
            'form.description' => ['required', 'string', 'max:1000'],
            'form.keywords' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.title.required' => 'Enter the title of the home page.',
            'form.title.max' => 'Keep the title to 255 characters or fewer.',
            'form.description.required' => 'Enter the description of the home page.',
            'form.description.max' => 'Keep the description to 1000 characters or fewer.',
            'form.keywords.max' => 'Keep the keywords to 1000 characters or fewer.',
        ];
    }

    protected function persist(): ?string
    {
        app(SaveSeoSettingsAction::class)->handle(
            $this->form['title'],
            $this->form['description'],
            $this->form['keywords'],
        );

        session()->flash('success', 'SEO settings saved. The home page uses them straight away.');

        return route('admin.setting.seo');
    }
}
