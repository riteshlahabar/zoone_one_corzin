<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\DeliveryType;
use App\Models\Seller;
use App\Support\DeliveryText;
use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class DeliveryTextTest extends TestCase
{
    /** @return array<string, array{DeliveryType, int, string}> */
    public static function stores(): array
    {
        return [
            'pickup only' => [DeliveryType::Pickup, 0, 'Self Pickup'],
            'pickup only, old fee kept' => [DeliveryType::Pickup, 4000, 'Self Pickup'],
            'delivers free' => [DeliveryType::Seller, 0, 'Free Delivery'],
            'delivers for a fee' => [DeliveryType::Seller, 4000, 'Delivery ₹40.00'],
            'both, free' => [DeliveryType::Both, 0, 'Free Delivery · Self Pickup available'],
            'both, for a fee' => [DeliveryType::Both, 4000, 'Delivery ₹40.00 · Self Pickup available'],
        ];
    }

    #[DataProvider('stores')]
    public function test_a_store_says_what_it_offers(DeliveryType $type, int $feePaise, string $expected): void
    {
        $seller = (new Seller)->forceFill(['delivery_type' => $type->value, 'delivery_fee_paise' => $feePaise]);

        $this->assertSame($expected, DeliveryText::forStore($seller));
    }

    /** @return array<string, array{DeliveryType, int, string}> */
    public static function orders(): array
    {
        return [
            'collected' => [DeliveryType::Pickup, 0, 'Self Pickup'],
            'collected but charged' => [DeliveryType::Pickup, 4000, '₹40.00'],
            'delivered free' => [DeliveryType::Seller, 0, 'Free Delivery'],
            'delivered for a fee' => [DeliveryType::Seller, 4000, '₹40.00'],
        ];
    }

    #[DataProvider('orders')]
    public function test_an_order_shows_its_chosen_method(DeliveryType $type, int $feePaise, string $expected): void
    {
        $this->assertSame($expected, DeliveryText::charge($type, Money::fromPaise($feePaise)));
    }

    /** @return array<string, array{list<DeliveryType>, int, string}> */
    public static function totals(): array
    {
        return [
            'all collected' => [[DeliveryType::Pickup, DeliveryType::Pickup], 0, 'Self Pickup'],
            'one delivered free' => [[DeliveryType::Pickup, DeliveryType::Seller], 0, 'Free'],
            'one with a fee' => [[DeliveryType::Pickup, DeliveryType::Seller], 4000, '₹40.00'],
        ];
    }

    /** @param  list<DeliveryType>  $chosen */
    #[DataProvider('totals')]
    public function test_several_stores_share_one_line(array $chosen, int $feePaise, string $expected): void
    {
        $this->assertSame($expected, DeliveryText::total($chosen, Money::fromPaise($feePaise)));
    }

    public function test_only_the_customer_wording_changes(): void
    {
        $this->assertSame('Self Pickup', DeliveryType::Pickup->customerLabel());
        $this->assertSame('Customer pickup', DeliveryType::Pickup->label());
    }
}
