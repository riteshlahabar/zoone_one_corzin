<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire\Concerns;

use App\Actions\Seller\DecideStorePublishAction;
use App\Exceptions\StorePublishBlockedException;
use App\Models\Seller;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Approve or reject a store's publish request on the store's review screen.
 * The rules are DecideStorePublishAction's; this only collects input.
 *
 * Expects the using component to have `int $sellerId`, flash(), tradingNote()
 * and reloadScreen().
 */
trait DecidesPublishRequest
{
    /** When the request this page showed was sent; a decision on any other one is refused. */
    #[Locked]
    public ?int $publishRequest = null;

    public bool $rejectingPublish = false;

    public string $publishReason = '';

    public function approvePublish(): void
    {
        $this->decidePublish(function (): void {
            $store = app(DecideStorePublishAction::class)->approve($this->sellerId, $this->publishRequest, auth()->user());
            $this->flash($store, 'is published'.$this->tradingNote($store));
        });
    }

    public function askRejectPublish(): void
    {
        $this->cancelRejectPublish();
        $this->rejectingPublish = true;
    }

    public function cancelRejectPublish(): void
    {
        $this->resetValidation('publishReason');
        $this->reset('rejectingPublish', 'publishReason');
    }

    public function rejectPublish(): void
    {
        $this->publishReason = trim($this->publishReason);
        $min = DecideStorePublishAction::REASON_MIN;
        $max = DecideStorePublishAction::REASON_MAX;

        try {
            $this->validate(['publishReason' => ['required', 'string', "min:{$min}", "max:{$max}"]], [
                'publishReason.required' => 'Enter the reason. The seller is told exactly this.',
                'publishReason.min' => "The reason needs at least {$min} characters.",
                'publishReason.max' => "Keep the reason under {$max} characters.",
            ]);
        } catch (ValidationException $e) {
            $this->dispatch('crud-focus-invalid', field: 'publishReason');

            throw $e;
        }

        $this->decidePublish(function (): void {
            $store = app(DecideStorePublishAction::class)->reject($this->sellerId, $this->publishRequest, $this->publishReason, auth()->user());
            $this->flash($store, 'was not approved for publishing. Its seller sees your reason.');
        });
    }

    private function openPublishRequest(Seller $seller): void
    {
        $this->publishRequest = $seller->publish_requested_at?->getTimestamp();
    }

    /** @param  callable(): void  $decision */
    private function decidePublish(callable $decision): void
    {
        try {
            $decision();
        } catch (StorePublishBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->reloadScreen();
    }
}
