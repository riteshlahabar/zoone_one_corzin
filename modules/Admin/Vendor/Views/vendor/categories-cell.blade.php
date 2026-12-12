{{ $row->stores->map(fn ($s) => $s->category?->name)->filter()->unique()->implode(', ') ?: '—' }}
