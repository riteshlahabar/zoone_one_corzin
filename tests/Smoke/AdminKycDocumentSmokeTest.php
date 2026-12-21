<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerDocumentType;
use App\Enums\UserRole;
use App\Models\SellerDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerReview;
use Tests\Smoke\Concerns\BuildsARivalKycDocument;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Admin KYC viewer: every required side is listed, and one paper can be
 * rejected with a reason, scoped to the seller under review.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminKycDocumentSmokeTest extends TestCase
{
    use BuildsARivalKycDocument, BuildsASellerStore, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-admin-kyc');

        $this->admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
    }

    public function test_the_viewer_lists_both_sides_of_aadhaar_and_the_pan_card(): void
    {
        Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])
            ->assertSee('Aadhaar card — front')->assertSee('Aadhaar card — back')
            ->assertSee('PAN card')->assertDontSee('PAN card — back')
            ->assertSee('Bank proof');
    }

    public function test_a_document_is_rejected_with_a_reason(): void
    {
        $document = $this->paper(SellerDocumentType::AadhaarBack);
        $document->forceFill(['verified_at' => null])->save();

        $screen = Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])
            ->call('askRejectDocument', $document->id)
            ->assertSet('rejectingDocumentId', $document->id)
            ->call('rejectDocument')
            ->assertHasErrors(['documentReason' => 'required']);

        $screen->set('documentReason', 'The address side is blurred.')
            ->call('rejectDocument')
            ->assertHasNoErrors()
            ->assertSee('Rejected');

        $document->refresh();
        $this->assertTrue($document->isRejected());
        $this->assertSame('The address side is blurred.', $document->rejection_reason);
    }

    public function test_another_sellers_document_cannot_be_rejected_from_this_review(): void
    {
        $rival = $this->buildRivalDocument();

        Livewire::actingAs($this->admin)->test(SellerReview::class, ['id' => $this->store->id])
            ->call('askRejectDocument', $rival->id)
            ->assertSet('rejectingDocumentId', null)
            ->set('rejectingDocumentId', $rival->id)
            ->set('documentReason', 'Trying another store.')
            ->call('rejectDocument');

        $this->assertNull($rival->fresh()->rejected_at);
    }

    private function paper(SellerDocumentType $type): SellerDocument
    {
        return $this->store->documents()->where('type', $type->value)->sole();
    }
}
