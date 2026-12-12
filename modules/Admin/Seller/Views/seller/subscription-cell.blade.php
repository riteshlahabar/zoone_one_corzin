@if ((int) $row->running_subscriptions_count > 0)
    <span class="badge badge-light-success">Running</span>
@else
    <span class="badge badge-light-secondary">None</span>
@endif
