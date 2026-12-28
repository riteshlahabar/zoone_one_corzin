<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Support;

use App\Places\NearbyPage;
use App\Places\NearbyReach;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;

/** Why a nearby list is empty, and what the customer can do about it. Plain text. */
final readonly class NearbyNote
{
    private function __construct(
        public string $title,
        public string $hint,
    ) {}

    /**
     * @param  bool  $fromGps  distances are from where the customer is, not from the pincode's centre
     * @param  ?string  $what  what the open tab lists, mid sentence ("clinics"); null on All
     * @param  ?string  $unmet  what the filters ask for, from unmet()
     * @return ?self null when there is something to show
     */
    public static function whenEmpty(NearbyPage $found, ?string $pincode, int $km, bool $fromGps, ?string $what = null, ?string $unmet = null): ?self
    {
        if ($found->rows->total() > 0) {
            return null;
        }

        $kind = $what ?? 'places';
        $none = $what === null && $unmet === null ? 'Nothing' : "No {$kind}";
        $asked = $unmet === null ? '' : " {$unmet}";

        return match ($found->reach) {
            NearbyReach::Near => new self(
                "{$none} within {$km} km of ".($fromGps ? 'your location' : "pincode {$pincode}")."{$asked}.",
                self::nextStep($km < max(NearbyPlaceRepositoryContract::RADII_KM), $unmet !== null),
            ),
            NearbyReach::Unmeasured => new self(
                "{$none} in pincode {$pincode}{$asked}.",
                'We can\'t measure distance from this pincode yet. Press "Use my current location" to see what is near you.',
            ),
            NearbyReach::Everywhere => $unmet === null
                ? new self("No {$kind} added yet", 'Please check again soon.')
                : new self("No {$kind} match your filters", 'Try a different search, or clear the filters.'),
        };
    }

    /**
     * The filters in words, to finish "No places within 5 km …"; null without any.
     *
     * @param  bool  $other  a filter besides the search and "Open now"
     */
    public static function unmet(bool $search, bool $openNow, bool $other = false): ?string
    {
        return match ([$search, $openNow, $other]) {
            [false, false, false] => null,
            [true, false, false] => 'match your search',
            [false, true, false] => 'are open now',
            default => 'match your filters',
        };
    }

    private static function nextStep(bool $canLookWider, bool $filtered): string
    {
        return match (true) {
            $canLookWider && $filtered => 'Try a bigger distance, or clear the filters.',
            $canLookWider => 'Try a bigger distance.',
            $filtered => 'Try clearing the filters.',
            default => '',
        };
    }
}
