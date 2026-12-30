<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire;

use App\Actions\Pump\SavePumpPhotoAction;
use App\Enums\PumpDetail;
use App\Exceptions\PumpRefusedException;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Pictures\PictureStore;
use App\Support\ItemPhotoUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Modules\Seller\Catalog\Livewire\Concerns\ValidatesItemPhotos;

/** One more photo of the pump, checked as an item photo is. Edit puts another picture in its place. */
#[Layout('cuba.layouts.master')]
final class PhotoForm extends ResourceForm
{
    use Concerns\EditsPumpDetail;
    use ValidatesItemPhotos, WithGuardedUploads;

    protected function detail(): PumpDetail
    {
        return PumpDetail::Photo;
    }

    protected function listRoute(): string
    {
        return 'seller.pump.photos';
    }

    protected function valuesOf(?Model $row): array
    {
        return ['photo' => null];
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->title())
            ->subtitle('Up to '.SavePumpPhotoAction::MAX.' photos, shown after your cover image.')
            ->fields([
                Field::view('photo', 'Photo', 'crud.image-field')->required()->hint('JPG, PNG or WebP. '.PictureStore::HINT),
            ])
            ->submitLabel($this->rowId === null ? 'Add photo' : 'Save changes')
            ->cancelRoute($this->listRoute());
    }

    /** @return array{model: string, saved: ?string, removeFlag: null, shape: string} for crud.image-field */
    public function imageFieldState(string $key): array
    {
        return ['model' => 'form.photo', 'saved' => ItemPhotoUrl::for($this->row()?->path), 'removeFlag' => null, 'shape' => 'width:240px;height:160px'];
    }

    protected function uploadLimits(): array
    {
        return ['form.photo' => self::PHOTO_MAX_KB];
    }

    protected function rules(): array
    {
        return ['form.photo' => ['bail', 'required', ...$this->photoFileRule()]];
    }

    protected function validationMessages(): array
    {
        $messages = ['form.photo.required' => 'Choose a photo.'];

        foreach ($this->photoFileMessages('This photo') as $key => $text) {
            $messages['form.'.$key] = $text;
        }

        return $messages;
    }

    protected function persist(): ?string
    {
        try {
            return $this->saved(app(SavePumpPhotoAction::class)->handle($this->storeId(), $this->form['photo'], $this->rowId));
        } catch (PumpRefusedException $e) {
            return $this->refused($e);
        }
    }

    public function render(): View
    {
        return $this->titled('Photos');
    }
}
