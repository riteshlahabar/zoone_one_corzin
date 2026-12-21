<?php

declare(strict_types=1);

namespace Modules\Customer\Search\Support;

use App\Repositories\Contracts\StorefrontSearchRepositoryContract;
use App\Search\SearchQuery;
use App\Support\Pincode;
use Illuminate\Http\Request;

/** What the visitor asked for, made safe: one clean, capped term and one known result group. */
final readonly class SearchCriteria
{
    public const MIN_LENGTH = 2;

    public const MAX_LENGTH = SearchQuery::MAX_LENGTH;

    /** `?in=` value => label. The three item groups are BusinessType values. */
    public const GROUPS = [
        'product' => 'Products',
        'food' => 'Food',
        'service' => 'Services',
        StorefrontSearchRepositoryContract::STORES => 'Stores',
        StorefrontSearchRepositoryContract::PLACES => 'Places',
    ];

    private function __construct(
        public string $term,
        public string $group,
    ) {}

    /** Anything that is not text, such as `?q[]=x`, counts as nothing typed. */
    public static function fromRequest(Request $request): self
    {
        $term = $request->query('q');
        $group = $request->query('in');

        return new self(
            is_string($term) ? self::clean($term) : '',
            is_string($group) && isset(self::GROUPS[$group]) ? $group : '',
        );
    }

    /** The pincode typed in the box ("411001" or "411 001"), or null when it is another word. */
    public static function pincodeIn(string $term): ?string
    {
        $digits = str_replace(' ', '', $term);

        return Pincode::isValid($digits) ? $digits : null;
    }

    public static function none(): self
    {
        return new self('', '');
    }

    /** Broken UTF-8 is repaired first: the database would refuse it. */
    private static function clean(string $term): string
    {
        $term = (string) preg_replace('/[\s\p{Cc}]+/u', ' ', mb_scrub($term));

        return trim(mb_substr(trim($term), 0, self::MAX_LENGTH));
    }
}
