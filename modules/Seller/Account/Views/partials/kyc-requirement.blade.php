{{-- KYC is compulsory: the three required papers and where each stands.
     Shared by the KYC screen and the approval-status page, so both tell the
     seller the same thing KycRequirement tells ApproveSellerAction.

     Expects: $requirements (KycChecklist::requiredStates), $canTrade (bool),
              $showUploadLink (bool, default false), $rechecking (bool, default false:
              the page already says the stores are hidden meanwhile). --}}
@php
    use Modules\Seller\Account\KycPaperState;

    $kycComplete = collect($requirements)->every(fn ($row) => $row['state'] === KycPaperState::Verified);
    $paperNames = collect($requirements)->map(fn ($row) => $row['type']->label())->join(', ', ' and ');
@endphp

<div class="card" data-kyc-requirement>
    <div class="card-header pb-0">
        <h5 class="mb-1">KYC is compulsory</h5>
        <p class="f-light mb-0">
            {{ $paperNames }} must be uploaded <strong>and verified by {{ \App\Support\BusinessName::current() }}</strong>.
        </p>
    </div>
    <div class="card-body">
        @if ($kycComplete)
            <div class="alert alert-light-success mb-3" role="status">
                <strong>All required papers are verified.</strong>
                @unless ($canTrade)
                    <p class="mb-0">Your KYC is complete. Your store is waiting on the final review.</p>
                @endunless
            </div>
        @elseif (! $canTrade && ! ($rechecking ?? false))
            <div class="alert alert-light-warning mb-3" role="alert">
                <strong>Your store cannot start selling yet.</strong>
                <p class="mb-0">
                    It can start selling once all {{ count($requirements) }} papers below are uploaded and verified.
                </p>
            </div>
        @endif

        <ul class="list-group list-group-flush">
            @foreach ($requirements as $row)
                <li class="list-group-item d-flex justify-content-between align-items-center px-0"
                    wire:key="kyc-req-{{ $row['type']->value }}">
                    <span>
                        {{ $row['type']->label() }}
                        <span class="text-danger" aria-hidden="true">*</span>
                    </span>
                    <span class="badge badge-light-{{ $row['state']->colour() }}">{{ $row['state']->label() }}</span>
                </li>
            @endforeach
        </ul>

        @if (($showUploadLink ?? false) && collect($requirements)->contains(fn ($row) => $row['state'] === KycPaperState::Missing))
            <a class="btn btn-primary mt-3" href="{{ route('seller.kyc') }}" wire:navigate>Upload KYC documents</a>
        @endif
    </div>
</div>
