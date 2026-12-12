<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HomeBannerLinkType;
use App\Support\BannerImagePath;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One storefront home hero banner: desktop image, optional mobile image, link, order, on/off. Written only by SaveHomeBannerAction. */
#[Fillable(['link_type', 'link_target_id', 'link_url', 'sort_order', 'is_active'])]
class HomeBanner extends Model
{
    protected function casts(): array
    {
        return [
            'link_type' => HomeBannerLinkType::class,
            'link_target_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** The desktop image (always set). */
    public function imageUrl(): string
    {
        return BannerImagePath::urlOrPlaceholder($this->image_path);
    }

    /** The optional mobile image; null when phones use the desktop image. */
    public function mobileImageUrl(): ?string
    {
        return blank($this->mobile_image_path) ? null : BannerImagePath::urlOrPlaceholder($this->mobile_image_path);
    }
}
