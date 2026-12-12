<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerDocumentType;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\KycRequirement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\KycDocuments;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Aadhaar / PAN back sides became required on 11-12-2026. A store approved
 * before that (kyc_back_sides_waived) keeps trading on its front sides; every
 * other store needs all five papers verified.
 */
final class KycBackSidesGrandfatherSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2026_12_11_700001_add_kyc_back_sides_waived_to_sellers_table.php';

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('kyc-grandfather');
        $this->item = $this->makePublishedItem('Rice', '60');

        // The pre-change shape: fronts and bank proof verified, no back sides.
        $this->store->documents()
            ->whereIn('type', [SellerDocumentType::AadhaarBack->value, SellerDocumentType::PanCardBack->value])
            ->delete();
    }

    public function test_a_store_approved_before_the_change_keeps_trading(): void
    {
        $this->store->account->forceFill(['kyc_back_sides_waived' => true])->save();

        $this->assertTrue(app(KycRequirement::class)->allowsTrading($this->store->fresh()));
        $this->assertNotNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));
        $this->assertNotNull(app(ItemRepositoryContract::class)->findPubliclyListed((int) $this->item->id));

        // Its KYC page still offers the back sides as rows to upload.
        Livewire::actingAs($this->owner)->test(KycDocuments::class)
            ->assertSee('data-kyc-row="aadhaar_back"', false)
            ->assertSee('data-kyc-row="pan_card_back"', false)
            ->assertSee('Not uploaded');
    }

    public function test_a_store_without_the_waiver_needs_both_sides(): void
    {
        $this->assertFalse(app(KycRequirement::class)->allowsTrading($this->store->fresh()));
        $this->assertNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));
        $this->assertSame(
            [SellerDocumentType::AadhaarBack, SellerDocumentType::PanCardBack],
            array_map(fn (array $row) => $row['type'], app(KycRequirement::class)->unmet($this->store->fresh())),
        );
    }
}
