{{-- Registered → Documents → Admin review → Approved, from ApprovalSteps.
     Four columns on desktop, two on a phone. Expects: $steps. --}}
@php
    use Modules\Seller\Auth\Livewire\ApprovalSteps;

    $look = [
        ApprovalSteps::DONE => ['bg-success text-white', '✓', 'text-success'],
        ApprovalSteps::CURRENT => ['bg-primary text-white', null, 'text-primary'],
        ApprovalSteps::BLOCKED => ['bg-danger text-white', '!', 'text-danger'],
        ApprovalSteps::TODO => ['bg-light text-muted border', null, 'text-muted'],
    ];
@endphp

<div class="card" data-approval-steps>
    <div class="card-body">
        <div class="row g-3 text-center">
            @foreach ($steps as $i => $step)
                @php
                    [$circle, $mark, $text] = $look[$step['state']];
                @endphp
                <div class="col-6 col-md-3" data-step="{{ $step['state'] }}"
                    @if ($step['state'] === ApprovalSteps::CURRENT) aria-current="step" @endif>
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold {{ $circle }}"
                        style="width:40px;height:40px">{{ $mark ?? $i + 1 }}</span>
                    <h6 class="mt-2 mb-1 {{ $text }}">{{ $step['label'] }}</h6>
                    <span class="f-12 f-light d-block">{{ $step['hint'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
