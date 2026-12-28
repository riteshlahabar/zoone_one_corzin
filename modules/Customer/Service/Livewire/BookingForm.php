<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Enums\ServiceLocation;
use App\Models\Item;
use App\Repositories\Contracts\AddressRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Serviceability\ServiceabilityChecker;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Customer\Service\Support\BookingDraft;

/**
 * `/book/{id}` — step 1: package, other services of the shop to do in the
 * same visit, where the service happens, the address, the questions of each
 * service's category and notes. The provider step is already done,
 * because a service belongs to one provider, so Continue goes to the time.
 */
#[Layout('customer::layouts.app')]
final class BookingForm extends Component
{
    use Concerns\PicksMoreServices;
    use Concerns\ReportsBookingErrors;
    use Concerns\ResolvesPublicService;

    public int $serviceId;

    public ?int $packageId = null;

    public string $location = '';

    public ?int $addressId = null;

    /** @var array<int|string, string> */
    public array $answers = [];

    public string $notes = '';

    /** @var array<int, Collection> the questions by category id, read once per request */
    private array $askedOf = [];

    public function mount(int $id, BookingDraft $draft, AddressRepositoryContract $addresses): void
    {
        $this->serviceId = $id;
        $service = $this->service();
        $saved = $draft->get($id);

        $this->packageId = isset($saved['package_id']) && $service->packages->contains('id', (int) $saved['package_id'])
            ? (int) $saved['package_id']
            : (int) $service->packages->first()->id;
        $this->location = (string) ($saved['location'] ?? match (true) {
            (bool) $service->serves_online => ServiceLocation::Online->value,
            (bool) $service->serves_at_customer => ServiceLocation::AtCustomer->value,
            default => ServiceLocation::AtProvider->value,
        });
        $this->addressId = isset($saved['address_id']) ? (int) $saved['address_id'] : $addresses->defaultForCustomer((int) Auth::id())?->id;
        $this->answers = array_map('strval', (array) ($saved['answers'] ?? []));
        $this->notes = (string) ($saved['notes'] ?? '');
        $this->fillMoreServices($draft->others($id));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $service = $this->service();
        $offered = array_values(array_filter([
            $service->serves_at_customer ? ServiceLocation::AtCustomer->value : null,
            $service->serves_at_provider ? ServiceLocation::AtProvider->value : null,
            $service->serves_online ? ServiceLocation::Online->value : null,
        ]));
        $rules = [
            'packageId' => ['required', 'integer', Rule::in($service->packages->pluck('id')->all())],
            'location' => ['required', Rule::in($offered)],
            'addressId' => [Rule::requiredIf($this->location === ServiceLocation::AtCustomer->value), 'nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
            ...$this->moreRules(),
        ];

        foreach ($this->questions() as $question) {
            $rules['answers.'.$question->id] = [$question->is_required ? 'required' : 'nullable', Rule::in($question->optionList())];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $messages = [
            'packageId.required' => 'Choose a package.',
            'packageId.in' => 'Choose one of the listed packages.',
            'location.required' => 'Choose where the service takes place.',
            'location.in' => 'Choose one of the places this provider offers.',
            'addressId.required' => 'Choose the address where the provider should come.',
            'notes.max' => 'Keep the instructions under 500 characters.',
            ...$this->moreMessages(),
        ];

        foreach ($this->questions() as $question) {
            $messages['answers.'.$question->id.'.required'] = 'Answer “'.$question->label.'”.';
            $messages['answers.'.$question->id.'.in'] = 'Pick one of the listed answers.';
        }

        return $messages;
    }

    public function updated(string $property): void
    {
        $this->validateFieldAndFocus($property);

        // Another place may not suit a ticked service.
        if ($property === 'location' || str_starts_with($property, 'moreServices')) {
            $this->settleMoreServices();
            $this->showOnTheShopPage();
        }
    }

    public function continue(BookingDraft $draft, AddressRepositoryContract $addresses, ServiceabilityChecker $serviceability): mixed
    {
        // One was switched off while the page was open: the customer sees that first.
        if (! $this->settleMoreServices()) {
            return null;
        }

        $this->validateAndFocus();
        $service = $this->service();

        if ($this->location === ServiceLocation::AtCustomer->value) {
            $address = $addresses->findForCustomer((int) $this->addressId, (int) Auth::id());

            if ($address === null || ! $serviceability->check($service->seller, $address)) {
                $this->addError('addressId', 'This provider does not visit that address. Choose another, or go to the provider.');
                $this->dispatch('crud-focus-invalid', field: 'addressId');

                return null;
            }
        }

        $draft->merge($service->id, [
            'package_id' => $this->packageId,
            'location' => $this->location,
            'address_id' => $this->location === ServiceLocation::AtCustomer->value ? $this->addressId : null,
            'answers' => array_filter($this->answers, fn ($a): bool => $a !== ''),
            'notes' => trim($this->notes) === '' ? null : trim($this->notes),
            'others' => $this->moreForDraft(),
        ]);

        return $this->redirectRoute('customer.book.time', ['id' => $service->id], navigate: true);
    }

    public function render(AddressRepositoryContract $addresses, ReviewRepositoryContract $reviews): View
    {
        $service = $this->service();
        $package = $service->packages->firstWhere('id', $this->packageId) ?? $service->packages->first();

        return view('customer::service.booking-form', [
            'service' => $service,
            'package' => $package,
            'bundle' => $this->bundle($package),
            'moreOptions' => $this->moreOptions(),
            'questionGroups' => $this->questionGroups(),
            'addresses' => $addresses->allForCustomer((int) Auth::id()),
            'rating' => $reviews->ratingForSeller((int) $service->seller_id),
        ])->title('Book '.$service->name);
    }

    private function questions(): Collection
    {
        return $this->questionsOf($this->service());
    }

    private function questionsOf(Item $service): Collection
    {
        return $this->askedOf[(int) $service->category_id] ??= app(ServiceRepositoryContract::class)->questionsForCategory((int) $service->category_id);
    }

    /** @return list<array{service: string, field: string, questions: Collection}> per chosen service, those with none left out */
    private function questionGroups(): array
    {
        $groups = [['service' => (string) $this->service()->name, 'field' => 'answers', 'questions' => $this->questions()]];

        foreach ($this->ticked() as $other) {
            $groups[] = ['service' => (string) $other->name, 'field' => 'moreAnswers.'.$other->id, 'questions' => $this->questionsOf($other)];
        }

        return array_values(array_filter($groups, fn (array $group): bool => $group['questions']->isNotEmpty()));
    }
}
