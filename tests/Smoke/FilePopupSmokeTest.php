<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\RefundReason;
use App\Enums\SellerDocumentType;
use App\Models\ItemImage;
use App\Models\RefundRequest;
use App\Models\SellerDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Admin\Refund\Livewire\RefundRequestReview;
use Modules\Customer\Order\Livewire\OrderReturns;
use Modules\Seller\Account\Livewire\KycDocuments;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Order\Livewire\RefundRequests;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * Pictures and documents open in the shared popup on the same page
 * (public/assets/js/zooneone-viewer.js), never in a new tab, and the private
 * ones still come only from the routes that check who is asking.
 */
final class FilePopupSmokeTest extends TestCase
{
    use DrivesCustomerOrders, RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->buildOrderFixture('smoke-popup');
    }

    public function test_no_screen_opens_a_picture_or_document_in_a_new_tab(): void
    {
        $views = collect([base_path('modules'), resource_path('views')])
            ->flatMap(fn (string $folder) => File::allFiles($folder))
            ->filter(fn ($file): bool => str_ends_with($file->getFilename(), '.blade.php'));
        $this->assertGreaterThan(100, $views->count());

        foreach ($views as $file) {
            preg_match_all('#<(?:a|x-[\w.\-]+)\b(?:[^>]|(?<=[-=])>)*target="_blank"(?:[^>]|(?<=[-=])>)*>#', $file->getContents(), $links);

            foreach ($links[0] as $link) {
                $this->assertDoesNotMatchRegularExpression('#data-viewer|photo|document|imageUrl|logoUrl|coverUrl|temporaryUrl#i', $link, $file->getPathname());
            }
        }
    }

    public function test_both_layouts_load_the_viewer(): void
    {
        $this->get(route('customer.home'))->assertOk()->assertSee('zooneone-viewer.js', false)->assertSee('zooneone-viewer.css', false);
        $this->actingAs($this->owner)->get(route('seller.kyc'))->assertOk()->assertSee('zooneone-viewer.js', false)->assertSee('zooneone-viewer.css', false);
    }

    public function test_a_thumbnail_links_to_its_own_picture_and_escapes_its_title(): void
    {
        $html = Blade::render('<x-viewer.thumb :src="$src" :title="$title" group="g" class="rounded" />', ['src' => '/p.png?a=1&b=2', 'title' => 'a"><script>x</script> & b']);

        $this->assertStringContainsString('href="/p.png?a=1&amp;b=2"', $html);
        $this->assertStringContainsString('data-viewer="a&quot;&gt;&lt;script&gt;x&lt;/script&gt; &amp; b"', $html);
        $this->assertStringContainsString('data-viewer-group="g"', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringNotContainsString('_blank', $html);
    }

    public function test_seller_kyc_photos_and_pdfs_open_in_the_popup(): void
    {
        $photo = $this->paper(SellerDocumentType::AadhaarFront, 'front"><i>.png', 'image/png', base64_decode(self::PNG));
        $pdf = $this->paper(SellerDocumentType::PanCardFront, 'pan.pdf', 'application/pdf', "%PDF-1.4\n%%EOF\n");

        $html = Livewire::actingAs($this->owner)->test(KycDocuments::class)->html();

        foreach ([[$photo, 'image'], [$pdf, 'pdf']] as [$paper, $kind]) {
            $url = preg_quote(route('seller.kyc.document', ['document' => $paper->id]), '#');
            // The thumbnail and the View button.
            $this->assertSame(2, preg_match_all('#<a\b[^>]*href="'.$url.'"[^>]*data-viewer-type="'.$kind.'"#', $html));
        }
        $this->assertStringNotContainsString('target="_blank"', $html);
        $this->assertStringNotContainsString('front"><i>', $html);
    }

    public function test_refund_photos_open_in_the_popup_for_the_seller_and_the_admin(): void
    {
        $request = $this->refundWithPhoto();

        Livewire::actingAs($this->owner)->test(RefundRequests::class)
            ->assertSeeHtml('href="'.route('seller.order.refund-photo', ['id' => $request->id]).'" aria-label="View photo" data-viewer="')
            ->assertDontSeeHtml('target="_blank"');

        Livewire::actingAs($this->marketplaceAdmin)->test(RefundRequestReview::class, ['id' => $request->id])
            ->assertSeeHtml('href="'.route('admin.refund.photo', ['id' => $request->id]).'"')
            ->assertSeeHtml('data-viewer="Customer’s photo')
            ->assertDontSeeHtml('target="_blank"');
    }

    public function test_the_customers_own_photo_preview_opens_in_the_popup(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        $this->walkToDelivered($order);

        Livewire::actingAs($this->customer)->test(OrderReturns::class, ['id' => $order->id])
            ->set('photo', UploadedFile::fake()->image('box.jpg'))
            ->assertSeeHtml('data-viewer="Selected photo"');
    }

    public function test_item_photos_open_in_the_popup_in_the_list_and_on_the_product_page(): void
    {
        $item = $this->makePublishedItem();
        Storage::disk('public')->put('items/a.jpg', 'x');
        Storage::disk('public')->put('items/b.jpg', 'x');
        $item->forceFill(['image_path' => 'https://pics.example/a.jpg'])->save();
        ItemImage::query()->create(['item_id' => $item->id, 'path' => 'https://pics.example/b.jpg', 'position' => 1]);

        Livewire::actingAs($this->owner)->test(ItemList::class)
            ->assertSeeHtml('href="https://pics.example/a.jpg"')
            ->assertSeeHtml('data-viewer="'.$item->name.'"');

        $this->get($item->fresh()->publicUrl())->assertOk()
            ->assertSee('data-viewer-items="'.e(json_encode(['https://pics.example/a.jpg', 'https://pics.example/b.jpg'])).'"', false);
    }

    public function test_private_files_open_on_our_pages_only_and_are_never_cached(): void
    {
        $paper = $this->paper(SellerDocumentType::PanCardFront, 'pan.pdf', 'application/pdf', "%PDF-1.4\n%%EOF\n");
        $request = $this->refundWithPhoto();

        $this->actingAs($this->owner);
        $this->assertPrivateInline($this->get(route('seller.kyc.document', ['document' => $paper->id])), 'application/pdf');
        $this->assertPrivateInline($this->get(route('seller.order.refund-photo', ['id' => $request->id])), 'image/png');
        $this->actingAs($this->marketplaceAdmin);
        $this->assertPrivateInline($this->get(route('admin.refund.photo', ['id' => $request->id])), 'image/png');
    }

    public function test_nobody_else_can_open_a_private_file(): void
    {
        $paper = $this->paper(SellerDocumentType::PanCardFront, 'pan.pdf', 'application/pdf', "%PDF-1.4\n%%EOF\n");
        $request = $this->refundWithPhoto();
        $mine = [route('seller.kyc.document', ['document' => $paper->id]), route('seller.order.refund-photo', ['id' => $request->id])];
        $admins = [
            route('admin.refund.photo', ['id' => $request->id]),
            route('admin.vendor.document', ['account' => $this->store->seller_account_id, 'document' => $paper->id]),
        ];

        foreach ([...$mine, ...$admins] as $url) {
            $this->get($url)->assertRedirect();     // signed out: to a sign-in page
        }
        foreach ([...$mine, ...$admins] as $url) {
            $this->assertContains($this->actingAs($this->customer)->get($url)->getStatusCode(), [302, 403, 404], $url);
        }

        $rival = $this->makeRivalStore('smoke-popup');
        $this->actingAs($rival->account->owner);
        foreach ([...$mine, ...$admins] as $url) {
            $this->assertContains($this->get($url)->getStatusCode(), [302, 403, 404], $url);
        }
    }

    private function assertPrivateInline(TestResponse $response, string $mime): void
    {
        $response->assertOk();
        $headers = $response->headers;
        $this->assertSame($mime, $headers->get('Content-Type'));
        $this->assertStringStartsWith('inline', (string) $headers->get('Content-Disposition'));
        $this->assertSame('SAMEORIGIN', $headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', (string) $headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $headers->get('Cache-Control'));
    }

    private function paper(SellerDocumentType $type, string $name, string $mime, string $bytes): SellerDocument
    {
        $paper = $this->store->documents()->where('type', $type->value)->sole();
        $path = 'kyc/'.$type->value.'.bin';
        Storage::disk('local')->put($path, $bytes);
        $paper->forceFill(['path' => $path, 'original_name' => $name, 'mime' => $mime])->save();

        return $paper;
    }

    private function refundWithPhoto(): RefundRequest
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        Storage::disk('local')->put('refund-photos/1/box.png', base64_decode(self::PNG));
        $request = new RefundRequest([
            'order_id' => $order->id, 'customer_id' => $this->customer->id, 'seller_id' => $this->store->id,
            'reason' => RefundReason::Damaged->value, 'note' => 'The box arrived crushed.',
        ]);
        $request->forceFill(['photo_path' => 'refund-photos/1/box.png'])->save();

        return $request;
    }
}
