<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Pictures\DocumentStore;
use App\Pictures\ReducedPicture;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Repositories\Contracts\PageBannerRepositoryContract;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Repositories\Contracts\StoredPictureRepositoryContract;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class StoredPictureRepository implements StoredPictureRepositoryContract
{
    private const TARGETS = [
        'items.image_path', 'item_images.path', 'categories.image_path', 'coupons.image_path',
        'home_banners.image_path', 'home_banners.mobile_image_path', 'page_banners.image_path', 'page_banners.mobile_image_path',
        'sellers.logo_path', 'sellers.cover_path',
        'business_settings.logo_path', 'business_settings.footer_logo_path',
        'refund_requests.photo_path', 'seller_documents.path',
    ];

    public function __construct(
        private readonly HomeBannerRepositoryContract $banners,
        private readonly PageBannerRepositoryContract $pageBanners,
        private readonly BusinessSettingRepositoryContract $settings,
        private readonly ProductApprovalRepositoryContract $approvals,
    ) {}

    public function targets(): array
    {
        return self::TARGETS;
    }

    public function eachChunk(string $target, int $size, callable $callback): void
    {
        [$table, $column] = $this->split($target);

        DB::table($table)->select(['id', "{$column} as path"])->whereNotNull($column)->where($column, '!=', '')
            ->chunkById($size, $callback);
    }

    public function repoint(string $target, string $old, string $new, ReducedPicture $picture): int
    {
        [$table, $column] = $this->split($target);

        if ($table !== 'seller_documents') {
            return DB::table($table)->where($column, $old)->update([$column => $new]);
        }

        // A document row also describes its file.
        return DB::transaction(function () use ($table, $old, $new, $picture): int {
            $rows = DB::table($table)->where('path', $old)->get(['id', 'original_name']);

            foreach ($rows as $row) {
                DB::table($table)->where('id', $row->id)->update([
                    'path' => $new,
                    'original_name' => DocumentStore::nameFor((string) $row->original_name, $picture),
                    'mime' => $picture->mime(),
                    'size_bytes' => $picture->size(),
                ]);
            }

            return $rows->count();
        });
    }

    public function isUsed(string $path): bool
    {
        foreach (self::TARGETS as $target) {
            [$table, $column] = $this->split($target);

            if (DB::table($table)->where($column, $path)->exists()) {
                return true;
            }
        }

        // A product change waiting for approval names its photos inside its JSON.
        return $this->approvals->proposesPhoto($path);
    }

    public function forgetCached(): void
    {
        $this->banners->forget();
        $this->pageBanners->forget();
        $this->settings->forget();
    }

    /** @return array{0: string, 1: string} */
    private function split(string $target): array
    {
        if (! in_array($target, self::TARGETS, true)) {
            throw new InvalidArgumentException("Unknown picture target [{$target}].");
        }

        return explode('.', $target, 2);
    }
}
