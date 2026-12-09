@if ($plans->isNotEmpty())
    <div class="card mt-2">
        <div class="card-header pb-0"><h5 class="mb-0 zo-panel-title">Revenue by plan</h5></div>
        <div class="card-body">
            <div class="row g-3">
                @foreach ($plans as $plan)
                    @php $share = $total > 0 ? round($plan->revenue * 100 / $total) : 0; @endphp
                    <div class="col-xl-4 col-md-6">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="f-w-600">{{ $plan->plan_name }}</span>
                            <span>{{ \App\Support\Money::fromPaise((int) $plan->revenue)->format() }}</span>
                        </div>
                        <div class="zo-meter"><span style="width: {{ (int) $share }}%"></span></div>
                        <p class="f-12 f-light mb-0 mt-1">{{ (int) $plan->sold }} sold · {{ (int) $share }}% of revenue</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
