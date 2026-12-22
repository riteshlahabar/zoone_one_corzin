{{-- The outbox, newest first. Numbers are partly hidden; login codes are never here. --}}
<div class="card">
    <div class="card-header pb-0 d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h5 class="mb-1">Log</h5>
            <p class="f-light f-12 mb-0">Messages are sent every minute, a few at a time, with a pause between them.</p>
        </div>
        <div>
            <label class="form-label f-12 mb-1" for="waLogStatus">Status</label>
            <select id="waLogStatus" class="form-select form-select-sm" wire:model.live="status">
                <option value="">All</option>
                @foreach ($statuses as $value)
                    <option value="{{ $value }}">{{ ucfirst($value) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="card-body">
        @if ($notice !== '')
            <div class="alert alert-light-info py-2" role="status">{{ $notice }}</div>
        @endif

        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-2 wa-table">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Time</th>
                        <th scope="col">To</th>
                        <th scope="col">Message</th>
                        <th scope="col">Status</th>
                        <th scope="col">Error</th>
                        <th scope="col" style="width: 1%"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr wire:key="wa-log-{{ $row->id }}">
                            <td class="text-nowrap">
                                {{ \App\Support\IstDate::dateTime($row->sent_at ?? $row->queued_at) }}
                            </td>
                            <td class="text-nowrap">
                                {{ $row->maskedPhone() }}
                                <div class="f-light f-12">{{ ucfirst($row->audience) }}</div>
                            </td>
                            <td>
                                {{ $row->typeLabel() }}
                                @if ($row->reference)
                                    <div class="f-light f-12">{{ $row->reference }}</div>
                                @endif
                            </td>
                            <td><span class="badge badge-light-{{ $row->statusColour() }}">{{ ucfirst($row->status) }}</span></td>
                            <td class="f-12">{{ $row->error ?? '' }}</td>
                            <td>
                                @if ($row->canBeResent())
                                    <button type="button" class="btn btn-outline-primary btn-xs text-nowrap"
                                        wire:click="resend({{ $row->id }})">Send again</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center f-light py-4">No messages yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $rows->links() }}
    </div>
</div>
