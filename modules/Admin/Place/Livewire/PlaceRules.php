<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Livewire;

use App\Actions\Place\Data\PlaceData;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Places\PlaceType;
use App\Places\PriceRange;
use App\Rules\ProcessablePicture;
use App\Support\IndianStates;
use App\Support\Pincode;
use App\Support\TradingHours;

/** What a nearby place may hold, with one message per field and rule. Shared by the form and the import. */
final class PlaceRules
{
    public const MAX_TAGS = 12;

    /** India, islands included: catches a swapped or mistyped pin. */
    private const LAT = 'between:6,38';

    private const LNG = 'between:68,98';

    /** @return array<string, list<mixed>> the fields the form and the import share */
    public static function details(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:'.implode(',', array_keys(PlaceType::options()))],
            'sub_type' => ['nullable', 'string', 'max:80'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'about' => ['nullable', 'string', 'max:5000'],
            'price_range' => ['nullable', 'in:'.implode(',', array_keys(PriceRange::options()))],
            'facilities' => ['nullable', 'string', 'max:500', self::tagRule(...)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 \-]{2,18}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'whatsapp' => ['nullable', 'string', 'regex:/^(?:\+?91[ \-]?)?[6-9][0-9]{4}[ \-]?[0-9]{5}$/'],
            'address_line' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:120'],
            'district' => ['required', 'string', 'max:120'],
            'state' => ['required', 'in:'.implode(',', IndianStates::ALL)],
            'pincode' => ['required', Pincode::RULE],
            'lat' => ['required', 'numeric', self::LAT],
            'lng' => ['required', 'numeric', self::LNG],
        ];
    }

    /** @return array<string, string> */
    public static function detailMessages(): array
    {
        return [
            'name.required' => 'Enter the name of the place.',
            'name.max' => 'Keep the name to 120 characters.',
            'type.required' => 'Choose what kind of place this is.',
            'type.in' => 'Choose a type from the list.',
            'sub_type.max' => 'Keep the sub-type to 80 characters.',
            'short_description.max' => 'Keep the short description to 255 characters. Put the rest in About.',
            'about.max' => 'Keep the about text to 5,000 characters.',
            'price_range.in' => 'Choose Budget, Moderate or Premium, or leave it blank.',
            'facilities.max' => 'Keep the facilities to 500 characters in all.',
            'phone.max' => 'Keep the phone number to 20 characters.',
            'phone.regex' => 'Enter a phone number with digits only, e.g. 9876543210 or 020-25531234.',
            'email.email' => 'That does not look like a valid email address.',
            'email.max' => 'Keep the email address to 150 characters.',
            'whatsapp.regex' => 'Enter a 10-digit WhatsApp number starting with 6, 7, 8 or 9.',
            'address_line.required' => 'Enter the address, e.g. shop number and street.',
            'address_line.max' => 'Keep the address to 255 characters.',
            'area.required' => 'Enter the area or locality.',
            'area.max' => 'Keep the area to 120 characters.',
            'city.required' => 'Enter the city or village.',
            'city.max' => 'Keep the city to 120 characters.',
            'landmark.max' => 'Keep the landmark to 120 characters.',
            'district.required' => 'Enter the district.',
            'district.max' => 'Keep the district to 120 characters.',
            'state.required' => 'Choose the state.',
            'state.in' => 'Choose a state from the list.',
            'pincode.required' => 'Enter the pincode. Customers find places by it.',
            'pincode.regex' => Pincode::MESSAGE,
            'lat.required' => 'Click the place on the map, or enter its latitude, e.g. 18.5204303.',
            'lat.numeric' => 'The latitude must be a number, e.g. 18.5204303.',
            'lat.between' => 'That latitude is not in India. It is between 6 and 38.',
            'lng.required' => 'Click the place on the map, or enter its longitude, e.g. 73.8567437.',
            'lng.numeric' => 'The longitude must be a number, e.g. 73.8567437.',
            'lng.between' => 'That longitude is not in India. It is between 68 and 98.',
        ];
    }

    /**
     * Hours are optional, but all or nothing: a day left out would look closed.
     *
     * @param  array<string, mixed>  $form
     * @return array<string, list<mixed>>
     */
    public static function hours(array $form): array
    {
        $any = false;

        foreach (PlaceData::DAYS as $prefix) {
            $any = $any || filled($form["{$prefix}_opens"] ?? null) || filled($form["{$prefix}_closes"] ?? null) || (bool) ($form["{$prefix}_closed"] ?? false);
        }

        $rules = [];

        foreach (PlaceData::DAYS as $prefix) {
            $open = $any && ! (bool) ($form["{$prefix}_closed"] ?? false);
            $rules["form.{$prefix}_opens"] = $open ? ['required', 'date_format:H:i'] : ['nullable'];
            $rules["form.{$prefix}_closes"] = $open ? ['required', 'date_format:H:i', "different:form.{$prefix}_opens"] : ['nullable'];
            $rules["form.{$prefix}_closed"] = ['boolean'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public static function hourMessages(): array
    {
        $messages = [];

        foreach (PlaceData::DAYS as $weekday => $prefix) {
            $day = TradingHours::DAY_NAMES[$weekday];
            $messages["form.{$prefix}_opens.required"] = "Set when it opens on {$day}, or tick Closed. To leave the hours out, clear every day.";
            $messages["form.{$prefix}_opens.date_format"] = "Enter {$day}'s opening time as HH:MM, e.g. 09:00.";
            $messages["form.{$prefix}_closes.required"] = "Set when it closes on {$day}, or tick Closed.";
            $messages["form.{$prefix}_closes.date_format"] = "Enter {$day}'s closing time as HH:MM, e.g. 21:00.";
            $messages["form.{$prefix}_closes.different"] = "{$day}'s closing time cannot be the same as its opening time. For all day use 00:00 to 23:59.";
        }

        return $messages;
    }

    /** @return list<mixed> one uploaded photo */
    public static function photo(): array
    {
        return [
            'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp',
            'max:'.PictureStore::MAX_KILOBYTES, new ProcessablePicture(PicturePurpose::ItemPhoto),
        ];
    }

    /** @return array<string, string> */
    public static function photoMessages(string $key, string $name): array
    {
        return [
            "{$key}.file" => "{$name} did not upload. Choose it again.",
            "{$key}.mimes" => "{$name} must be a JPG, PNG or WebP image.",
            "{$key}.mimetypes" => "{$name} must be a JPG, PNG or WebP image.",
            "{$key}.max" => "{$name} must be 10 MB or smaller.",
        ];
    }

    private static function tagRule(string $attribute, mixed $value, \Closure $fail): void
    {
        $tags = PlaceData::tags((string) $value) ?? [];

        if (count($tags) > self::MAX_TAGS) {
            $fail('List at most '.self::MAX_TAGS.' facilities, separated by commas.');
        } elseif (array_filter($tags, fn (string $tag): bool => mb_strlen($tag) > 40) !== []) {
            $fail('Keep each facility to 40 characters, and put a comma between them.');
        }
    }
}
