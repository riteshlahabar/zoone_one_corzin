<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Parts;

use App\Livewire\Crud\Config\Field;
use App\Models\Place;

/**
 * What the place form asks only for a category of one business type, such as a
 * petrol pump's fuel prices. Registered in PlaceParts; HoldsPlaceParts keeps
 * its values in `form` with the rest, so field keys must not be used by the
 * place itself (PlaceFormFields). $form is all of it, with `place_id`: the place
 * being edited, or null.
 *
 * A list such as products is held as `form[<list>][<row key>]`. A row may have
 * `id` (a saved row; sent back by the browser, so look it up within the place),
 * `photo` (a new upload), `photo_url` (from load() only: the saved photo) and
 * `remove_photo`.
 */
interface PlacePart
{
    /** @return array<string, array{noun: string, max: int}> each list, what one row is called and how many it may have */
    public function lists(): array;

    /**
     * Shown right after the "Place" section. PartRows::fields() draws a list.
     *
     * @param  array<string, mixed>  $form
     * @return list<array{title: string, fields: list<Field>, description?: ?string, icon?: ?string}>
     */
    public function sections(array $form): array;

    /** @return array<string, mixed> the values of a new place, without its lists */
    public function blank(): array;

    /** @return array<string, mixed> a new row of this list */
    public function blankRow(string $list): array;

    /** @return array<string, mixed> the values of a saved place; each list as a plain list of rows */
    public function load(Place $place): array;

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed> by full key, such as `form.products.*.name`
     */
    public function rules(array $form): array;

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, string>
     */
    public function messages(array $form): array;

    /**
     * After the place itself is saved, in the same transaction, with checked values.
     *
     * @param  array<string, mixed>  $form
     * @param  array<string, list<int>>  $removed  list => ids of the saved rows taken out of the form
     */
    public function save(Place $place, array $form, array $removed): void;
}
