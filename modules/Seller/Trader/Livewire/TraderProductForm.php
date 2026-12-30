<?php

declare(strict_types=1);

namespace Modules\Seller\Trader\Livewire;

use App\Actions\Trader\Data\TraderProductData;
use App\Actions\Trader\SaveTraderProductAction;
use App\Exceptions\TraderRefusedException;
use App\Livewire\Concerns\SavesPicturesWithRecord;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Trader\TraderFields;
use App\Trader\TraderProductRules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Seller\Catalog\Livewire\Concerns\ReturnsToList;
use Modules\Seller\Catalog\Livewire\Concerns\ValidatesItemPhotos;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;

/** Adds or edits one product of the open trader. Another store's id is a 404. */
#[Layout('cuba.layouts.master')]
final class TraderProductForm extends ResourceForm
{
    use Concerns\OpensTraderStore;
    use ReturnsToList, SavesPicturesWithRecord, StaysOnItsStore;
    use ValidatesItemPhotos, WithGuardedUploads;

    #[Locked]
    public ?int $productId = null;

    #[Locked]
    public ?string $savedPhotoUrl = null;

    /** @var mixed the new upload */
    public $photo = null;

    public bool $removePhoto = false;

    public function mount(TraderProductRepositoryContract $products, ?int $id = null): void
    {
        $owner = $this->owner();
        $product = $id === null ? null : ($products->find($id, $owner) ?? abort(404));
        $this->productId = $product === null ? null : (int) $product->id;
        $this->savedPhotoUrl = $product?->photoUrl();
        $this->form = TraderFields::productValues($product);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->title())
            ->subtitle('ZooneOne takes no order for it: buyers call, WhatsApp or send you an enquiry.')
            ->fields([
                ...TraderFields::product('', (bool) ($this->form['ask_price'] ?? false)),
                Field::view('photo', 'Photo', 'crud.image-field')->width(4),
            ])
            ->submitLabel($this->productId === null ? 'Add product' : 'Save changes')
            ->cancelRoute('seller.trader.products');
    }

    /** @return array{model: string, saved: ?string, removeFlag: string, shape: string} */
    public function imageFieldState(string $key): array
    {
        return ['model' => 'photo', 'saved' => $this->savedPhotoUrl, 'removeFlag' => 'removePhoto', 'shape' => 'width:160px;height:110px'];
    }

    protected function uploadLimits(): array
    {
        return ['photo' => self::PHOTO_MAX_KB];
    }

    protected function rules(): array
    {
        return [
            ...TraderProductRules::rules('form.'),
            'photo' => ['nullable', ...$this->photoFileRule()],
            'removePhoto' => ['boolean'],
        ];
    }

    protected function validationMessages(): array
    {
        return [...TraderProductRules::messages('form.'), ...$this->photoFileMessages('The photo')];
    }

    protected function persist(): ?string
    {
        try {
            $product = app(SaveTraderProductAction::class)->handle(
                $this->owner(), TraderProductData::fromForm($this->form), $this->productId,
                $this->photo instanceof UploadedFile ? $this->photo : null, $this->removePhoto,
            );
        } catch (TraderRefusedException $e) {
            if ($e->field === 'product') {
                session()->flash('error', $e->getMessage());

                return $this->backToList();
            }

            $this->addError('form.'.$e->field, $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash('success', "Product \"{$product->name}\" saved.");

        return $this->backToList();
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => $this->title(),
            'breadcrumbs' => [['label' => 'Products', 'route' => 'seller.trader.products'], ['label' => $this->title()]],
        ]);
    }

    protected function listRoute(): string
    {
        return 'seller.trader.products';
    }

    private function title(): string
    {
        return $this->productId === null ? 'Add product' : 'Edit product';
    }
}
