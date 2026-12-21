{{-- Old and new side by side (ChangeComparison rows). Expects: $rows --}}
<div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light">
            <tr><th scope="col" style="width:20%">Field</th><th scope="col" style="width:40%">Now</th><th scope="col" style="width:40%">New</th></tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="f-w-600">{{ $row['label'] }}</td>
                    @foreach (['old', 'new'] as $side)
                        <td class="text-break" @if ($side === 'new') style="box-shadow: inset 3px 0 0 #2e7d32" @endif>
                            @if ($row[$side] === '')
                                <span class="f-light">Empty</span>
                            @elseif ($row['html'])
                                {!! $row[$side] !!}
                            @else
                                <span style="white-space: pre-line">{{ $row[$side] }}</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
