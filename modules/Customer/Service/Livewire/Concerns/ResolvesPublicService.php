<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire\Concerns;

use App\Models\Item;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Re-resolves `$serviceId` through findPublicService() once per request —
 * an unpublished service or a withdrawn provider is a 404 even mid-booking.
 * The private cache is not part of the component's state, so every request
 * reads afresh.
 */
trait ResolvesPublicService
{
    private ?Item $resolvedService = null;

    private function service(): Item
    {
        return $this->resolvedService ??= app(ServiceRepositoryContract::class)->findPublicService($this->serviceId)
            ?? throw new NotFoundHttpException;
    }
}
