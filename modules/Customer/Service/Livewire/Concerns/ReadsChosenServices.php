<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire\Concerns;

use App\Booking\ServiceBundle;
use Modules\Customer\Service\Support\DraftServices;

/**
 * Every service chosen on step 1, for the steps after it. One that was
 * switched off meanwhile is left out of the totals and named, and the
 * customer cannot go on before editing the services.
 *
 * Requires the host to provide service(): ResolvesPublicService does.
 */
trait ReadsChosenServices
{
    /** @var ?array{bundle: ServiceBundle, gone: list<string>} read once per request */
    private ?array $chosenServices = null;

    private function bundle(): ServiceBundle
    {
        return $this->readChosen()['bundle'];
    }

    /** Names a service that is gone; true when there is one. */
    private function reportGoneServices(): bool
    {
        $gone = $this->readChosen()['gone'];

        if ($gone === []) {
            return false;
        }

        $this->resetErrorBag('moreServices');
        $this->addError('moreServices', '“'.implode('”, “', $gone).'” can no longer be booked together with your other services. Please check your services.');

        return true;
    }

    /** @return array{bundle: ServiceBundle, gone: list<string>} */
    private function readChosen(): array
    {
        return $this->chosenServices ??= app(DraftServices::class)->read($this->service());
    }
}
