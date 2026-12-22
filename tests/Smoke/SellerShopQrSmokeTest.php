<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\User;
use App\ShopQr\QrPng;
use chillerlan\QRCode\QRCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\ReadsTheSidebar;
use Tests\TestCase;

/**
 * Account → Shop QR Code: the seller's own store only, on the site's
 * configured address whatever host the request came in on.
 *
 *   php artisan test --filter=SellerShopQrSmokeTest
 */
final class SellerShopQrSmokeTest extends TestCase
{
    use BuildsASellerStore, ReadsTheSidebar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://www.zooneone.com/']);
        $this->buildApprovedStore('shop-qr');
    }

    public function test_the_page_shows_the_stores_public_link_and_its_menu_entry(): void
    {
        $html = (string) $this->actingAs($this->owner)
            ->get('http://preview.example/seller/shop-qr')
            ->assertOk()
            ->assertSee('Smoke Kitchen')
            ->assertSee($this->publicUrl($this->store))
            ->assertDontSee('data-shop-qr-not-live', false)
            ->getContent();

        $this->assertSame(['Shop QR Code'], $this->activeSidebarLabels($html));
    }

    public function test_a_store_customers_cannot_see_gets_a_note(): void
    {
        $this->store->forceFill(['is_published' => false])->save();

        $this->actingAs($this->owner)->get(route('seller.shop-qr'))
            ->assertOk()
            ->assertSee('data-shop-qr-not-live', false);
    }

    public function test_the_png_carries_the_configured_address(): void
    {
        $response = $this->actingAs($this->owner)
            ->get('http://preview.example/seller/shop-qr/png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'attachment; filename="shop-qr-smoke-kitchen-'.$this->store->id.'.png"');

        $png = (string) $response->getContent();

        $this->assertGreaterThanOrEqual(1000, getimagesizefromstring($png)[0]);
        $this->assertSame($this->publicUrl($this->store), $this->decode($png));
    }

    public function test_the_poster_is_a_pdf(): void
    {
        $this->store->forceFill(['store_name' => '<b>"Tom" & Co</b>'])->save();

        $response = $this->actingAs($this->owner)->get(route('seller.shop-qr.pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
        $this->assertMatchesRegularExpression(
            '/^attachment; filename="shop-qr-[a-z0-9-]+\.pdf"$/',
            (string) $response->headers->get('Content-Disposition'),
        );
    }

    public function test_another_sellers_store_in_the_session_is_ignored(): void
    {
        $theirs = $this->anotherSellersStore();
        $session = ['seller.store_id' => $theirs->id];

        $this->actingAs($this->owner)->withSession($session)->get(route('seller.shop-qr'))
            ->assertOk()
            ->assertSee($this->publicUrl($this->store))
            ->assertDontSee('Their Shop');

        $png = (string) $this->withSession($session)->get(route('seller.shop-qr.png'))->assertOk()->getContent();
        $this->assertSame($this->publicUrl($this->store), $this->decode($png));
    }

    public function test_a_guest_and_an_unapproved_seller_get_no_code(): void
    {
        foreach (['seller.shop-qr', 'seller.shop-qr.png', 'seller.shop-qr.pdf'] as $name) {
            $this->get(route($name))->assertRedirect(route('seller.login'));
        }

        $pending = $this->anotherSellersStore()->owner;

        foreach (['seller.shop-qr', 'seller.shop-qr.png', 'seller.shop-qr.pdf'] as $name) {
            $this->actingAs($pending)->get(route($name))->assertRedirect(route('seller.status'));
        }
    }

    public function test_the_code_is_black_on_white_with_a_quiet_zone(): void
    {
        $image = imagecreatefromstring(app(QrPng::class)->render('https://www.zooneone.com/stores/1'));
        $isDark = fn (int $x, int $y): bool => imagecolorsforindex($image, imagecolorat($image, $x, $y))['red'] < 50;

        // White margin up to the corner square, then the square's seven-module top edge.
        for ($margin = 0; ! $isDark($margin, $margin); $margin++);
        for ($end = $margin; $isDark($end, $margin); $end++);

        $this->assertSame(4 * intdiv($end - $margin, 7), $margin);
    }

    private function publicUrl(Seller $store): string
    {
        return 'https://www.zooneone.com/stores/'.$store->id;
    }

    private function decode(string $png): string
    {
        return (new QRCode)->readFromBlob($png)->data;
    }

    private function anotherSellersStore(): Seller
    {
        $user = User::query()->create([
            'name' => 'Other Seller',
            'email' => 'other-seller@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        $store = $this->store->replicate(['seller_account_id'])->forceFill([
            'user_id' => $user->id,
            'seller_account_id' => null,
            'store_name' => 'Their Shop',
            'slug' => 'their-shop',
            'status' => SellerStatus::Pending,
        ]);
        $store->save();

        // replicate() keeps the loaded relations: fresh() so owner is this store's, not the original's.
        return $store->fresh();
    }
}
