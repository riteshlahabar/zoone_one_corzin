<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttributeInputType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An admin-defined attribute of one marketplace subcategory (points 14, 49),
 * such as RAM for Mobile Phones. Named CatalogAttribute because Eloquent
 * already has an Attribute class.
 */
#[Fillable(['category_id', 'name', 'input_type', 'is_required', 'is_variation', 'sort_order'])]
class CatalogAttribute extends Model
{
    protected $table = 'attributes';

    protected function casts(): array
    {
        return [
            'input_type' => AttributeInputType::class,
            'is_required' => 'boolean',
            'is_variation' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** The subcategory this attribute belongs to. */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(AttributeOption::class, 'attribute_id')->orderBy('sort_order')->orderBy('id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(ItemAttributeValue::class, 'attribute_id');
    }
}
