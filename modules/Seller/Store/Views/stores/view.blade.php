{{-- Store Management → View (requirements 8, 9, 11, 12, 13). --}}
@php($ready = $remaining === 0)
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
                        <span class="badge badge-light-{{ $store->is_published ? 'success' : 'secondary' }}" data-publish-badge>{{ $store->is_published ? 'Published' : 'Unpublished' }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach (array_filter([
                            'Business type' => $type?->label(),
                            'Categories' => implode(', ', $categories),
                            'Phone' => $store->phone,
                            'Email' => $store->email,
                            'Address' => trim(implode(', ', array_filter([$store->address_line, $store->address_line_2, $store->landmark, $store->city, $store->state.' '.$store->pincode]))),
                            'Total listings' => (string) $listings,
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
                        <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="openStore({{ $store->id }}, 'listings')">Manage Listings</button>
                    </div>
                </div>
            </div>

            {{-- Requirements 3.4–3.9: categories and their subcategories; add or remove. --}}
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
                            <p class="f-12 f-light mb-0 mt-1">Subcategories: {{ implode(', ', $row['subcategories']) ?: 'none yet' }} · {{ $row['listings'] }} {{ Str::plural('listing', $row['listings']) }}</p>
                        </div>
                    @endforeach
                    @if ($addable !== [])
                        <form wire:submit="addCategory" class="d-flex gap-2 mt-2" novalidate>
                            <select class="form-select form-select-sm @error('addCategoryId') is-invalid @enderror" wire:model="addCategoryId" data-add-category>
                                <option value="">Add a category…</option>
                                @foreach ($addable as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm">Add</button>
                        </form>
                        @error('addCategoryId') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    @endif
                </div>
            </div>

            @if ($type === \App\Enums\BusinessType::Food)
                {{-- Requirements 5.6–5.9: optional FSSAI details, reviewed by ZooneOne. --}}
                <div class="card" data-fssai>
                    <div class="card-header"><h5 class="mb-0">FSSAI licence (optional)</h5></div>
                    <div class="card-body">
                        <p class="mb-2">Number: <strong>{{ $store->fssai ?: 'not given' }}</strong>
                            @if ($fssaiDoc)
                                · Document: <span class="badge badge-light-{{ $fssaiDoc->verified_at ? 'success' : ($fssaiDoc->rejected_at ? 'danger' : 'warning') }}" data-fssai-status>{{ $fssaiDoc->verified_at ? 'Verified' : ($fssaiDoc->rejected_at ? 'Rejected' : 'Under review') }}</span>
                            @endif
                        </p>
                        @if ($fssaiDoc?->rejected_at)
                            <p class="text-danger f-12">Reason: {{ $fssaiDoc->rejection_reason }}</p>
                        @endif
                        <form wire:submit="submitFssai" novalidate>
                            <div class="row g-2">
                                <div class="col-md-6"><input type="text" class="form-control form-control-sm @error('fssaiNumber') is-invalid @enderror" placeholder="14-digit FSSAI number" wire:model="fssaiNumber" id="fssaiNumber"></div>
                                <div class="col-md-6"><input type="file" class="form-control form-control-sm @error('fssaiFile') is-invalid @enderror" wire:model="fssaiFile" id="fssaiFile" accept=".pdf,.jpg,.jpeg,.png">
                                    <small class="form-text f-light d-block">{{ \App\Pictures\DocumentStore::HINT }}</small></div>
                            </div>
                            @error('fssaiNumber') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            @error('fssaiFile') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            @include('crud.clear-failed-upload', ['model' => 'fssaiFile'])
                            <button type="submit" class="btn btn-primary btn-sm mt-2">Send FSSAI details</button>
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
                        <span>Required listings: <b>{{ $required }}</b></span>
                        <span>Current listings: <b>{{ $listings }}</b></span>
                        <span>Remaining: <b>{{ $remaining }}</b></span>
                    </div>
                    <div class="progress mb-3" style="height:8px" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Listings towards the minimum">
                        <div class="progress-bar {{ $ready ? 'bg-success' : 'bg-warning' }}" style="width: {{ $percent }}%"></div>
                    </div>

                    <div class="alert alert-light-{{ $ready ? 'success' : 'info' }} d-flex gap-2 align-items-start" role="status" data-listing-message>
                        <i class="fa-solid fa-circle-info mt-1" aria-hidden="true"></i>
                        <span>
                            @if ($ready)
                                Your store meets the minimum listing requirements and is ready to publish.
                            @else
                                Add {{ $remaining }} more {{ $remaining === 1 ? \Illuminate\Support\Str::singular($noun) : $noun }} to unlock publishing and make your store available to customers.
                            @endif
                        </span>
                    </div>

                    @unless ($ready)
                        <button type="button" class="btn btn-outline-primary btn-sm mb-3" wire:click="openStore({{ $store->id }}, 'add-listing')">
                            <i class="fa-solid fa-plus me-1"></i> Add {{ ['food items' => 'Food Item', 'services' => 'Service'][$noun] ?? 'Product' }}
                        </button>
                    @endunless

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
                            wire:confirm="Unpublish this store? Customers will no longer see it or its listings. Orders and history are kept.">Unpublish Store</button>
                    @else
                        <button type="button" class="btn btn-success w-100" wire:click="publish" @disabled(! $ready)>Publish Store</button>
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
