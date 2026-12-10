<div class="container-fluid">
    @if ($seller === null)
        <div class="row">
            <div class="col-12">
                <div class="alert alert-warning">
                    <strong>No store is attached to this account yet.</strong>
                    <p class="mb-0">Contact {{ config('app.name') }} support so your store can be created.</p>
                </div>
            </div>
        </div>
    @else
        @include('seller-auth::partials.approval-steps', ['steps' => $steps])

        <div class="row">
            <div class="col-xl-7">
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="mb-0">{{ $seller->store_name }}</h5>
                        <span class="badge badge-light-{{ $seller->status->colour() }}" data-status-badge>
                            {{ $seller->status->label() }}
                        </span>
                    </div>
                    <div class="card-body">
                        {{-- One line per status, defined on the enum: a new status
                             must not fall through to the suspension wording. --}}
                        @if ($seller->status->canTrade() && ! $canTrade)
                            <p>Your store is approved, but KYC is compulsory: it starts selling as soon as all required papers below are verified.</p>
                        @else
                            <p>{{ $seller->status->sellerNotice() }}</p>
                        @endif

                        @if (filled($seller->status_reason))
                            <div class="alert alert-light-{{ $seller->status->colour() }} mt-3">
                                <strong>Reason given</strong>
                                <p class="mb-0">{{ $seller->status_reason }}</p>
                            </div>
                        @endif

                        <ul class="list-group list-group-flush mt-3">
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="f-light">Applied on</span>
                                <span>{{ \App\Support\IstDate::date($seller->created_at) }}</span>
                            </li>
                            @if ($seller->status_changed_at !== null)
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="f-light">Last decision</span>
                                    <span>{{ \App\Support\IstDate::dateTime($seller->status_changed_at) }}</span>
                                </li>
                            @endif
                        </ul>

                        <div class="d-flex flex-wrap gap-2 mt-4" data-next-actions>
                            {{-- Once every paper is verified there is nothing left to upload. --}}
                            @if (collect($requirements)->contains(fn ($row) => $row['state'] !== \Modules\Seller\Account\KycPaperState::Verified))
                                <a class="btn btn-primary" href="{{ route('seller.kyc') }}">Upload KYC documents</a>
                            @endif
                            <a class="btn btn-outline-primary" href="{{ route('seller.account') }}">Store profile</a>
                            <form method="POST" action="{{ route('seller.logout') }}" class="ms-sm-auto">
                                @csrf
                                <button type="submit" class="btn btn-light">Log out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                @include('seller-account::partials.kyc-requirement', [
                    'requirements' => $requirements,
                    'canTrade' => $canTrade,
                    'showUploadLink' => true,
                ])

                <div class="card">
                    <div class="card-header">
                        <h5>Uploaded files</h5>
                    </div>
                    <div class="card-body">
                        @forelse ($documents as $document)
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <div>
                                    <span class="d-block">{{ $document->original_name }}</span>
                                    <span class="f-12 f-light">
                                        {{ $document->type->label() }} · {{ $document->sizeForHumans() }}
                                    </span>
                                </div>
                                <span class="badge badge-light-{{ $document->isVerified() ? 'success' : 'warning' }}">
                                    {{ $document->isVerified() ? 'Verified' : 'Awaiting check' }}
                                </span>
                            </div>
                        @empty
                            <p class="mb-0 f-light">No documents uploaded yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
