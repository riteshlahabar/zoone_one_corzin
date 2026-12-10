<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HomeBannerLinkType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** One image in the storefront home hero. Written only by SaveHomeBannerAction. */
#[Fillable(['title', 'link_type', 'link_target_id', 'link_url', 'sort_order', 'is_active', 'starts_at', 'ends_at'])]
class HomeBanner extends Model
{
    protected function casts(): array
    {
        return [
            'link_type' => HomeBannerLinkType::class,
            'link_target_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function imageUrl(): string
    {
        return Storage::disk('public')->url((string) $this->image_path);
    }
}
