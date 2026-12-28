{{-- Every message, with its on/off switch and text. One edited at a time. --}}
<div class="card">
    <div class="card-header pb-0">
        <h5 class="mb-1">Messages</h5>
        <p class="f-light f-12 mb-0">
            Sent only about the person's own order or booking. Words in {braces} are filled in for each message.
        </p>
    </div>

    <div class="card-body">
        @if ($saved !== '')
            <div class="alert alert-light-success py-2" role="status">{{ $saved }}</div>
        @endif

        @foreach (['customer' => 'To customers', 'seller' => 'To sellers'] as $audience => $heading)
            <h6 class="mt-2 mb-2">{{ $heading }}</h6>
            <div class="table-responsive wa-scroll mb-3">
                <table class="table table-bordered align-middle mb-0 wa-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" style="width: 22%">Message</th>
                            <th scope="col">Text</th>
                            <th scope="col" style="width: 1%">On</th>
                            <th scope="col" style="width: 1%">Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($messages[$audience] ?? [] as $row)
                            @php($type = $row['type'])
                            <tr wire:key="wa-msg-{{ $type->value }}">
                                <td>
                                    <b>{{ $type->label() }}</b>
                                    @if ($row['custom'])
                                        <div><span class="badge badge-light-info">Edited</span></div>
                                    @endif
                                </td>
                                <td>
                                    <div class="wa-text f-14 {{ $row['enabled'] ? '' : 'text-muted' }}">{{ $row['text'] }}</div>
                                </td>
                                <td>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                            id="waOn{{ $loop->parent->index }}{{ $loop->index }}"
                                            aria-label="Send {{ $type->label() }}"
                                            @checked($row['enabled']) wire:click="toggle('{{ $type->value }}')">
                                    </div>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-outline-primary btn-xs"
                                        wire:click="edit('{{ $type->value }}')" aria-label="Edit {{ $type->label() }}"
                                        @disabled($editing === $type->value)>
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                </td>
                            </tr>
                            @if ($editing === $type->value)
                                <tr wire:key="wa-edit-{{ $type->value }}">
                                    <td colspan="4">@include('admin::whatsapp.message-editor')</td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
</div>
