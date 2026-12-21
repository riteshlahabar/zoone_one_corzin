<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\RejectSellerDocumentAction;
use App\Actions\Seller\VerifySellerDocumentAction;
use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Support\KycRequirement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Seller\Account\KycChecklist;
use Modules\Seller\Account\KycPaperState;
use Modules\Seller\Auth\Livewire\ApprovalStatus;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\TestCase;

/**
 * KYC is compulsory (09-12-2026). A pending seller must see, on the status
 * page, that it is compulsory, where each of the four required papers stands
 * (Aadhaar front and back, PAN card, bank proof), and that the store cannot sell
 * until all are verified. The states come from KycRequirement, the rule approval enforces.
 *
 *   php artisan test --filter=SellerKycRequirementSmokeTest
 */
final class SellerKycRequirementSmokeTest extends TestCase
{
    use BuildsASellerStore, MakesAnAdmin, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildApprovedStore('smoke-kyc-req');

        // Back to a fresh applicant: pending, no papers.
        $this->store->documents()->delete();
        $this->store->forceFill(['status' => SellerStatus::Pending->value])->save();
        $this->store->account->forceFill(['status' => SellerStatus::Pending->value])->save();
    }

    /** The required set: both sides of Aadhaar, the PAN card, and bank proof. */
    public function test_the_required_set_is_both_sides_of_aadhaar_the_pan_card_and_bank_proof(): void
    {
        $this->assertSame(
            ['aadhaar_front', 'aadhaar_back', 'pan_card_front', 'bank_proof'],
            array_map(fn (SellerDocumentType $type) => $type->value, SellerDocumentType::required()),
        );
    }

    public function test_each_required_paper_reports_missing_awaiting_rejected_or_verified(): void
    {
        $this->paper(SellerDocumentType::PanCardFront, verified: true);
        $this->paper(SellerDocumentType::AadhaarFront, verified: false);
        $this->paper(SellerDocumentType::AadhaarBack, verified: false);
        app(RejectSellerDocumentAction::class)->handle(
            $this->store->documents()->where('type', 'aadhaar_back')->sole(),
            'Blurred photo.',
            $this->anAdmin(),
        );

        $states = collect(app(KycChecklist::class)->requiredStates($this->store))
            ->mapWithKeys(fn (array $row) => [$row['type']->value => $row['state']]);

        $this->assertSame(KycPaperState::Verified, $states['pan_card_front']);
        $this->assertSame(KycPaperState::Awaiting, $states['aadhaar_front']);
        $this->assertSame(KycPaperState::Rejected, $states['aadhaar_back']);
        $this->assertArrayNotHasKey('pan_card_back', $states->all());
        $this->assertSame(KycPaperState::Missing, $states['bank_proof']);
    }

    /** Front alone no longer satisfies the gate: approval waits for the back. */
    public function test_approval_is_blocked_until_both_sides_of_aadhaar_are_verified(): void
    {
        foreach (SellerDocumentType::required() as $type) {
            $this->paper($type, verified: $type !== SellerDocumentType::AadhaarBack);
        }

        $this->assertFalse(app(KycRequirement::class)->isMet($this->store));
        $this->assertSame(
            [SellerDocumentType::AadhaarBack],
            array_map(fn (array $row) => $row['type'], app(KycRequirement::class)->unmet($this->store)),
        );

        app(VerifySellerDocumentAction::class)->handle($this->store->documents()->where('type', 'aadhaar_back')->sole(), true, $this->anAdmin());
        $this->assertTrue(app(KycRequirement::class)->isMet($this->store));
    }

    /** An old PAN back, waiting or rejected, holds nothing up and is not shown to the seller. */
    public function test_an_old_pan_back_never_blocks_and_never_approves(): void
    {
        $this->giveVerifiedKyc($this->store);
        $this->paper(SellerDocumentType::PanCardBack, verified: false);
        $this->assertFalse($this->store->hasPendingKyc());

        app(RejectSellerDocumentAction::class)->handle(
            $this->store->documents()->where('type', 'pan_card_back')->sole(),
            'Blurred back.',
            $this->anAdmin(),
        );

        $this->assertTrue(app(KycRequirement::class)->isMet($this->store));
        $this->assertFalse($this->store->hasPendingKyc());
        // The admin's approval is still needed.
        $this->assertSame(SellerStatus::Pending, $this->store->account->fresh()->status);
        $this->assertFalse(app(KycRequirement::class)->allowsTrading($this->store->fresh()));

        Livewire::actingAs($this->owner)->test(ApprovalStatus::class)
            ->assertSee('All required papers are verified.')
            ->assertDontSee('PAN card — back')->assertDontSee('pan_card_back.pdf')->assertDontSee('Rejected');
    }

    /** The PHP rule and the storefront's SQL rule agree that it does not count. */
    public function test_an_approved_store_trades_whatever_its_old_pan_back_says(): void
    {
        $this->giveVerifiedKyc($this->store);
        $this->paper(SellerDocumentType::PanCardBack, verified: false);
        $this->store->forceFill(['status' => SellerStatus::Approved->value])->save();
        $this->store->account->forceFill(['status' => SellerStatus::Approved->value])->save();

        $this->assertTrue(app(KycRequirement::class)->allowsTrading($this->store->fresh()));

        $met = Seller::query()->whereKey($this->store->id);
        app(KycRequirement::class)->constrainToMet($met);
        $this->assertTrue($met->exists());
    }

    /** Old one-file Aadhaar / PAN rows become the front, verification kept. */
    public function test_the_migration_moves_old_aadhaar_and_pan_rows_to_the_front(): void
    {
        foreach (['aadhaar' => true, 'pan_card' => false] as $old => $verified) {
            DB::table('seller_documents')->insert([
                'seller_account_id' => $this->store->seller_account_id, 'type' => $old, 'original_name' => "{$old}.pdf",
                'path' => "kyc/{$old}.pdf", 'mime' => 'application/pdf', 'size_bytes' => 10,
                'verified_at' => $verified ? now() : null, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        (require database_path('migrations/2026_12_10_200001_split_kyc_identity_documents_by_side.php'))->up();

        $this->assertSame(
            ['aadhaar_front', 'pan_card_front'],
            DB::table('seller_documents')->orderBy('type')->pluck('type')->all(),
        );
        $this->assertNotNull(DB::table('seller_documents')->where('type', 'aadhaar_front')->value('verified_at'));
    }

    public function test_the_status_page_says_kyc_is_compulsory_and_blocks_selling(): void
    {
        $this->paper(SellerDocumentType::AadhaarFront, verified: false);

        Livewire::actingAs($this->owner)->test(ApprovalStatus::class)
            ->assertSee('Complete your KYC verification to create your first store and start selling on our marketplace.')
            ->assertSee('Not uploaded')
            ->assertSee('Uploaded — awaiting verification')
            ->assertSee('Complete KYC');
    }

    public function test_all_required_verified_leaves_only_the_final_review(): void
    {
        $this->giveVerifiedKyc($this->store);

        Livewire::actingAs($this->owner)->test(ApprovalStatus::class)
            ->assertSee('All required papers are verified.')
            ->assertSee('Your KYC documents are under review. You can create your store once your verification is approved.')
            ->assertDontSee('Complete KYC');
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
