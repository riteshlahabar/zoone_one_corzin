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
        <div class="row">
            <div class="col-xl-7">
                <div class="card">
                    <div class="card-header">
                        <h5>{{ $seller->store_name }}</h5>
                        <span class="badge badge-light-{{ $seller->status->colour() }}">
                            {{ $seller->status->label() }}
                        </span>
                    </div>
                    <div class="card-body">
                        @if ($seller->status->value === 'pending')
                            <p>Your store is waiting for review. Upload every KYC document below and an administrator
                                will approve your store.</p>
                        @elseif ($seller->status->value === 'rejected')
                            <p>Your application was not approved. Correct the points below and your store will be
                                reviewed again.</p>
                        @else
                            <p>Your store is suspended and cannot trade. Contact support once the reason below is
                                resolved.</p>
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
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="card">
                    <div class="card-header">
                        <h5>KYC documents</h5>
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
