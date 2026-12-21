<?php

declare(strict_types=1);

namespace App\Search;

/**
 * The words the storefront search knows, and the only file to edit to teach it
 * more. These are everyday words, never category ids or slugs: a category or
 * shop is found by its own name, whatever the admin called it.
 */
final class SearchVocabulary
{
    /** "Close to me", in English and in Hindi and Marathi. Never looked for. */
    public const NEAR = [
        'near', 'nearby', 'nearest', 'closest', 'around', 'me', 'my', 'here',
        'ke', 'paas', 'mere', 'aas', 'aaspaas', 'javal', 'jawal', 'javalche', 'mazya', 'majhya',
        'के', 'पास', 'मेरे', 'आस', 'आसपास', 'जवळ', 'जवळचे', 'जवळील', 'माझ्या',
    ];

    /** Joining and praising words. */
    public const FILLER = [
        'a', 'an', 'the', 'in', 'at', 'of', 'on', 'for', 'and', 'or', 'to', 'from', 'with', 'is',
        'best', 'good', 'top', 'cheap', 'find', 'show', 'want', 'need', 'i', 'local', 'area',
        'ka', 'ki', 'mein', 'में', 'का', 'की', 'और', 'आणि', 'मध्ये',
    ];

    /** Say what kind of result, not which one: word => the result group it names. */
    public const GENERIC = [
        'shop' => 'store', 'shops' => 'store', 'store' => 'store', 'stores' => 'store',
        'dukan' => 'store', 'dukaan' => 'store', 'दुकान' => 'store', 'दुकाने' => 'store',
        'service' => 'service', 'services' => 'service', 'seva' => 'service', 'सेवा' => 'service',
        'place' => 'place', 'places' => 'place',
    ];

    /**
     * `any`: words that mean the same. `kinds`: narrower words, spellings of
     * one split by "|". Searching an `any` word finds every kind; searching a
     * kind finds itself and the `any` words, not the other kinds.
     */
    private const SYNONYMS = [
        ['any' => ['clothing', 'clothes', 'cloth', 'garment', 'apparel', 'fashion', 'kapda', 'kapde', 'कपडे', 'कपड़े'],
            'kinds' => ['dress', 'saree|sari|साडी|साड़ी', 'kurti|kurta', 'shirt|tshirt', 'jeans']],
        ['any' => ['mobile', 'phone', 'smartphone', 'cellphone', 'मोबाईल', 'मोबाइल', 'फोन']],
        ['any' => ['medicine', 'medical', 'pharmacy', 'chemist', 'medicare', 'dawai', 'दवाई', 'औषध', 'मेडिकल']],
        ['any' => ['doctor', 'clinic', 'hospital', 'dawakhana', 'डॉक्टर', 'दवाखाना', 'हॉस्पिटल', 'अस्पताल']],
        ['any' => ['food', 'restaurant', 'hotel', 'dhaba', 'cafe', 'khana', 'जेवण', 'खाना', 'हॉटेल']],
        ['any' => ['grocery', 'kirana', 'supermarket', 'किराणा', 'किराना']],
        ['any' => ['vegetable', 'sabzi', 'bhaji', 'भाजी', 'सब्जी']],
        ['any' => ['salon', 'saloon', 'parlour', 'parlor', 'barber', 'सलून', 'पार्लर']],
        ['any' => ['repair', 'service', 'servicing', 'mechanic', 'maintenance', 'दुरुस्ती', 'मरम्मत']],
        ['any' => ['shoe', 'footwear', 'chappal', 'sandal']],
        ['any' => ['jewellery', 'jewelry', 'jeweller', 'ornament']],
        ['any' => ['electrician', 'electrical', 'wiring']],
        ['any' => ['plumber', 'plumbing']],
        ['any' => ['stationery', 'stationary']],
    ];

    /**
     * Other words for one the shopper typed: those that mean the same or
     * less (`same`), and for a kind the wider words (`broader`).
     *
     * @param  list<string>  $forms  the typed word and its simpler forms
     * @return array{same: list<string>, broader: list<string>}
     */
    public static function synonymsOf(array $forms): array
    {
        $same = $broader = [];

        foreach (self::SYNONYMS as $group) {
            $any = array_map(SearchText::fold(...), $group['any']);
            $kinds = array_map(fn (string $kind): array => array_map(SearchText::fold(...), explode('|', $kind)), $group['kinds'] ?? []);

            if (array_intersect($forms, $any) !== []) {
                $same = [...$same, ...$any, ...array_merge(...$kinds)];

                continue;
            }

            foreach ($kinds as $spellings) {
                if (array_intersect($forms, $spellings) !== []) {
                    $same = [...$same, ...$spellings];
                    $broader = [...$broader, ...$any];
                }
            }
        }

        return [
            'same' => array_values(array_diff(array_unique($same), $forms)),
            'broader' => array_values(array_diff(array_unique($broader), $forms, $same)),
        ];
    }
}
