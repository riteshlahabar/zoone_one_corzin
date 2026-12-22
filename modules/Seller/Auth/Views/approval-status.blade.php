{{-- Account status (requirement 3): the seller account's common KYC, its message and next step. --}}
@php($tone = ['approved' => 'success', 'under_review' => 'info', 'rejected' => 'danger', 'suspended' => 'danger'][$state] ?? 'warning')
<div class="container-fluid">
    @include('seller-auth::partials.approval-steps', ['steps' => $steps])

    <div class="row">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ $account->owner->name }}</h5>
                    <span class="badge badge-light-{{ $tone }}" data-status-badge>{{ $account->status->label() }}</span>
                </div>
                <div class="card-body">
                    <div class="alert alert-light-{{ $tone }} d-flex gap-2 align-items-start" role="status" data-kyc-message>
                        <i class="fa-solid fa-circle-info mt-1" aria-hidden="true"></i>
                        <span>{{ $message }}</span>
                    </div>

                    @if (filled($account->status_reason))
                        <div class="alert alert-light-{{ $tone }} mt-3">
                            <strong>Reason given</strong>
                            <p class="mb-0">{{ $account->status_reason }}</p>
                        </div>
                    @endif

                    <ul class="list-group list-group-flush mt-3">
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="f-light">Registered on</span>
                            <span>{{ \App\Support\IstDate::date($account->created_at) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="f-light">Stores</span>
                            <span>{{ $storeCount }}</span>
                        </li>
                    </ul>

                    <div class="d-flex flex-wrap gap-2 mt-4" data-next-actions>
                        @if ($action)
                            <a class="btn btn-primary" href="{{ route($action[1]) }}">{{ $action[0] }}</a>
                        @endif
                        @if ($storeCount > 0)
                            <a class="btn btn-outline-primary" href="{{ route('seller.stores.index') }}">All stores</a>
                        @endif
                        <a class="btn btn-outline-primary" href="{{ route('seller.account') }}">Change password</a>
                        <form method="POST" action="{{ route('seller.logout') }}" class="ms-sm-auto">
                            @csrf
                            <button type="submit" class="btn btn-light">Log out</button>
                        </form>
                    </div>
                </div>
            </div>

            @if ($editsDetails)
                <livewire:seller.account.own-details />
            @endif
        </div>

        <div class="col-xl-5">
            @include('seller-account::partials.kyc-requirement', [
                'requirements' => $requirements,
                'canTrade' => $state === 'approved',
                'rechecking' => $state === 'recheck',
                'showUploadLink' => $state !== 'approved',
            ])

            <div class="card">
                <div class="card-header"><h5>Uploaded files</h5></div>
                <div class="card-body">
                    @forelse ($documents as $document)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <div>
                                <span class="d-block">{{ $document->original_name }}</span>
                                <span class="f-12 f-light">{{ $document->type->label() }} · {{ $document->sizeForHumans() }}</span>
                            </div>
                            <span class="badge badge-light-{{ $document->isVerified() ? 'success' : ($document->isRejected() ? 'danger' : 'warning') }}">
                                {{ $document->isVerified() ? 'Verified' : ($document->isRejected() ? 'Rejected' : 'Awaiting check') }}
                            </span>
                        </div>
                    @empty
                        <p class="mb-0 f-light">No documents uploaded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
