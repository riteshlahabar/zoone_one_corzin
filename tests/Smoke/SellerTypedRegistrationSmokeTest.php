<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Models\Category;
use App\Models\Seller;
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

    public function test_only_business_types_with_a_live_category_are_offered(): void
    {
        $this->get(route('seller.register'))->assertOk()
            ->assertSee('What do you want to list?')
            ->assertSee('Product')
            ->assertDontSee('Both');
    }

    public function test_each_type_with_a_live_category_can_be_chosen(): void
    {
        foreach ([BusinessType::Food, BusinessType::Service] as $n => $type) {
            $category = Category::query()->create([
                'business_type' => $type->value, 'name' => "Root {$n}", 'slug' => "root-{$n}", 'sort_order' => 0, 'is_active' => true,
            ]);

            $this->fillTheForm([
                'businessType' => $type->value,
                'categoryId' => $category->id,
                'email' => "owner{$n}@example.com",
                'storeName' => "Store {$n}",
            ])->call('submit')->assertHasNoErrors();

            auth()->logout();
            $seller = Seller::query()->where('store_name', "Store {$n}")->sole();
            $this->assertSame($type, $seller->businessType(), 'The type comes from its marketplace category.');
        }
    }

    public function test_a_type_without_a_live_category_is_refused(): void
    {
        $this->fillTheForm(['businessType' => BusinessType::Food->value, 'categoryId' => null])
            ->call('submit')
            ->assertHasErrors(['businessType' => 'in'])
            ->assertSee('Choose Products, Food or Services.')
            ->assertDispatched('crud-focus-invalid', field: 'businessType');

        $this->assertSame(0, Seller::query()->count());
    }

    public function test_the_choice_is_required(): void
    {
        $this->fillTheForm(['businessType' => null])
            ->call('submit')
            ->assertHasErrors(['businessType' => 'required'])
            ->assertSee('Choose what you want to list: Products, Food or Services.');
    }
}
