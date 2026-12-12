{{ $row->account?->stores->pluck('store_name')->implode(', ') ?: '—' }}
