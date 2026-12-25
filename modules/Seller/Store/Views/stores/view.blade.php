{{-- Store Management → View (requirements 8, 9, 11, 12, 13). --}}
@php($ready = $remaining === 0)
@php($isLodge = $type === \App\Enums\BusinessType::Lodging)
@php($percent = $required > 0 ? min(100, (int) floor($listings * 100 / $required)) : 100)
<div class="container-fluid">
    @if ($notice)
        <div class="alert alert-{{ $noticeTone === 'error' ? 'danger' : 'success' }} dark" role="alert" data-store-notice>{{ $notice }}</div>
    @endif
    <div class="row">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h4 class="mb-0">{{ $store->store_name }}</h4>
                        <p class="f-light mb-0">{{ $type?->label() ?? '—' }} · {{ implode(', ', $categories) ?: 'No category' }}</p>
                    </div>
                    <div class="d-flex gap-2">
                        <span class="badge badge-light-{{ $store->status->colour() }}">{{ $store->status->label() }}</span>
                        <span class="badge badge-light-{{ $store->publishState()->colour() }}" data-publish-badge>{{ $store->publishState()->label() }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach (array_filter([
                            'Business type' => $type?->label(),
                            'Categories' => implode(', ', $categories),
                            'Phone' => $store->phone,
                            'Email' => $store->email,
                            'Address' => \App\Support\StoreAddress::line($store),
                            'Total '.$itemsWord => (string) $listings,
                            'Commission' => $commission,
                            'Revenue model' => $revenueModel,
                        ]) as $label => $value)
                            <div class="col-md-6">
                                <p class="f-light f-12 mb-1">{{ $label }}</p>
                                <p class="mb-0 f-w-500">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p class="f-light f-12 mt-3 mb-0"><i class="fa-solid fa-lock me-1"></i> Commission is set by ZooneOne and cannot be changed here.</p>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button type="button" class="btn btn-outline-primary btn-sm" wire:click="openStore({{ $store->id }}, 'edit')">Edit store</button>
                        @if ($hasListingScreens)
                            <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="openStore({{ $store->id }}, 'listings')">Manage {{ ucfirst($itemsWord) }}</button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Requirements 3.4–3.9: categories and their subcategories; an extra one can be removed. --}}
            <div class="card" data-store-categories>
                <div class="card-header"><h5 class="mb-0">Categories</h5></div>
                <div class="card-body">
                    @foreach ($categoryRows as $row)
                        <div class="border rounded p-2 mb-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong>{{ $row['name'] }}</strong>
                                @if ($row['main'])
                                    <span class="badge badge-light-primary">Main category</span>
                                @else
                                    <button type="button" class="btn btn-outline-danger btn-xs btn-sm" wire:click="removeCategory({{ $row['id'] }})" wire:confirm="Remove {{ $row['name'] }} from this store?" data-remove-category="{{ $row['id'] }}">Remove</button>
                                @endif
                            </div>
                            <p class="f-12 f-light mb-0 mt-1">Subcategories: {{ implode(', ', $row['subcategories']) ?: 'none yet' }}{{-- A room is not filed under a category. --}}@unless ($isLodge) · {{ $row['listings'] }} {{ $row['listings'] === 1 ? Str::singular($itemsWord) : $itemsWord }}@endunless</p>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($type === \App\Enums\BusinessType::Food)
                {{-- Requirements 5.6–5.9: optional FSSAI details, reviewed by ZooneOne. --}}
                <div class="card" data-fssai>
                    <div class="card-header"><h5 class="mb-0">FSSAI licence (optional)</h5></div>
                    <div class="card-body">
                        @if ($fssaiDoc)
                            @php($fssaiUrl = route('seller.kyc.document', ['document' => $fssaiDoc->id]))
                            <x-panel.document-row class="is-compact" :type="$fssaiDoc->type" :document="$fssaiDoc" :url="$fssaiUrl" data-fssai-status>
                                <x-panel.action-button kind="view" :subject="$fssaiDoc->type->label()" :href="$fssaiUrl"
                                    :data-viewer="$fssaiDoc->type->label()" :data-viewer-type="$fssaiDoc->isImage() ? 'image' : 'pdf'" :data-viewer-note="$fssaiDoc->original_name" />
                            </x-panel.document-row>
                        @endif
                        <p class="mb-3">Number: <strong>{{ $store->fssai ?: 'not given' }}</strong></p>
                        <form wire:submit="submitFssai" novalidate>
                            <div class="mb-3" data-crud-field="fssaiNumber">
                                <label class="form-label" for="fssaiNumber">FSSAI number</label>
                                <input type="text" inputmode="numeric" class="form-control @error('fssaiNumber') is-invalid @enderror" placeholder="14-digit FSSAI number" wire:model="fssaiNumber" id="fssaiNumber">
                                @error('fssaiNumber') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div data-crud-field="fssaiFile">
                                <label class="form-label" for="fssaiFile">{{ $fssaiDoc ? 'New licence file' : 'Licence file' }}</label>
                                <x-panel.file-drop id="fssaiFile" model="fssaiFile" :file="$fssaiFile" />
                            </div>
                            <button type="submit" class="btn btn-action btn-primary mt-3" wire:loading.attr="disabled" wire:target="submitFssai,fssaiFile">
                                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Send FSSAI details
                            </button>
                        </form>
                        <p class="f-12 f-light mt-2 mb-0">FSSAI review is not needed to publish. Holding the licence the law requires is your responsibility.</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-xl-5">
            <div class="card" id="publish">
                <div class="card-header"><h5 class="mb-0">Publish store</h5></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between f-12 mb-1">
                        <span>Required {{ $itemsWord }}: <b>{{ $required }}</b></span>
                        <span>Current {{ $itemsWord }}: <b>{{ $listings }}</b></span>
                        <span>Remaining: <b>{{ $remaining }}</b></span>
                    </div>
                    <div class="progress mb-3" style="height:8px" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $isLodge ? 'Rooms' : 'Items' }} towards the minimum">
                        <div class="progress-bar {{ $ready ? 'bg-success' : 'bg-warning' }}" style="width: {{ $percent }}%"></div>
                    </div>

                    <div class="alert alert-light-{{ $ready ? 'success' : 'info' }} d-flex gap-2 align-items-start" role="status" data-listing-message>
                        <i class="fa-solid fa-circle-info mt-1" aria-hidden="true"></i>
                        <span>
                            @if ($ready)
                                Your store meets the minimum {{ $isLodge ? 'room' : 'item' }} requirements and is ready to publish.
                            @else
                                Add {{ $remaining }} more {{ $remaining === 1 ? \Illuminate\Support\Str::singular($noun) : $noun }} to unlock publishing and make your store available to customers.
                            @endif
                        </span>
                    </div>

                    @if (! $ready && $hasListingScreens)
                        <button type="button" class="btn btn-outline-primary btn-sm mb-3" wire:click="openStore({{ $store->id }}, 'add-listing')">
                            <i class="fa-solid fa-plus me-1"></i> {{ $addListing }}
                        </button>
                    @endif

                    @if ($plansApply)
                        <p class="f-12 mb-3">
                            Subscription:
                            @if ($running)
                                <b>{{ $running->plan_name }}</b> until {{ \App\Support\IstDate::date($running->ends_at) }}
                            @else
                                <b>none running</b> — a plan is needed when you publish.
                            @endif
                        </p>
                    @endif

                    @if ($store->is_published)
                        <button type="button" class="btn btn-outline-warning w-100" wire:click="unpublish"
                            wire:confirm="Unpublish this store? Customers will no longer see it or its {{ $itemsWord }}. {{ ucfirst($ordersWord) }} and history are kept.">Unpublish Store</button>
                    @elseif ($store->awaitsPublishApproval())
                        <div class="alert alert-light-warning d-flex gap-2 align-items-start mb-0" role="status" data-publish-waiting>
                            <i class="fa-solid fa-clock mt-1" aria-hidden="true"></i>
                            <span><b class="d-block">Waiting for ZooneOne approval</b> Sent on {{ \App\Support\IstDate::dateTime($store->publish_requested_at) }}. Customers will see your store once it is approved.</span>
                        </div>
                    @else
                        @if (filled($store->publish_reject_reason))
                            <div class="alert alert-light-danger d-flex gap-2 align-items-start" role="status" data-publish-rejected>
                                <i class="fa-solid fa-circle-xmark mt-1" aria-hidden="true"></i>
                                <span class="text-break"><b class="d-block">ZooneOne did not approve this store</b> Reason: {{ $store->publish_reject_reason }}<br>Correct it, then publish again.</span>
                            </div>
                        @endif
                        <button type="button" class="btn btn-success w-100" wire:click="publish" wire:loading.attr="disabled" @disabled(! $ready)>Publish Store</button>
                        @unless ($store->isApprovedToPublish())
                            <p class="f-12 f-light mt-2 mb-0">ZooneOne approves a new store before customers see it.</p>
                        @endunless
                    @endif

                    @if ($plans->isNotEmpty())
                        <div class="mt-3" data-plans>
                            <p class="f-w-600 mb-2">Choose a subscription plan to publish this store</p>
                            @foreach ($plans as $plan)
                                <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center">
                                    <span>{{ $plan->name }} · {{ $plan->price()->format() }} / {{ $plan->duration_label }}</span>
                                </div>
                            @endforeach
                            <a class="btn btn-primary btn-sm" href="{{ route('seller.subscription.index') }}" wire:click.prevent="openStore({{ $store->id }}, 'subscription')">Go to subscription</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
