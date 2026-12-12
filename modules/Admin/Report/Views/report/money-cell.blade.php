{{-- A rupee amount from a computed DECIMAL column of a report row. --}}
{{ \App\Support\Money::fromDecimal((string) ($row->{$column->key} ?? '0'))->format() }}
