<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Account\KycChecklist;
use Modules\Seller\Account\KycPaperState;
use Modules\Seller\Account\Livewire\KycDocuments;
use Modules\Seller\Auth\Livewire\ApprovalStatus;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * KYC is compulsory (09-12-2026). A pending seller must see, on the status
 * page and the KYC screen, that it is compulsory, where each of the three
 * required papers stands, and that the store cannot sell until all three are
 * verified. The states come from KycRequirement, the rule approval enforces.
 *
 *   php artisan test --filter=SellerKycRequirementSmokeTest
 */
final class SellerKycRequirementSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-kyc-req');

        // Back to a fresh applicant: pending, no papers.
        $this->store->documents()->delete();
        $this->store->forceFill(['status' => SellerStatus::Pending->value])->save();
    }

    public function test_each_required_paper_reports_missing_awaiting_or_verified(): void
    {
        $this->paper(SellerDocumentType::PanCard, verified: true);
        $this->paper(SellerDocumentType::Aadhaar, verified: false);

        $states = collect(app(KycChecklist::class)->requiredStates($this->store))
            ->mapWithKeys(fn (array $row) => [$row['type']->value => $row['state']]);

        $this->assertSame(KycPaperState::Verified, $states['pan_card']);
        $this->assertSame(KycPaperState::Awaiting, $states['aadhaar']);
        $this->assertSame(KycPaperState::Missing, $states['bank_proof']);
        $this->assertSame(
            [SellerDocumentType::BankProof],
            app(KycChecklist::class)->missingRequired($this->store),
        );
    }

    public function test_the_status_page_says_kyc_is_compulsory_and_blocks_selling(): void
    {
        $this->paper(SellerDocumentType::Aadhaar, verified: false);

        Livewire::actingAs($this->owner)->test(ApprovalStatus::class)
            ->assertSee('KYC is compulsory')
            ->assertSee('Your store cannot start selling yet.')
            ->assertSee('Not uploaded')
            ->assertSee('Uploaded — awaiting verification')
            ->assertSee('Upload KYC documents');
    }

    public function test_the_kyc_screen_shows_the_same_requirement(): void
    {
        Livewire::actingAs($this->owner)->test(KycDocuments::class)
            ->assertSee('KYC is compulsory')
            ->assertSee('Your store cannot start selling yet.')
            ->assertSee('Still to upload:');
    }

    public function test_all_three_verified_leaves_only_the_final_review(): void
    {
        $this->giveVerifiedKyc($this->store);

        Livewire::actingAs($this->owner)->test(ApprovalStatus::class)
            ->assertSee('All required papers are verified.')
            ->assertSee('waiting on the final review')
            ->assertDontSee('Your store cannot start selling yet.')
            ->assertDontSee('Upload KYC documents');
    }

    private function paper(SellerDocumentType $type, bool $verified): void
    {
        $this->store->documents()->create([
            'type' => $type->value,
            'original_name' => $type->value.'.pdf',
            'path' => 'kyc/fixture-'.$type->value.'.pdf',
            'mime' => 'application/pdf',
            'size_bytes' => 1024,
        ])->forceFill(['verified_at' => $verified ? now() : null])->save();
    }
}
