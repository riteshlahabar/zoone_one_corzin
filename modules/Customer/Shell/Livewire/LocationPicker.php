<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\Livewire;

use App\Models\PincodeCentroid;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\CustomerLocation;
use App\Support\MapPoint;
use App\Support\Pincode;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Customer\Shell\Concerns\FocusesFirstInvalidField;

/**
 * The header's location box — the one place a customer sets where they are.
 *
 * It replaces the design's `chooseLocation()`, which opened a JavaScript
 * `prompt()` and only rewrote the label. The chosen pincode now goes into the
 * session through App\Support\CustomerLocation, and every public listing
 * filters on it: home, `/stores`, `/c/{category}` and the service provider
 * directory. Checkout's "not serviceable" refusal therefore stops being a
 * late surprise — a store that cannot reach the customer is never shown.
 *
 * Nested in the shell header, so it renders on every storefront screen and is
 * reachable by a guest. There is no account column behind it on purpose: the
 * storefront has to be browsable before anybody signs in.
 *
 * It writes the session and nothing else. It owns no listing and no query.
 * `CustomerLocation` validates and keeps the six digits and, after "Use my
 * current location", the GPS point beside them for the distances of Nearby
 * Places. No property here holds that point, so it is never in the page.
 */
final class LocationPicker extends Component
{
    use FocusesFirstInvalidField;

    /** The six digits as typed. Never a coordinate: a property is readable in the page. */
    public string $pincode = '';

    /** Whether the dropdown panel is open. Closed on every page load. */
    public bool $open = false;

    /** Suggestions, as a flat list: the view renders strings, never models. */
    private const SUGGESTIONS = 6;

    public function mount(): void
    {
        // Prefilled with whatever is already set, so re-opening the box shows
        // the current choice rather than an empty field.
        $this->pincode = (string) $this->location()->pincode();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // Pincode::RULE is the one definition of this regex in the app.
            // A second spelling is a screen that accepts what another refuses.
            'pincode' => ['required', Pincode::RULE],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pincode.required' => 'Enter your 6-digit pincode to see what is available near you.',
            'pincode.regex' => Pincode::CUSTOMER_MESSAGE,
        ];
    }

    public function toggle(): void
    {
        $this->open = ! $this->open;

        if (! $this->open) {
            $this->resetValidation();
        }
    }

    /**
     * Closed from chrome.js on a click outside the box or on Escape.
     *
     * The open state is server-side because the chosen pincode is, so the
     * panel has to be closed by telling this component — hiding it in the
     * browser would leave the two out of step and the next toggle would look
     * like it did nothing.
     */
    /** "Change pincode" on the no-sellers notice opens this panel. */
    #[On('open-location-panel')]
    public function openPanel(): void
    {
        $this->open = true;
    }

    #[On('close-location-panel')]
    public function close(): void
    {
        $this->open = false;
        $this->resetValidation();
    }

    /**
     * Accept the typed pincode.
     *
     * Validated field-first so chrome.js scrolls to and highlights the one
     * input, then the whole page is reloaded: every listing on it filters on
     * this value, and they are separate Livewire components that would
     * otherwise keep rendering the previous location's rows.
     */
    public function apply(): void
    {
        $this->keep(null);
    }

    /** @param  ?MapPoint  $gps  only from useCoordinates(): a chosen pincode is measured from its centre */
    private function keep(?MapPoint $gps): void
    {
        $this->validateFieldAndFocus('pincode');

        // Any valid pincode is accepted, in our list or not: when nobody sells
        // there, CoverageNotice says so under the header. Refused rather than
        // trusted even after validation: this is the value every listing's
        // where clause is built from.
        if (! $this->location()->set($this->pincode, $gps)) {
            $this->addError('pincode', Pincode::CUSTOMER_MESSAGE);
            $this->dispatch('crud-focus-invalid', field: 'pincode');

            return;
        }

        $this->reload();
    }

    /** Choose one of the suggestions the picker offered. */
    public function choose(string $pincode): void
    {
        $this->pincode = Pincode::normalise($pincode);

        $this->apply();
    }

    /**
     * "Use my current location": the browser's GPS point, matched to the
     * nearest pincode in our dataset. The pincode decides what is listed; the
     * point is kept beside it for this session only (CustomerLocation), so
     * Nearby Places can say how far things really are.
     */
    #[On('use-coordinates')]
    public function useCoordinates(mixed $lat = null, mixed $lng = null, mixed $accuracy = null): void
    {
        $this->open = true;

        if (! is_numeric($lat) || ! is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            $this->addError('pincode', 'We could not read your location. Enter your pincode instead.');

            return;
        }

        // Null outside India, where no pincode is near either.
        $here = MapPoint::reported($lat, $lng, $accuracy);
        $nearest = $here === null ? null : app(PincodeRepositoryContract::class)->nearest($here->lat, $here->lng);

        if ($nearest === null) {
            $this->addError('pincode', 'We do not serve your current area yet. Enter a pincode instead.');

            return;
        }

        $this->pincode = (string) $nearest->pincode;
        $this->keep($here);
    }

    /** Back to browsing everything, which is the unfiltered storefront. */
    public function clear(): void
    {
        $this->location()->forget();

        $this->pincode = '';
        $this->resetValidation();

        $this->reload();
    }

    public function render(): View
    {
        return view('customer::shell.location-picker', [
            'label' => $this->location()->label(),
            'suggestions' => $this->suggestions(),
        ]);
    }

    /**
     * What the dropdown offers while the customer types. Only once the panel
     * is open and there is something to match, so an untouched header costs
     * no query at all.
     *
     * @return list<array{pincode: string, label: string}>
     */
    private function suggestions(): array
    {
        $term = trim($this->pincode);

        if (! $this->open || mb_strlen($term) < 3) {
            return [];
        }

        return app(PincodeRepositoryContract::class)
            ->suggest($term, self::SUGGESTIONS)
            ->map(fn (PincodeCentroid $row): array => [
                'pincode' => (string) $row->pincode,
                'label' => $row->label(),
            ])
            ->values()
            ->all();
    }

    /**
     * A full reload, not a Livewire re-render.
     *
     * The listings are sibling components; a nested child's update does not
     * re-render them, so without this the header would say one location while
     * the page below still showed another's stores. `reload()` takes no URL,
     * which is also why there is no redirect target here for a tampered
     * payload to point somewhere else.
     */
    private function reload(): void
    {
        $this->open = false;

        $this->js('window.location.reload()');
    }

    private function location(): CustomerLocation
    {
        return app(CustomerLocation::class);
    }
}
