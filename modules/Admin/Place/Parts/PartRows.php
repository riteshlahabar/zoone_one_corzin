<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Parts;

use App\Livewire\Crud\Config\Field;
use Closure;

/** The fields of one list in the place form: a heading with Remove for each row, its fields, then the Add button. */
final class PartRows
{
    /**
     * @param  string  $noun  as in PlacePart::lists(), such as "product"
     * @param  mixed  $rows  form[<list>]
     * @param  Closure(string $path, array<string, mixed> $row): list<Field>  $fields  each key must start with "$path."
     * @return list<Field>
     */
    public static function fields(string $list, string $noun, mixed $rows, Closure $fields): array
    {
        $shown = [];
        $number = 0;

        foreach (is_array($rows) ? $rows : [] as $key => $row) {
            $path = "{$list}.{$key}";
            $shown[] = Field::view("{$path}.row", ucfirst($noun).' '.(++$number), 'admin::place.part-row')->fullWidth();
            array_push($shown, ...$fields($path, (array) $row));
        }

        $shown[] = Field::view($list, '', 'admin::place.part-add')->fullWidth();

        return $shown;
    }
}
