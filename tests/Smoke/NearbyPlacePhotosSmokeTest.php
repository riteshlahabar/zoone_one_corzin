<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\ApproveSellerAction;
use App\Enums\SellerDocumentType;
use App\Models\Seller;
use App\Models\SellerDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * `/places/{id}` shows the shop's own picture: its cover, else its shop
 * photograph, else the placeholder. The "also like" cards do the same.
 */
final class NearbyPlacePhotosSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    private const PLACEHOLDER = 'assets/customer/placeholder.svg';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->buildOrderFixture('place-photos');
    }

    public function test_the_cover_is_the_one_picture_with_its_small_copy_for_phones(): void
    {
        $cover = $this->giveCover($this->store);
        $small = str_replace('.webp', '.small.webp', $cover);
        $this->shopPhotograph($this->store);

        $gallery = $this->gallery();
        $this->assertStringContainsString('src="'.Storage::disk('public')->url($cover).'"', $gallery);
        $this->assertStringNotContainsString('srcset', $gallery);
        $this->assertSame(1, substr_count($gallery, '<img'));

        Storage::disk('public')->put($small, 'small');
        $this->assertStringContainsString('srcset="'.Storage::disk('public')->url($small).' 800w, '
            .Storage::disk('public')->url($cover).' 1920w"', $this->gallery());
    }

    public function test_without_a_cover_the_shop_photograph_is_shown(): void
    {
        $photo = $this->shopPhotograph($this->store);

        $gallery = $this->gallery();
        $this->assertStringContainsString('src="'.route('customer.store.photo', ['id' => $this->store->id, 'v' => $photo->id]).'"', $gallery);
        $this->assertStringNotContainsString(self::PLACEHOLDER, $gallery);
    }

    public function test_without_any_photo_the_placeholder_is_shown_once(): void
    {
        $this->assertSame(1, substr_count($this->gallery(), self::PLACEHOLDER));
    }

    public function test_a_related_card_shows_its_own_shops_small_cover(): void
    {
        $other = $this->relatedStore();
        $small = str_replace('.webp', '.small.webp', $this->giveCover($other));
        Storage::disk('public')->put($small, 'small');

        $this->assertStringContainsString('src="'.Storage::disk('public')->url($small).'"', $this->relatedCards());
    }

    public function test_a_related_card_without_a_photo_shows_the_placeholder(): void
    {
        $this->giveCover($this->store);
        $this->relatedStore();

        $this->assertStringContainsString(self::PLACEHOLDER, $this->relatedCards());
    }

    private function gallery(): string
    {
        return $this->section('gallery');
    }

    private function relatedCards(): string
    {
        return $this->section('related');
    }

    /** One section of the page, so a picture elsewhere on it cannot pass the test. */
    private function section(string $class): string
    {
        $html = (string) $this->get(route('customer.place', ['id' => $this->store->id]))->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<section class="'.$class.'">.*?</section>#s', $html, $match));

        return $match[0];
    }

    private function relatedStore(): Seller
    {
        $store = $this->makeRivalStore('place-photos');
        $this->giveVerifiedKyc($store);
        app(ApproveSellerAction::class)->handle($store, $this->marketplaceAdmin);
        $store->refresh()->forceFill(['is_published' => true])->save();

        return $store;
    }

    private function giveCover(Seller $store): string
    {
        $path = "stores/{$store->id}/cover-abc123.webp";
        Storage::disk('public')->put($path, 'cover');
        $store->forceFill(['cover_path' => $path])->save();

        return $path;
    }

    private function shopPhotograph(Seller $store): SellerDocument
    {
        $path = "seller-documents/{$store->id}/shop.png";
        Storage::disk('local')->put($path, 'shop');

        return SellerDocument::query()->create([
            'seller_account_id' => $store->seller_account_id, 'type' => SellerDocumentType::ShopPhoto->value,
            'original_name' => 'shop.png', 'path' => $path, 'mime' => 'image/png', 'size_bytes' => 4,
        ]);
    }
}
