<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\WhatsApp\Messages\MessageField as Field;
use App\WhatsApp\Messages\MessageFields;
use App\WhatsApp\Messages\MessageText;
use App\WhatsApp\Messages\MessageType;
use App\WhatsApp\Messages\ShortList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The fields of the WhatsApp messages: which message has which, the old names,
 * and how a text is filled and kept short.
 *
 *   php artisan test --filter=WhatsAppMessageFieldsSmokeTest
 */
final class WhatsAppMessageFieldsSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_message_has_its_own_fields_and_a_text_that_uses_only_them(): void
    {
        foreach (MessageType::cases() as $type) {
            $codes = array_map(fn (Field $field): string => $field->value, MessageFields::for($type));

            foreach (['customer_name', 'customer_mobile', 'shop_name', 'shop_mobile', 'link', 'amount'] as $everywhere) {
                $this->assertContains($everywhere, $codes, $type->value);
            }

            $this->assertSame($type->subject() === MessageType::ORDER, in_array('order_no', $codes, true), $type->value);
            $this->assertSame($type->subject() === MessageType::BOOKING, in_array('service', $codes, true), $type->value);
            $this->assertSame($type->subject() === MessageType::TABLE, in_array('guests', $codes, true), $type->value);
            $this->assertSame([], array_intersect(['name', 'shop', 'by'], $codes), $type->value.' offers no old name');

            $this->assertSame([], MessageText::unknownPlaceholders($type->defaultText(), $codes), $type->value);
            $this->assertStringContainsString('{customer_name}', $type->defaultText(), $type->value);

            // Nothing known at all: still a sentence, never a {field}.
            $empty = MessageText::render($type->defaultText(), MessageFields::complete($type, []));
            $this->assertDoesNotMatchRegularExpression('/[{}]/', $empty, $type->value);
            $this->assertStringContainsString($type->audience() === 'seller' ? 'a customer' : 'Hi there', $empty);
            $this->assertDoesNotMatchRegularExpression('/[{}]/', MessageText::render($type->defaultText(), MessageFields::samples($type)));
        }

        $this->assertSame('New order {order_no} from {customer_name}. Total {amount}. Open it here: {link}', MessageType::SellerNewOrder->defaultText());
    }

    public function test_old_names_keep_the_meaning_they_had_in_each_message(): void
    {
        $this->assertSame('{customer_name} {shop_name}', MessageFields::withNewNames(MessageType::OrderPlaced, '{name} {shop}'));
        $this->assertSame('{shop_name} {shop_name} {cancelled_by}', MessageFields::withNewNames(MessageType::SellerOrderCancelled, '{name} {shop} {by}'));
        $this->assertContains('by', MessageFields::accepted(MessageType::TableBookingCancelled));
        $this->assertNotContains('by', MessageFields::accepted(MessageType::SellerNewOrder));
    }

    /** @return array<string, array{MessageType, string, ?string}> */
    public static function wrongNames(): array
    {
        return [
            'a letter missing' => [MessageType::SellerNewOrder, 'custmer_name', 'customer_name'],
            'with a space' => [MessageType::SellerNewOrder, 'Customer Name', 'customer_name'],
            'as the button says' => [MessageType::SellerNewOrder, 'order number', 'order_no'],
            'half of it' => [MessageType::SellerNewOrder, 'address', 'delivery_address'],
            'one of another message' => [MessageType::SellerNewBooking, 'order_no', null],
            'nothing like it' => [MessageType::SellerNewOrder, 'otp', null],
            'blank' => [MessageType::SellerNewOrder, '', null],
        ];
    }

    #[DataProvider('wrongNames')]
    public function test_a_wrong_name_is_answered_with_the_right_one_when_it_is_close(MessageType $type, string $wrong, ?string $meant): void
    {
        $this->assertSame($meant, MessageFields::closest($type, $wrong)?->value);
    }

    public function test_long_values_never_push_the_link_out(): void
    {
        $link = 'https://example.test/seller/orders/123456';
        $values = ['link' => $link] + array_fill_keys(['items', 'delivery_address', 'reason', 'customer_name', 'shop_name'], str_repeat('Long words ', 40));

        $short = MessageText::render('{items}. {link}', $values);
        $this->assertSame(200 + 2 + strlen($link), mb_strlen($short), 'a value is cut at 200 as before');

        $full = str_pad('{items} {delivery_address} {reason} {customer_name} {shop_name} ', MessageType::MAX_LENGTH - 6, 'x').'{link}';
        $this->assertSame(MessageType::MAX_LENGTH, mb_strlen($full));
        $text = MessageText::render($full, $values);
        $this->assertLessThanOrEqual(1000, mb_strlen($text));
        $this->assertStringEndsWith($link, $text);

        $silly = MessageText::render(str_repeat('{items}', 99).'{link}', $values);
        $this->assertLessThanOrEqual(1000, mb_strlen($silly));
        $this->assertStringEndsWith(' '.$link, $silly);
    }

    public function test_a_value_cannot_add_a_line_a_field_or_turn_the_text_around(): void
    {
        $this->assertSame('Hi Asha X, bye', MessageText::render('Hi {customer_name}, bye', ['customer_name' => "Asha\r\n\u{2028}\u{202E}X\0"]));
        $this->assertSame('Hi {link}, L', MessageText::render('Hi {customer_name}, {link}', ['customer_name' => '{link}', 'link' => 'L']));
        $this->assertSame('Hi there', MessageText::render('Hi {customer_name}', MessageFields::complete(MessageType::OrderPlaced, ['customer_name' => "\u{202E}\n"])));
        $this->assertSame('आशा पाटील', MessageText::render('{customer_name}', ['customer_name' => 'आशा पाटील']));
    }

    public function test_a_long_list_ends_with_how_many_more(): void
    {
        $this->assertSame('', ShortList::of([]));
        $this->assertSame('2 x Rice 1 kg, 1 x Oil', ShortList::of(['2 x Rice 1 kg', '1 x Oil']));
        $this->assertSame(
            str_repeat('A', 49).', '.str_repeat('B', 49).', '.str_repeat('C', 48).' and 3 more',
            ShortList::of([str_repeat('A', 49), str_repeat('B', 49), str_repeat('C', 48), 'Dal', 'Atta', 'Salt']),
        );
        $this->assertSame(str_repeat('A', 60).'…', ShortList::of([str_repeat('A', 150)]));
    }
}
