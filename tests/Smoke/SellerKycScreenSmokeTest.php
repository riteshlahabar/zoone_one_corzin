<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\RejectSellerDocumentAction;
use App\Enums\BusinessType;
use App\Enums\SellerDocumentType;
use App\Models\SellerDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\KycDocuments;
use Modules\Seller\Store\Livewire\StoreView;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * How Account → KYC looks: the count of verified papers, worded buttons, a
 * photo's thumbnail from the private route, and the same row for a store's FSSAI licence.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerKycScreenSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->buildApprovedStore('smoke-kyc-screen', BusinessType::Food);
    }

    public function test_the_summary_counts_the_papers_as_they_stand(): void
    {
        $this->screen()->assertSee('5 of 5 required documents verified')->assertDontSee('1 rejected');

        $paper = $this->store->documents()->where('type', SellerDocumentType::BankProof->value)->sole();
        $paper->forceFill(['verified_at' => null])->save();
        app(RejectSellerDocumentAction::class)->handle($paper, 'The photo is blurred.', User::query()->where('email', 'smoke-kyc-screen-admin@zooneone.test')->sole());
        $this->store->documents()->where('type', SellerDocumentType::PanCardBack->value)->delete();

        $this->screen()->assertSee('3 of 5 required documents verified')
            ->assertSee('1 rejected')->assertSee('1 not uploaded')->assertSee('The photo is blurred.');
    }

    public function test_every_button_has_a_word_an_icon_and_a_label(): void
    {
        $html = $this->screen()->html();

        foreach (['View' => 'fa-eye', 'Edit' => 'fa-pen-to-square', 'Delete' => 'fa-trash-can'] as $word => $icon) {
            $this->assertStringContainsString('aria-label="'.$word.' Bank proof"', $html);
            $this->assertStringContainsString($icon, $html);
        }

        $this->assertStringContainsString('aria-label="Add GST certificate"', $html);
        $this->assertSame(0, substr_count($html, 'btn-sm'));
    }

    public function test_a_photo_thumbnail_comes_from_the_private_route_only(): void
    {
        $paper = $this->store->documents()->where('type', SellerDocumentType::AadhaarFront->value)->sole();
        $paper->forceFill(['mime' => 'image/jpeg', 'original_name' => 'front.jpg'])->save();
        $url = route('seller.kyc.document', ['document' => $paper->id]);

        $html = $this->screen()->html();

        $this->assertStringContainsString('<img src="'.$url.'"', $html);
        $this->assertStringNotContainsString($paper->path, $html);
        $this->assertStringNotContainsString('/storage/', $html);
    }

    public function test_a_stores_fssai_licence_is_shown_the_same_way(): void
    {
        $screen = Livewire::actingAs($this->owner)->test(StoreView::class, ['id' => $this->store->id])
            ->assertDontSeeHtml('data-fssai-status')
            ->set('fssaiFile', UploadedFile::fake()->create('licence.pdf', 40, 'application/pdf'))
            ->assertSee('Selected: licence.pdf')
            ->call('submitFssai')->assertHasNoErrors();

        $document = SellerDocument::query()->where('seller_id', $this->store->id)->sole();

        $screen->assertSeeHtml('data-fssai-status')->assertSee('Awaiting check')->assertSee('licence.pdf')
            ->assertSeeHtml('href="'.route('seller.kyc.document', ['document' => $document->id]).'"');
        $this->actingAs($this->owner)->get(route('seller.kyc.document', ['document' => $document->id]))->assertOk();
    }

    private function screen(): mixed
    {
        return Livewire::actingAs($this->owner)->test(KycDocuments::class);
    }
}
