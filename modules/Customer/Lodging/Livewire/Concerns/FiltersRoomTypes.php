<?php

declare(strict_types=1);

namespace Modules\Customer\Lodging\Livewire\Concerns;

use App\Lodging\FreeRoomType;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * The filter above the available rooms: all room types, or one of them. It
 * only hides the others: rooms picked, prices and what can be booked stay the
 * same. In the address bar, so a refresh, Back and signing in keep it.
 */
trait FiltersRoomTypes
{
    /** Id of the only room type shown; empty for all. */
    #[Url(as: 'type')]
    public string $onlyType = '';

    public function showType(string $roomType): void
    {
        $this->resetValidation();
        $this->onlyType = $roomType;
    }

    /**
     * The room types to show. One that is not available for this stay gives way to all.
     *
     * @param  Collection<int, FreeRoomType>  $free
     * @return Collection<int, FreeRoomType>
     */
    private function shownTypes(Collection $free): Collection
    {
        $only = $free->filter(fn (FreeRoomType $found): bool => (string) $found->type->id === $this->onlyType)->values();

        if ($only->isEmpty()) {
            $this->onlyType = '';
        }

        return $this->onlyType === '' ? $free : $only;
    }
}
