<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PageBannerPage;
use App\Support\BannerImagePath;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One landing page's top banner: desktop image, optional mobile image, on/off. Written only by the Banner actions. */
#[Fillable(['page', 'is_active'])]
class PageBanner extends Model
{
    protected function casts(): array
    {
        return [
            'page' => PageBannerPage::class,
            'is_active' => 'boolean',
        ];
    }

    public function imageUrl(): ?string
    {
        return blank($this->image_path) ? null : BannerImagePath::urlOrPlaceholder($this->image_path);
    }

    /** Null when phones use the desktop image. */
    public function mobileImageUrl(): ?string
    {
        return blank($this->mobile_image_path) ? null : BannerImagePath::urlOrPlaceholder($this->mobile_image_path);
    }
}
