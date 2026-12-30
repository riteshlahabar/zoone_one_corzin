<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Livewire;

use App\Actions\Place\Data\PlaceData;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Pictures\PictureStore;
use App\Places\PriceRange;
use App\Support\IndianStates;
use App\Support\TradingHours;

/** The layout of the place form: which fields, in which section, with which hints. */
final class PlaceFormFields
{
    public const NO_CATEGORIES = 'There are no categories yet. Add one under Marketplace Management → Marketplace Categories, then come back.';

    /**
     * @param  array<int, string>  $categories
     * @param  array<int, string>  $subcategories  of the chosen category
     * @param  list<array{title: string, fields: list<Field>, description?: ?string, icon?: ?string}>  $part  the sections of the category's business type (PlacePart)
     * @param  bool  $facilitiesText  false when that part has a facilities list of its own
     */
    public static function config(bool $editing, array $categories, array $subcategories, bool $categoryChosen, array $part = [], bool $facilitiesText = true): FormConfig
    {
        $form = FormConfig::make($editing ? 'Edit place' : 'New place')
            ->subtitle('An active place shows on the storefront under Nearby, to customers in its pincode and close to it.')
            ->section('Place', self::place($categories, $subcategories, $categoryChosen, $facilitiesText), null, 'fa-solid fa-store');

        foreach ($part as $section) {
            $form->section($section['title'], $section['fields'], $section['description'] ?? null, $section['icon'] ?? null);
        }

        return $form->section('Photos', [
            Field::view('image', 'Main photo', 'crud.image-field')->required()->width(6)
                ->hint('JPG, PNG or WebP. '.PictureStore::HINT),
            Field::view('incomingPhotos', 'More photos', 'admin::place.photos-field')->fullWidth()->errorPrefixes('newPhotos'),
        ], null, 'fa-solid fa-image')
            ->section('Contact', [
                Field::text('phone', 'Phone')->width(4)->placeholder('9876543210'),
                Field::email('email', 'Email')->width(4),
                Field::text('whatsapp', 'WhatsApp for enquiries')->width(4)->placeholder('9876543210'),
            ], 'Customers see only what you fill in.', 'fa-solid fa-phone')
            ->section('Address', self::address(), null, 'fa-solid fa-location-dot')
            ->section('Location on the map', [
                Field::view('pin', 'Map', 'admin::place.map-field')->fullWidth(),
                Field::number('lat', 'Latitude')->required()->width(6)->step('any')->placeholder('18.5204303'),
                Field::number('lng', 'Longitude')->required()->width(6)->step('any')->placeholder('73.8567437'),
            ], 'Click the map or drag the marker to the exact spot. You can also type the numbers.', 'fa-solid fa-map')
            ->section('Opening hours', self::hours(), 'IST. Optional: leave every day empty when you do not know them. For all day use 12:00 AM to 11:59 PM. A closing time earlier than the opening time runs past midnight.', 'fa-solid fa-clock')
            ->submitLabel($editing ? 'Save changes' : 'Add place')
            ->cancelRoute('admin.place.index');
    }

    /**
     * @param  array<int, string>  $categories
     * @param  array<int, string>  $subcategories
     * @return list<Field>
     */
    private static function place(array $categories, array $subcategories, bool $categoryChosen, bool $facilitiesText): array
    {
        $noSubcategory = match (true) {
            ! $categoryChosen => 'Choose a category first',
            $subcategories === [] => 'No subcategories',
            default => 'None',
        };

        return [
            Field::text('name', 'Name')->required()->width(6),
            Field::select('category_id', 'Category', $categories)->required()->width(3)->live()->searchable('category')
                ->placeholder($categories === [] ? 'No categories yet' : 'Choose a category')
                ->hint($categories === [] ? self::NO_CATEGORIES : ''),
            Field::select('subcategory_id', 'Subcategory', $subcategories)->width(3)->searchable('subcategory')
                ->placeholder($noSubcategory)->disabled($subcategories === []),
            Field::text('short_description', 'Short description')->fullWidth()->hint('One or two lines at the top of the page.'),
            Field::textarea('about', 'About')->rows(4)->fullWidth(),
            Field::select('price_range', 'Price range', PriceRange::options())->width(4)->placeholder('Not shown'),
            ...($facilitiesText ? [Field::text('facilities', 'Facilities')->width(8)->placeholder('Dine-in, Takeaway, Family friendly')
                ->hint('Separate them with commas, up to '.PlaceRules::MAX_TAGS.'.')] : []),
            Field::checkbox('is_active', 'Active')->width(4),
        ];
    }

    /** @return list<Field> */
    private static function address(): array
    {
        return [
            Field::text('address_line', 'Address')->required()->fullWidth()->placeholder('Shop or building number, street'),
            Field::text('area', 'Area / locality')->required()->width(6),
            Field::text('city', 'City / village')->required()->width(6),
            Field::text('landmark', 'Landmark')->width(6),
            Field::text('district', 'District')->required()->width(6),
            Field::select('state', 'State', IndianStates::options())->required()->width(6),
            Field::text('pincode', 'Pincode')->required()->width(6)->live()->hint('Fills in the district and state when we know the pincode.'),
        ];
    }

    /** @return list<Field> */
    private static function hours(): array
    {
        $fields = [];

        foreach (PlaceData::DAYS as $weekday => $prefix) {
            $day = TradingHours::DAY_NAMES[$weekday];
            $fields[] = Field::time("{$prefix}_opens", "{$day} opens")->width(5);
            $fields[] = Field::time("{$prefix}_closes", "{$day} closes")->width(5);
            $fields[] = Field::checkbox("{$prefix}_closed", 'Closed')->width(2);
        }

        return $fields;
    }
}
