<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use App\Models\SellerDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * A store with no Storefront cover shows its KYC "Shop photograph" on the
 * customer storefront, through /stores/{id}/photo. Only that paper type, only
 * an image, only for a trading store; anything else is the placeholder.
 */
final class StoreShopPhotoSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->buildApprovedStore('smoke-shop-photo');
    }

    private function paper(SellerDocumentType $type, string $mime, string $name): SellerDocument
    {
        $path = "seller-documents/{$this->store->id}/{$name}";
        Storage::disk('local')->put($path, 'bytes-'.$name);

        return SellerDocument::query()->create([
            'seller_account_id' => $this->store->seller_account_id, 'type' => $type->value, 'original_name' => $name,
            'path' => $path, 'mime' => $mime, 'size_bytes' => 10,
        ]);
    }

    public function test_a_store_without_a_cover_uses_its_shop_photograph(): void
    {
        $paper = $this->paper(SellerDocumentType::ShopPhoto, 'image/png', 'shop.png');

        $url = route('customer.store.photo', ['id' => $this->store->id, 'v' => $paper->id]);
        $this->assertSame($url, $this->store->fresh()->coverUrl());

        $this->get(route('customer.store', ['id' => $this->store->id]))->assertOk()->assertSee($url, false);

        $response = $this->get($url)->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('bytes-shop.png', $response->streamedContent());
    }

    public function test_a_browser_keeps_the_photo_but_never_past_the_checks(): void
    {
        $paper = $this->paper(SellerDocumentType::ShopPhoto, 'image/png', 'shop.png');
        $plain = route('customer.store.photo', ['id' => $this->store->id]);

        $versioned = $this->get($plain.'?v='.$paper->id)->assertOk();
        $this->assertStringContainsString('max-age=2592000', (string) $versioned->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $versioned->headers->get('Cache-Control'));

        // Any other address is asked for each time, and answered without the file.
        $first = $this->get($plain.'?v=0')->assertOk();
        $this->assertStringContainsString('no-cache', (string) $first->headers->get('Cache-Control'));
        $etag = ['If-None-Match' => (string) $first->headers->get('ETag')];
        $this->get($plain, $etag)->assertStatus(304);

        // The checks come first: a store that stopped trading gives nothing, whatever the browser holds.
        $this->store->forceFill(['status' => SellerStatus::Pending->value])->save();
        $this->get($plain, $etag)->assertRedirect(asset('assets/customer/placeholder.svg'));
    }

    public function test_a_set_cover_still_wins(): void
    {
        $this->store->forceFill(['cover_path' => "stores/{$this->store->id}/cover-abc123.webp"])->save();

        $this->assertStringEndsWith('stores/'.$this->store->id.'/cover-abc123.webp', (string) $this->store->fresh()->coverUrl());
    }

    public function test_other_papers_pdfs_and_hidden_stores_are_never_streamed(): void
    {
        $url = route('customer.store.photo', ['id' => $this->store->id]);
        $placeholder = asset('assets/customer/placeholder.svg');

        // No shop photo: other KYC papers (here a PAN image) are never shown.
        SellerDocument::query()->where('seller_account_id', $this->store->seller_account_id)->where('type', SellerDocumentType::ShopPhoto->value)->delete();
        $this->paper(SellerDocumentType::PanCardFront, 'image/png', 'pan.png');
        $this->get($url)->assertRedirect($placeholder);

        // A PDF shop photo is not an image.
        $this->paper(SellerDocumentType::ShopPhoto, 'application/pdf', 'shop.pdf');
        $this->get($url)->assertRedirect($placeholder);

        // A store that is not trading shows nothing.
        $this->paper(SellerDocumentType::ShopPhoto, 'image/jpeg', 'shop.jpg');
        $this->get($url)->assertOk();
        $this->store->forceFill(['status' => SellerStatus::Pending->value])->save();
        $this->get($url)->assertRedirect($placeholder);
    }
}
