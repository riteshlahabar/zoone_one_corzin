{{-- How far the required papers are, above the list. Expects: $requirements
     (KycChecklist::requiredStates), the rule that also decides approval. --}}
@php
    $states = collect($requirements)->countBy(fn ($row) => $row['state']->value);
    $verified = $states->get('verified', 0);
    $required = count($requirements);
@endphp
<div class="docsummary" data-kyc-summary>
    <div class="docsummary-count">
        <strong>{{ $verified }} of {{ $required }} required documents verified</strong>
        <div class="progress" role="progressbar" aria-label="Required documents verified"
            aria-valuenow="{{ $verified }}" aria-valuemin="0" aria-valuemax="{{ $required }}">
            <div class="progress-bar" style="width: {{ $required > 0 ? (int) floor($verified * 100 / $required) : 100 }}%"></div>
        </div>
    </div>
    <div class="docsummary-states">
        @foreach (['awaiting' => ['warning', 'awaiting check'], 'rejected' => ['danger', 'rejected'], 'missing' => ['secondary', 'not uploaded']] as $state => [$tone, $words])
            @if ($states->get($state, 0) > 0)
                <span class="badge badge-light-{{ $tone }}">{{ $states->get($state) }} {{ $words }}</span>
            @endif
        @endforeach
    </div>
</div>
