<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A dropdown on the booking form, defined by admin for a service category.
 * `options` is a plain list of strings.
 */
#[Fillable(['category_id', 'label', 'options', 'is_required', 'position'])]
class BookingQuestion extends Model
{
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return list<string> */
    public function optionList(): array
    {
        return array_values(array_filter(
            array_map('strval', (array) $this->options),
            fn (string $option): bool => trim($option) !== '',
        ));
    }
}
