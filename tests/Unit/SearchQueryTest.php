<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Search\SearchCandidate;
use App\Search\SearchQuery;
use App\Search\SearchRanker;
use App\Search\SearchText;
use App\Search\SearchWord;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** What typed text means, and which rows answer it. No database. */
final class SearchQueryTest extends TestCase
{
    /** @return array<string, array{0: string, 1: list<string>, 2: bool}> */
    public static function texts(): array
    {
        return [
            'near me' => ['Clothing Shop Near Me', ['clothing'], true],
            'store name' => ['Manoj Mobile Shop', ['manoj', 'mobile'], false],
            'short word' => ['AC repair near me', ['ac', 'repair'], true],
            'place' => ['medical store in Nashik', ['medical', 'nashik'], false],
            'only a generic word' => ['shop', ['shop'], false],
            'wildcards' => ['%_', [], false],
            'emoji' => ['👗 saree ❤️', ['saree'], false],
            'accents' => ['Café', ['cafe'], false],
            'Marathi' => ['माझ्या जवळ कपडे दुकान', ['कपडे'], true],
            'broken UTF-8' => ["\xff\xfe", [], false],
        ];
    }

    /** @param  list<string>  $words */
    #[DataProvider('texts')]
    public function test_text_becomes_words(string $text, array $words, bool $nearMe): void
    {
        $query = SearchQuery::fromText($text);

        $this->assertSame($words, array_map(fn (SearchWord $word): string => $word->forms[0], $query->words));
        $this->assertSame($nearMe, $query->nearMe);
    }

    public function test_words_and_length_are_capped(): void
    {
        $this->assertCount(SearchQuery::MAX_WORDS, SearchQuery::fromText('aa bb cc dd ee ff gg hh ii')->words);
        $this->assertSame(SearchQuery::MAX_LENGTH, mb_strlen(SearchQuery::fromText(str_repeat('a', 500))->words[0]->forms[0]));
    }

    public function test_a_generic_word_alone_lists_its_group(): void
    {
        $this->assertTrue(SearchQuery::fromText('shops near me')->listsWhole('store'));
        $this->assertFalse(SearchQuery::fromText('shops near me')->listsWhole('product'));
        $this->assertFalse(SearchQuery::fromText('clothing shop')->listsWhole('store'));
    }

    public function test_word_forms_and_synonyms_match_whole_starts(): void
    {
        $this->assertSame('saree', SearchText::forms('sarees')[1]);
        $this->assertSame('grocery', SearchText::forms('groceries')[1]);

        $clothes = SearchQuery::fromText('clothes')->words[0];
        $this->assertSame(SearchWord::SYNONYM, $clothes->strengthIn('royal clothing'));
        $this->assertNull(SearchQuery::fromText('ac repair')->words[0]->strengthIn('accessories'));
        $this->assertNull(SearchQuery::fromText('tea')->words[0]->strengthIn('steam iron'));
    }

    public function test_the_order_is_reach_then_relevance_then_distance(): void
    {
        $this->assertSame([3, 2, 1, 4], $this->ranked('mobile shop', [
            new SearchCandidate(1, 'far gadgets', 'mobiles', distanceKm: 9.0),
            new SearchCandidate(2, 'near gadgets', 'mobiles', distanceKm: 1.0),
            new SearchCandidate(3, 'mobile shop', 'mobiles', distanceKm: 20.0),
            new SearchCandidate(4, 'mobile shop', 'mobiles', reaches: false, distanceKm: 0.5),
        ]));
    }

    public function test_rows_matching_every_word_push_out_the_rest_and_a_city_alone_is_no_answer(): void
    {
        $nashik = new SearchCandidate(1, 'royal', 'clothing', area: 'nashik');
        $pune = new SearchCandidate(2, 'shree', 'clothing', area: 'pune');
        $kettle = new SearchCandidate(3, 'kettle', 'kitchen', area: 'nashik');

        $this->assertSame([1], $this->ranked('saree nashik', [$pune, $nashik, $kettle]));
        $this->assertSame([2], $this->ranked('saree nashik', [$pune, $kettle]));
        $this->assertTrue(SearchRanker::rank(SearchQuery::fromText('saree nashik'), [$pune])['partial']);
        $this->assertSame([3, 1], $this->ranked('nashik', [$pune, $nashik, $kettle]));
    }

    public function test_a_generic_word_names_the_group_to_show_first(): void
    {
        $this->assertTrue(SearchQuery::fromText('clothing shop near me')->names('store'));
        $this->assertTrue(SearchQuery::fromText('ac service')->names('service'));
        $this->assertFalse(SearchQuery::fromText('salon near me')->names('store'));
        $this->assertFalse(SearchQuery::fromText('near me')->names('store'));
    }

    public function test_near_me_puts_distance_first_but_only_among_close_matches(): void
    {
        $rows = [
            new SearchCandidate(1, 'mobile world', 'mobiles', distanceKm: 9.0),
            new SearchCandidate(2, 'city gadgets', 'mobiles', distanceKm: 1.0),
            new SearchCandidate(3, 'corner store', 'grocery', other: 'mobile cover', distanceKm: 0.1),
            new SearchCandidate(4, 'shree automobiles', 'garage', distanceKm: 0.2),
            new SearchCandidate(5, 'mobile hub', 'mobiles', reaches: false, distanceKm: 0.1),
        ];

        $this->assertSame([2, 1, 3, 4, 5], $this->ranked('mobile near me', $rows));
        $this->assertSame([1, 2, 3, 4, 5], $this->ranked('mobile', $rows));

        $unmeasured = [new SearchCandidate(1, 'city gadgets', 'mobiles'), new SearchCandidate(2, 'mobile world', 'mobiles')];
        $this->assertSame([2, 1], $this->ranked('mobile near me', $unmeasured));
    }

    public function test_an_apostrophe_may_be_left_out(): void
    {
        foreach (['dsouza', 'd souza', "D'Souza", 'D’Souza'] as $typed) {
            $this->assertNotNull(SearchQuery::fromText($typed)->words[0]->strengthIn(SearchText::fold("D'Souza Bakery")), $typed);
        }

        $this->assertContains('%d_souza%', SearchQuery::fromText('dsouza')->words[0]->patterns());
    }

    public function test_items_of_the_wider_category_show_only_when_nothing_closer_does(): void
    {
        $saree = new SearchCandidate(1, 'paithani silk', 'sarees', 'fashion');
        $belt = new SearchCandidate(2, 'leather belt', 'belts', 'fashion');

        $items = fn (string $text, array $rows): array => array_column(SearchRanker::rank(SearchQuery::fromText($text), $rows, ownOnly: true)['hits'], 'id');
        $this->assertSame([1], $items('saree', [$belt, $saree]));
        $this->assertSame([2], $items('saree', [$belt]));
        $this->assertCount(2, $items('fashion', [$belt, $saree]));
    }

    /**
     * @param  list<SearchCandidate>  $candidates
     * @return list<int>
     */
    private function ranked(string $text, array $candidates): array
    {
        return array_column(SearchRanker::rank(SearchQuery::fromText($text), $candidates)['hits'], 'id');
    }
}
