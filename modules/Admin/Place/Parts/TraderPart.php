<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Parts;

use App\Actions\Trader\Data\TraderDetailsData;
use App\Actions\Trader\Data\TraderProductData;
use App\Actions\Trader\DeleteTraderProductAction;
use App\Actions\Trader\SaveTraderDetailsAction;
use App\Actions\Trader\SaveTraderProductAction;
use App\Exceptions\TraderRefusedException;
use App\Livewire\Crud\Config\Field;
use App\Models\Place;
use App\Models\TraderProduct;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\TraderDetailRepositoryContract;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Trader\TraderDetailRules;
use App\Trader\TraderFields;
use App\Trader\TraderOwner;
use App\Trader\TraderProductRules;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Modules\Admin\Place\Livewire\PlaceRules;

/**
 * Market Yard in the place form: the trader's details, buying information and
 * products. The WhatsApp number and photos are the place's own.
 */
final class TraderPart implements PlacePart
{
    private const LIST = 'products';

    private const MAX_PRODUCTS = 100;

    public function __construct(
        private readonly CatalogRepositoryContract $catalog,
        private readonly TraderDetailRepositoryContract $details,
        private readonly TraderProductRepositoryContract $products,
    ) {}

    public function lists(): array
    {
        return [self::LIST => ['noun' => 'product', 'max' => self::MAX_PRODUCTS]];
    }

    public function sections(array $form): array
    {
        return [
            ['title' => 'Trader details', 'fields' => TraderFields::details($this->subcategories($form), withWhatsApp: false), 'icon' => 'fa-solid fa-truck'],
            ['title' => 'Buying information', 'fields' => TraderFields::buying(), 'icon' => 'fa-solid fa-circle-info'],
            ['title' => 'Products', 'icon' => 'fa-solid fa-boxes-stacked',
                'fields' => PartRows::fields(self::LIST, 'product', $form[self::LIST] ?? [], fn (string $path, array $row): array => [
                    ...TraderFields::product($path.'.', (bool) ($row['ask_price'] ?? false)),
                    Field::view($path.'.photo', 'Photo', 'crud.image-field')->width(4),
                ])],
        ];
    }

    public function blank(): array
    {
        return TraderFields::detailValues(null);
    }

    public function blankRow(string $list): array
    {
        return [...TraderFields::productValues(null), 'photo' => null, 'remove_photo' => false];
    }

    public function load(Place $place): array
    {
        $owner = TraderOwner::place((int) $place->id);
        $detail = $this->details->of($owner);

        return [
            ...TraderFields::detailValues($detail),
            self::LIST => $this->products->all($owner)->map(fn (TraderProduct $product): array => [
                'id' => (int) $product->id,
                ...TraderFields::productValues($product),
                'photo' => null,
                'photo_url' => $product->photoUrl(),
                'remove_photo' => false,
            ])->all(),
        ];
    }

    public function rules(array $form): array
    {
        $row = 'form.'.self::LIST.'.*.';
        $products = TraderProductRules::rules($row);
        $products[$row.'name'][] = self::notTwice($form[self::LIST] ?? []);

        return [
            ...TraderDetailRules::rules(array_keys($this->subcategories($form))),
            'form.'.self::LIST => ['array', 'max:'.self::MAX_PRODUCTS],
            ...$products,
            $row.'photo' => ['nullable', ...PlaceRules::photo()],
            $row.'remove_photo' => ['boolean'],
        ];
    }

    public function messages(array $form): array
    {
        $row = 'form.'.self::LIST.'.*.';

        return [
            ...TraderDetailRules::messages(),
            'form.'.self::LIST.'.max' => 'A trader can have at most '.self::MAX_PRODUCTS.' products.',
            ...TraderProductRules::messages($row),
            ...PlaceRules::photoMessages($row.'photo', 'The photo'),
        ];
    }

    public function save(Place $place, array $form, array $removed): void
    {
        $owner = TraderOwner::place((int) $place->id);
        app(SaveTraderDetailsAction::class)->handle($owner, TraderDetailsData::fromForm($form));

        foreach ($removed[self::LIST] ?? [] as $id) {
            if ($this->products->find($id, $owner) !== null) {
                app(DeleteTraderProductAction::class)->handle($owner, $id);
            }
        }

        foreach ((array) ($form[self::LIST] ?? []) as $key => $row) {
            try {
                $this->saveProduct($owner, $row);
            } catch (TraderRefusedException $e) {
                throw ValidationException::withMessages(['form.'.self::LIST.".{$key}.{$e->field}" => $e->getMessage()]);
            }
        }
    }

    /** @param  array<string, mixed>  $row */
    private function saveProduct(TraderOwner $owner, array $row): void
    {
        app(SaveTraderProductAction::class)->handle(
            $owner,
            TraderProductData::fromForm($row),
            // The id comes back from the browser: another place's is not found.
            $this->products->find((int) ($row['id'] ?? 0), $owner)?->id,
            ($row['photo'] ?? null) instanceof UploadedFile ? $row['photo'] : null,
            (bool) ($row['remove_photo'] ?? false),
        );
    }

    /** @return array<int, string> of the chosen category, with the ones the place has */
    private function subcategories(array $form): array
    {
        $categoryId = $form['category_id'] ?? null;
        $placeId = $form['place_id'] ?? null;

        return TraderFields::subcategories(
            is_numeric($categoryId) ? $this->catalog->subcategoryOptions((int) $categoryId) : [],
            $placeId === null ? null : $this->details->of(TraderOwner::place((int) $placeId)),
        );
    }

    /** The same name, size or variety, and grade is one product: the second row says so. */
    private static function notTwice(mixed $rows): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($rows): void {
            $same = fn (mixed $row): string => mb_strtolower(implode('|', array_map(fn (string $key): string => trim((string) ($row[$key] ?? '')), ['name', 'size_variety', 'grade'])));
            $own = explode('.', $attribute)[2] ?? '';

            foreach (is_array($rows) ? $rows : [] as $key => $row) {
                if ((string) $key === $own) {
                    return;
                }

                if ($same($row) === $same($rows[$own] ?? [])) {
                    $fail('This product is already in the list with the same size or variety and grade.');

                    return;
                }
            }
        };
    }
}
