{{-- Marks a store whose seller asked to publish it and waits for ZooneOne. Expects: $row --}}
@if ($row->awaitsPublishApproval())
    <span class="badge badge-light-{{ $row->publishState()->colour() }}" data-publish-waiting>{{ $row->publishState()->label() }}</span>
@endif
