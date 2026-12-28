<?php

declare(strict_types=1);

namespace Modules\Seller\Subscription\Livewire;

use App\Actions\Seller\PublishStoreAction;
use App\Actions\Subscription\ClaimPublishPromptAction;
use App\Models\Seller;
use App\Support\PublishInvitation;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Subscription\PublishNextStep;

/**
 * "Your plan is active! Now publish your store" (owner, 28-12-2026). It opens by
 * itself once after a plan starts, on the dashboard or the Subscription page,
 * and from the Publish your store button there.
 *
 * Mounting only asks whether it is due; the browser opens it after the page is
 * shown. The page names the store and the id is locked, so the popup speaks of
 * and publishes that store alone, also when another tab opened a different one.
 * It is looked up among the signed-in user's own stores every time.
 */
final class PublishStorePopup extends Component
{
    private const PUBLISHED = 'published';

    private const WAITING = 'waiting';

    #[Locked]
    public int $storeId;

    #[Locked]
    public bool $due = false;

    #[Locked]
    public bool $open = false;

    /** What publishing did: PUBLISHED or WAITING. */
    #[Locked]
    public ?string $result = null;

    /** Why the server refused to publish just now. */
    #[Locked]
    public ?string $refusal = null;

    /** The dashboard is open to staff, so the popup checks the right to publish on every call. */
    public function boot(PanelGate $gate): void
    {
        abort_unless($gate->mayOpen('seller.stores.show'), 403);
    }

    public function mount(int $storeId, PublishInvitation $invitation): void
    {
        $this->storeId = $storeId;
        $this->due = $invitation->isDue($this->store());
    }

    public function showDue(PublishInvitation $invitation, ClaimPublishPromptAction $claim): void
    {
        $this->due = false;
        $store = $this->store();

        if (! $this->open && $invitation->isDue($store)) {
            $this->open = $claim->handle($store);
        }
    }

    #[On('publish-store-open')]
    public function show(PublishInvitation $invitation, ClaimPublishPromptAction $claim): void
    {
        $store = $this->store();
        $this->reset('due', 'result', 'refusal');
        $this->open = $invitation->stands($store);
        $claim->handle($store);

        // Published or sent from another tab meanwhile: the button goes.
        if (! $this->open) {
            $this->dispatch('store-publish-sent');
        }
    }

    public function later(): void
    {
        $this->reset('open', 'result', 'refusal');
    }

    /** PublishStoreAction checks everything again: what was ready when the popup opened may be gone. */
    public function publish(PublishStoreAction $publish): void
    {
        $this->refusal = null;

        try {
            $store = $publish->publish($this->store(), auth()->user());
        } catch (InvalidArgumentException $e) {
            $this->refusal = $e->getMessage();

            return;
        }

        $this->result = $store->is_published ? self::PUBLISHED : self::WAITING;
        $this->dispatch('store-publish-sent');
    }

    /** The missing step's own screen, with the panel switched to this store. */
    public function openStep(PublishNextStep $steps): void
    {
        $this->refusal = null;
        $store = $this->store();
        $route = $steps->for($store)['route'] ?? null;

        // Done meanwhile: the popup is drawn again as the store stands now.
        if ($route === null) {
            return;
        }

        app(CurrentStore::class)->select((int) $store->id);
        $this->redirectRoute($route, navigate: false);
    }

    public function render(PublishNextStep $steps): View
    {
        $store = $this->open ? $this->store() : null;

        return view('seller-subscription::publish-popup', [
            'store' => $store,
            'step' => $store === null || $this->result !== null ? null : $steps->for($store),
            'published' => $this->result === self::PUBLISHED,
        ]);
    }

    private function store(): Seller
    {
        $store = app(CurrentStore::class)->stores()?->with('category')->whereKey($this->storeId)->first();
        abort_if($store === null, 404);

        return $store;
    }
}
