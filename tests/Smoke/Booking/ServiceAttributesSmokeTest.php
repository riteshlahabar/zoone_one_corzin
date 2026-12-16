<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Enums\AttributeInputType;
use App\Models\CatalogAttribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/** A service's dynamic attributes show under "About service", escaped, and empty ones are left out. */
final class ServiceAttributesSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    public function test_the_service_page_shows_the_filled_attributes(): void
    {
        $this->buildServiceProvider('service-attributes');

        foreach (['Gas refill included' => [AttributeInputType::YesNo, 'no'], 'Brands covered' => [AttributeInputType::Textarea, '<b>Voltas</b>'], 'Repair warranty' => [AttributeInputType::Text, null]] as $name => [$type, $value]) {
            $attribute = CatalogAttribute::query()->create([
                'category_id' => $this->service->category_id, 'name' => $name, 'input_type' => $type,
                'is_required' => false, 'is_variation' => false, 'sort_order' => 0,
            ]);
            if ($value !== null) {
                $this->service->attributeValues()->create(['attribute_id' => $attribute->id, 'value' => $value]);
            }
        }

        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])
            ->set('tab', 'about')
            ->assertSee('Service details')
            ->assertSeeHtml('<dt>Gas refill included</dt><dd>No</dd>')
            ->assertSeeHtml('<dt>Brands covered</dt><dd>&lt;b&gt;Voltas&lt;/b&gt;</dd>')
            ->assertDontSee('Repair warranty');
    }
}
