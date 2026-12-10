{{-- "Subscription required" popup, opened server-side when a Publish is
     refused for want of a plan (PublishesOwnItems::$showPlanPopup). Livewire
     state drives it, so no jQuery modal has to survive a re-render. --}}
@if ($this->showPlanPopup)
    <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true"
        aria-labelledby="plan-popup-title" wire:keydown.escape="closePlanPopup">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center gap-2" id="plan-popup-title">
                        <i class="fa-solid fa-crown text-warning" aria-hidden="true"></i> Subscription required
                    </h5>
                    <button type="button" class="btn-close" aria-label="Close" wire:click="closePlanPopup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">Choose a plan to publish your items on the storefront. Nothing was published.</p>

                    <ul class="list-group mb-0">
                        @forelse ($this->popupPlans() as $plan)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <span class="f-w-600">{{ $plan->name }}</span>
                                <span class="f-light text-nowrap">
                                    {{ $plan->isFree() ? 'Free' : $plan->price()->format() }} · {{ $plan->duration_label }}
                                </span>
                            </li>
                        @empty
                            <li class="list-group-item f-light">No plans are on offer right now.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" wire:click="closePlanPopup">Not now</button>
                    <a href="{{ route('seller.subscription.index') }}" class="btn btn-primary" wire:navigate>
                        Choose plan
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
@endif
