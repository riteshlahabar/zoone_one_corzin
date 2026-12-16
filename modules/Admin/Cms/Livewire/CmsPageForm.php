<?php

declare(strict_types=1);

namespace Modules\Admin\Cms\Livewire;

use App\Actions\Cms\SaveCmsPageAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\CmsPageRepositoryContract;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

/** Create or edit a content page (terms, privacy, about…). */
#[Layout('cuba.layouts.master')]
class CmsPageForm extends ResourceForm
{
    #[Locked]
    public ?int $pageId = null;

    public function mount(?int $id = null): void
    {
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->fillForm(['is_published' => true]);

            return;
        }

        $page = app(CmsPageRepositoryContract::class)->find($id) ?? abort(404);
        $this->pageId = $page->id;
        $this->fillForm([
            'title' => $page->title,
            'slug' => $page->slug,
            'body' => $page->body,
            'is_published' => (bool) $page->is_published,
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->pageId ? 'Edit page' : 'New page')
            ->subtitle('Shown on the storefront at /page/<web address>. Footer links list every published page.')
            ->section('Page', [
                Field::text('title', 'Title')->required()->width(5)->placeholder('Privacy Policy'),
                Field::text('slug', 'Web address')->required()->width(4)->placeholder('privacy-policy')->hint('The page opens at /page/<web address>.'),
                Field::checkbox('is_published', 'Published')->width(3)->hint('Customers see "Page not found" for an unpublished page.'),
                Field::textarea('body', 'Content')->required()->rows(16)
                    ->hint('Plain text, or simple HTML: p, h2–h4, strong, em, u, ul/ol/li, a (http, https, mailto, tel), blockquote, hr, br. Anything else — scripts, styles, images, event handlers — is removed when the page is shown.'),
            ], null, 'fa-solid fa-file-lines')
            ->submitLabel($this->pageId ? 'Save changes' : 'Create page')
            ->cancelRoute('admin.cms.index');
    }

    protected function rules(): array
    {
        $rules = CmsPageRules::rules('form.');
        $rules['form.slug'][] = Rule::unique('cms_pages', 'slug')->ignore($this->pageId);
        $rules['form.is_published'] = ['boolean'];

        return $rules;
    }

    protected function validationMessages(): array
    {
        return CmsPageRules::messages('form.');
    }

    protected function persist(): ?string
    {
        $page = $this->pageId === null ? null : app(CmsPageRepositoryContract::class)->find($this->pageId);
        $saved = app(SaveCmsPageAction::class)->handle(
            (string) $this->form['title'],
            (string) $this->form['slug'],
            (string) $this->form['body'],
            (bool) ($this->form['is_published'] ?? false),
            $page,
        );
        session()->flash('success', "\"{$saved->title}\" saved.");

        return route('admin.cms.index');
    }
}
