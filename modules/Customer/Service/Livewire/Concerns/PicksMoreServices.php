<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire\Concerns;

use App\Booking\BundledService;
use App\Booking\ServiceBundle;
use App\Booking\ServiceBundler;
use App\Enums\ServiceLocation;
use App\Models\Item;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Modules\Customer\Service\Support\ShopPicks;

/**
 * Step 1's tick boxes: the shop's other services, to book in the same visit.
 * ServiceBundler decides which may join. The ids come from the browser, so
 * every request drops what the shop does not offer, and says so.
 *
 * Requires the host to provide service() and $location: BookingForm does.
 */
trait PicksMoreServices
{
    /** @var array<int, int|string> ids of the ticked services */
    public array $moreServices = [];

    /** @var array<int|string, int|string> service id => package id */
    public array $morePackages = [];

    /** @var array<int|string, array<int|string, string>> service id => question id => answer */
    public array $moreAnswers = [];

    /** @var ?Collection<int, Item> read once per request */
    private ?Collection $ofShop = null;

    /** @param  list<array{service_id: int, package_id: int, name: string, answers: array<int, string>}>  $saved */
    private function fillMoreServices(array $saved): void
    {
        foreach ($saved as $other) {
            $this->moreServices[] = $other['service_id'];
            $this->morePackages[$other['service_id']] = $other['package_id'];
            $this->moreAnswers[$other['service_id']] = $other['answers'];
        }

        $this->settleMoreServices(array_column($saved, 'name', 'service_id'));
    }

    /**
     * Unticks what cannot be booked here and tells the customer; false when
     * something was unticked.
     *
     * @param  array<int, string>  $names  of services that may be gone from the shop
     */
    private function settleMoreServices(array $names = []): bool
    {
        $ticked = array_unique(array_map('intval', array_filter($this->moreServices, 'is_numeric')));
        $removed = [];
        $this->moreServices = [];

        foreach ($ticked as $id) {
            $other = $this->ofShop()->get($id);
            $problem = $other === null ? null : app(ServiceBundler::class)->problem($this->service(), $other, $this->place());

            if ($other === null || $problem !== null) {
                $removed[] = $other === null && ! isset($names[$id])
                    ? ServiceBundler::GONE
                    : '“'.($other->name ?? $names[$id]).'” was removed. '.($problem ?? 'It can no longer be booked.');
            } elseif (count($this->moreServices) + 1 >= ServiceBundle::MAX_SERVICES) {
                $removed[] = ServiceBundler::tooMany();
            } else {
                $this->moreServices[] = $id;
                $this->fillDefaults($other);
            }
        }

        if ($removed === []) {
            return true;
        }

        $this->addError('moreServices', implode(' ', array_unique($removed)));
        $this->dispatch('crud-focus-invalid', field: 'moreServices');

        return false;
    }

    /** Opened from the services added at the shop: what is ticked here is what is added there and in the cart. */
    private function showOnTheShopPage(): void
    {
        $service = $this->service();

        if (app(ShopPicks::class)->follow((int) $service->seller_id, (int) $service->id, array_column([$service, ...$this->ticked()], 'name', 'id'))) {
            $this->dispatch('cart-changed');
        }
    }

    /** A package that exists, and an empty answer per question. */
    private function fillDefaults(Item $other): void
    {
        $this->morePackages[$other->id] = (int) $this->packageOf($other)->id;
        $given = (array) ($this->moreAnswers[$other->id] ?? []);
        $this->moreAnswers[$other->id] = $this->questionsOf($other)
            ->mapWithKeys(fn ($question): array => [$question->id => is_string($given[$question->id] ?? null) ? $given[$question->id] : ''])
            ->all();
    }

    private function bundle(Item $package): ServiceBundle
    {
        return new ServiceBundle([
            new BundledService($this->service(), $package),
            ...array_map(fn (Item $other): BundledService => new BundledService($other, $this->packageOf($other)), $this->ticked()),
        ]);
    }

    /** @return list<array{service: Item, package: Item, ticked: bool, problem: ?string}> */
    private function moreOptions(): array
    {
        $ticked = array_map(fn (Item $other): int => (int) $other->id, $this->ticked());

        return $this->ofShop()->map(fn (Item $other): array => [
            'service' => $other,
            'package' => $this->packageOf($other),
            'ticked' => in_array((int) $other->id, $ticked, true),
            'problem' => app(ServiceBundler::class)->problem($this->service(), $other, $this->place()),
        ])->values()->all();
    }

    /** @return array<string, mixed> */
    private function moreRules(): array
    {
        $rules = [];

        foreach ($this->ticked() as $other) {
            $rules['morePackages.'.$other->id] = ['required', 'integer', Rule::in($other->packages->pluck('id')->all())];

            foreach ($this->questionsOf($other) as $question) {
                $rules["moreAnswers.{$other->id}.{$question->id}"] = [$question->is_required ? 'required' : 'nullable', Rule::in($question->optionList())];
            }
        }

        return $rules;
    }

    /** @return array<string, string> */
    private function moreMessages(): array
    {
        $messages = [];

        foreach ($this->ticked() as $other) {
            $messages["morePackages.{$other->id}.required"] = "Choose a package for {$other->name}.";
            $messages["morePackages.{$other->id}.in"] = 'Choose one of the listed packages.';

            foreach ($this->questionsOf($other) as $question) {
                $messages["moreAnswers.{$other->id}.{$question->id}.required"] = "Answer “{$question->label}” for {$other->name}.";
                $messages["moreAnswers.{$other->id}.{$question->id}.in"] = 'Pick one of the listed answers.';
            }
        }

        return $messages;
    }

    /** @return list<array{service_id: int, package_id: int, name: string, answers: array<int, string>}> for the booking draft */
    private function moreForDraft(): array
    {
        return array_map(fn (Item $other): array => [
            'service_id' => (int) $other->id,
            'package_id' => (int) $this->packageOf($other)->id,
            'name' => (string) $other->name,
            'answers' => array_filter((array) ($this->moreAnswers[$other->id] ?? []), fn ($answer): bool => $answer !== ''),
        ], $this->ticked());
    }

    /** @return list<Item> the ticked services, in the order they were ticked */
    private function ticked(): array
    {
        return array_values(array_filter(array_map(
            fn (mixed $id): ?Item => is_numeric($id) ? $this->ofShop()->get((int) $id) : null,
            $this->moreServices,
        )));
    }

    /** The chosen package, or the cheapest until one is chosen. */
    private function packageOf(Item $other): Item
    {
        $id = $this->morePackages[$other->id] ?? null;

        return (is_numeric($id) ? $other->packages->firstWhere('id', (int) $id) : null) ?? $other->packages->sortBy('price_paise')->first();
    }

    /** @return Collection<int, Item> by id */
    private function ofShop(): Collection
    {
        return $this->ofShop ??= app(ServiceRepositoryContract::class)->othersOfShop($this->service())->keyBy('id');
    }

    private function place(): ServiceLocation
    {
        return ServiceLocation::tryFrom($this->location) ?? ServiceLocation::AtCustomer;
    }
}
