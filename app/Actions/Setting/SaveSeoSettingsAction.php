<?php

declare(strict_types=1);

namespace App\Actions\Setting;

use App\Models\SeoSetting;
use App\Repositories\Contracts\SeoSettingRepositoryContract;
use Illuminate\Support\Facades\Log;

/** Writes the single SEO settings row. Input is validated by the screen. */
final class SaveSeoSettingsAction
{
    public function __construct(
        private readonly SeoSettingRepositoryContract $settings,
    ) {}

    public function handle(string $title, string $description, ?string $keywords): SeoSetting
    {
        $row = $this->settings->stored() ?? new SeoSetting;

        $row->fill([
            'title' => trim($title),
            'description' => trim($description),
            'keywords' => filled($keywords) ? trim($keywords) : null,
        ])->save();

        $this->settings->forget();

        Log::info('SEO settings saved.', ['admin_id' => auth()->id()]);

        return $row;
    }
}
