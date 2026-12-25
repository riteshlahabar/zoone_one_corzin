<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire\Concerns;

use App\Actions\Lodging\AddRoomWalkInAction;
use App\Actions\Lodging\EndRoomWalkInAction;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\Stay;
use App\Repositories\Contracts\LodgingWalkInRepositoryContract;
use App\Support\IstDate;
use Livewire\Attributes\Locked;

/**
 * The walk-in window of the Room view: how many nights the guests take a free
 * room from the night shown, or, for a walk-in, that they left early.
 */
trait TakesWalkIns
{
    /** The room whose window is open. */
    #[Locked]
    public ?int $roomId = null;

    /** The walk-in to end; null while one is put in. */
    #[Locked]
    public ?int $walkInId = null;

    public string $nights = '1';

    public function askNights(int $roomId): void
    {
        $this->closeWalkIn();
        $this->roomId = $roomId;
    }

    public function askEnd(int $roomId, int $walkInId): void
    {
        $this->closeWalkIn();
        $this->roomId = $roomId;
        $this->walkInId = $walkInId;
    }

    public function closeWalkIn(): void
    {
        $this->reset('roomId', 'walkInId', 'nights');
        $this->resetValidation();
    }

    public function addWalkIn(AddRoomWalkInAction $add): void
    {
        if ($this->roomId === null) {
            return;
        }

        $this->resetValidation();
        $most = Stay::MAX_NIGHTS;
        $check = validator(['nights' => $this->nights], ['nights' => ['bail', 'required', 'integer', 'between:1,'.$most]], [
            'nights.required' => 'Enter the number of nights, such as 2.',
            'nights.integer' => 'Enter a whole number of nights, such as 2.',
            'nights.between' => "Enter 1 to {$most} nights.",
        ]);

        if ($check->fails()) {
            $this->showWalkInError('nights', $check->errors()->first('nights'));

            return;
        }

        try {
            $walkIn = $add->handle($this->storeId(), $this->roomId, $this->nightShown(), (int) $this->nights);
        } catch (LodgingRefusedException $e) {
            // About the room or the date: said above the box.
            $this->showWalkInError($e->field === 'nights' ? 'nights' : 'walkIn', $e->getMessage());

            return;
        }

        $roomId = $this->roomId;
        $this->closeWalkIn();
        $this->say($walkIn->room->title().': walk-in for '.$walkIn->nights.' '.str('night')->plural($walkIn->nights).', leaves '.IstDate::date($walkIn->check_out).'.', "end-{$roomId}");
    }

    public function endWalkIn(EndRoomWalkInAction $end): void
    {
        if ($this->walkInId === null) {
            return;
        }

        $storeId = $this->storeId();
        $title = app(LodgingWalkInRepositoryContract::class)->findForSeller($this->walkInId, $storeId)?->room->title();

        try {
            $end->handle($storeId, $this->walkInId);
        } catch (LodgingRefusedException $e) {
            $this->closeWalkIn();
            $this->say($e->getMessage(), failed: true);

            return;
        }

        $roomId = $this->roomId;
        $this->closeWalkIn();
        $this->say("{$title}: the walk-in has ended. The room is free again.", "walk-in-{$roomId}");
    }

    private function showWalkInError(string $field, string $message): void
    {
        $this->addError($field, $message);
        $this->dispatch('crud-focus-invalid', field: $field);
    }
}
