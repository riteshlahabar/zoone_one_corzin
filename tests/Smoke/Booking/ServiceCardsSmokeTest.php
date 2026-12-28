<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Enums\ServicePriceType;
use App\Support\CustomerLocation;
use Database\Seeders\PincodeSeeder;
use DOMElement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\ProviderSelection;
use Modules\Customer\Service\Livewire\ServiceDirectory;
use Modules\Customer\Service\Support\ShopPicks;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\ReadsServiceCards;
use Tests\TestCase;

/**
 * One card for each service on /services and /services/category/{category}:
 * what it shows and what its links and buttons do. Filters, sorting and
 * paging: ServiceCardsFilterSmokeTest.
 *
 *   php artisan test --filter=ServiceCardsSmokeTest
 */
final class ServiceCardsSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use ReadsServiceCards;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('service-cards');
    }

    /** @return array<string, array{class-string, array<string, string>}> */
    public static function screens(): array
    {
        return [
            '/services' => [ServiceDirectory::class, []],
            '/services/category' => [ProviderSelection::class, ['category' => 'home-cleaning']],
        ];
    }

    #[DataProvider('screens')]
    public function test_two_services_of_one_shop_are_two_cards(string $screen, array $with): void
    {
        $this->service->forceFill(['image_path' => 'https://cdn.example.test/deep.jpg'])->save();
        $window = $this->priced('Window Wash', '250');
        $window->forceFill(['image_path' => 'https://cdn.example.test/window.jpg', 'price_type' => ServicePriceType::Fixed->value, 'original_price' => '500'])->save();

        $page = Livewire::test($screen, $with)->assertSeeText('2 services')->html();
        [$deep, $wash] = $this->cardsIn($page);

        foreach ([
            [$deep, $this->service, 'deep.jpg', 'From ₹1,499.00'],
            [$wash, $window, 'window.jpg', '₹250.00₹500.0050% OFF'],
        ] as [$card, $service, $photo, $price]) {
            $this->assertOpens($service->publicUrl(), $card);
            $this->assertSame('https://cdn.example.test/'.$photo, $this->find($card, './/img')[0]->getAttribute('src'));
            $this->assertSame($price, $this->textOf($card, './/span[@class="ptag"]'));
            $this->assertStringContainsString('VERIFIED', $card->textContent);
            $this->assertStringContainsString('New provider', $card->textContent);

            $shop = $this->find($card, './/a[@class="cardshop"]')[0];
            $this->assertSame('Smoke Kitchen', $shop->textContent);
            $this->assertSame($this->shopUrl(), $shop->getAttribute('href'));
        }

        $this->assertStringNotContainsString('View services', $page);
        $this->assertStringNotContainsString('Select provider', $page);
    }

    #[DataProvider('screens')]
    public function test_every_service_of_a_shop_appears_not_three(string $screen, array $with): void
    {
        foreach (['Bathroom', 'Carpet', 'Fridge', 'Zebra Blinds'] as $name) {
            $this->priced($name, '250');
        }

        $this->assertSame(
            ['Bathroom', 'Carpet', 'Deep Home Cleaning', 'Fridge', 'Zebra Blinds'],
            $this->namesIn(Livewire::test($screen, $with)->assertSeeText('5 services')->html()),
        );
    }

    public function test_the_card_says_its_own_category(): void
    {
        $this->buildSofaCleaning();
        $html = $this->get($this->servicesPage())->assertOk()->getContent();

        $this->assertSame(['Home Cleaning', 'Upholstery'], array_map(
            fn (DOMElement $card): string => $this->textOf($card, './/div[@class="provider-type"]'),
            $this->cardsIn($html),
        ));
    }

    public function test_a_service_without_a_photo_has_the_placeholder_not_another_ones_photo(): void
    {
        $this->service->forceFill(['image_path' => 'https://cdn.example.test/deep.jpg'])->save();
        $this->priced('Window Wash', '250');

        foreach ([$this->servicesPage(), $this->categoryPage()] as $page) {
            $photo = $this->find($this->cardOf($page, 'Window Wash'), './/img')[0]->getAttribute('src');
            $this->assertSame(asset('assets/customer/placeholder.svg'), $photo);
        }
    }

    #[DataProvider('screens')]
    public function test_add_and_book_now_act_on_the_cards_own_service(string $screen, array $with): void
    {
        $window = $this->priced('Window Wash', '250');
        $cards = $this->cardsIn(Livewire::test($screen, $with)->html());

        foreach ([[$cards[0], $this->service], [$cards[1], $window]] as [$card, $service]) {
            [$add] = $this->find($card, './/div[@class="cardbtns"]//button');
            $this->assertSame('addServiceAtShop('.$service->id.')', $add->getAttribute('wire:click'));
            [$book] = $this->find($card, './/a[contains(@class, "cardbuy")]');
            $this->assertSame($service->publicUrl(), $book->getAttribute('href'));
            $this->assertStringContainsString('$wire.bookServiceAlone('.$service->id.')', $book->ownerDocument->saveHTML($book));
        }

        Livewire::test($screen, $with)->call('addServiceAtShop', $window->id)->assertRedirect($this->shopUrl());
        $this->assertSame([$window->id], array_keys(app(ShopPicks::class)->of($this->store->id)));
        Livewire::test($screen, $with)->call('bookServiceAlone', $window->id)->assertRedirect($window->publicUrl());
    }

    #[DataProvider('screens')]
    public function test_a_service_on_quotation_has_request_quote_alone(string $screen, array $with): void
    {
        $this->service->forceFill(['price_type' => ServicePriceType::Quotation->value])->save();
        $this->priced('Window Wash', '250');
        [$quote, $wash] = $this->cardsIn(Livewire::test($screen, $with)->html());

        $this->assertStringNotContainsString('₹', $quote->textContent);
        $this->assertContains('Request Quote', $this->otherControls($quote));
        $this->assertSame([], array_intersect(['Add', 'Book Now'], $this->otherControls($quote)));
        $this->assertSame($this->service->publicUrl(), $this->find($quote, './/a[normalize-space()="Request Quote"]')[0]->getAttribute('href'));
        $this->assertSame(['Add', 'Book Now'], array_values(array_intersect($this->otherControls($wash), ['Add', 'Book Now', 'Request Quote'])));
    }

    #[DataProvider('screens')]
    public function test_a_service_that_cannot_be_booked_has_no_card(string $screen, array $with): void
    {
        $window = $this->priced('Window Wash', '250');
        $this->addService('No Package', $this->serviceCategory);
        $names = fn (): array => $this->namesIn(Livewire::test($screen, $with)->html());
        $this->assertSame(['Deep Home Cleaning', 'Window Wash'], $names());

        foreach ([['is_in_stock', false], ['is_stock_blocked', true], ['is_paused', true], ['status', 'draft']] as [$column, $off]) {
            $before = $window->refresh()->getRawOriginal($column);
            $window->forceFill([$column => $off])->save();
            $this->assertSame(['Deep Home Cleaning'], $names(), $column);
            $window->forceFill([$column => $before])->save();
        }
        $this->assertSame(['Deep Home Cleaning', 'Window Wash'], $names());

        $this->store->forceFill(['is_published' => false])->save();
        $this->assertSame([], $names());
        Livewire::test($screen, $with)->assertSeeText('0 services');
    }

    public function test_the_pages_speak_of_services_as_each_card_is_one(): void
    {
        $this->seed(PincodeSeeder::class);
        $old = ['service providers', 'Popular providers', 'SERVICE PROVIDERS', 'Choose provider', 'Choose a provider', 'Available professionals', 'All providers'];

        foreach ([null, '411001'] as $pincode) {
            $this->withSession([CustomerLocation::SESSION_KEY => $pincode]);
            $near = $pincode !== null;

            $directory = $this->get($this->servicesPage())->assertOk()
                ->assertSee('<div class="kicker">'.($near ? 'POPULAR NEAR YOU' : 'SERVICES').'</div>', false)
                ->assertSee('<h2>Recommended services</h2>', false)
                ->assertSee('<strong>Popular services</strong>', false)
                ->assertSeeText('Provider rating');
            $category = $this->get($this->categoryPage())->assertOk()
                ->assertSee('<title>Choose a service · Home Cleaning | ', false)
                ->assertSee('<b>Choose service</b>', false)
                ->assertSee('<h2>Available services'.($near ? ' near you' : '').'</h2>', false)
                ->assertSeeInOrder(['All services', 'Top rated', 'Available today', 'Budget friendly'])
                ->assertSeeText('1. Choose a service')
                ->assertSeeText('Every provider is checked');

            foreach ($old as $words) {
                $directory->assertDontSee($words);
                $category->assertDontSee($words);
            }
        }
    }

    private function textOf(DOMElement $card, string $path): string
    {
        return trim((string) preg_replace('/\s*\n\s*/', '', $this->find($card, $path)[0]->textContent));
    }

    private function shopUrl(): string
    {
        return route('customer.store', ['id' => $this->store->id]);
    }
}
