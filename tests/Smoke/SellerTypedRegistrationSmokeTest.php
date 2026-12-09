<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SuperCategoryType;
use App\Models\Seller;
use App\Models\SuperCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\OpensAStore;
use Tests\TestCase;

/**
 * "What this store sells" offers exactly the three fixed rows — Product,
 * Services, Both — and nothing else, even if an untyped row exists.
 *
 *   php artisan test --filter=SellerTypedRegistrationSmokeTest
 */
final class SellerTypedRegistrationSmokeTest extends TestCase
{
    use OpensAStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAVerticalAndAPincode();
    }

    public function test_only_the_three_typed_rows_are_offered(): void
    {
        $this->untypedRow();

        $this->get(route('seller.register'))->assertOk()
            ->assertSee('What this store sells')
            ->assertSeeInOrder(['Product', 'Services', 'Both'])
            ->assertDontSee('Legacy Food');
    }

    public function test_each_type_can_be_chosen(): void
    {
        foreach (SuperCategoryType::cases() as $n => $type) {
            $row = SuperCategory::forType($type);
            $row->forceFill(['is_active' => true])->save();

            $this->fillTheForm([
                'superCategoryId' => $row->id,
                'email' => "owner{$n}@example.com",
                'storeName' => "Store {$n}",
            ])->call('submit')->assertHasNoErrors();

            auth()->logout();
            $this->assertSame($row->id, (int) Seller::query()->where('store_name', "Store {$n}")->value('super_category_id'));
        }
    }

    public function test_an_untyped_row_is_refused_with_its_own_message(): void
    {
        $this->fillTheForm(['superCategoryId' => $this->untypedRow()->id])
            ->call('submit')
            ->assertHasErrors(['superCategoryId' => 'exists'])
            ->assertSee('Choose Product, Services or Both from the list.')
            ->assertDispatched('crud-focus-invalid', field: 'superCategoryId');

        $this->assertSame(0, Seller::query()->count());
    }

    public function test_the_choice_is_required(): void
    {
        $this->fillTheForm(['superCategoryId' => null])
            ->call('submit')
            ->assertHasErrors(['superCategoryId' => 'required'])
            ->assertSee('Choose what this store sells: Product, Services or Both.');
    }

    private function untypedRow(): SuperCategory
    {
        $row = new SuperCategory;
        $row->forceFill([
            'name' => 'Legacy Food', 'slug' => 'legacy-food', 'icon' => 'home',
            'sort_order' => 0, 'is_active' => true,
        ])->save();

        return $row;
    }
}
