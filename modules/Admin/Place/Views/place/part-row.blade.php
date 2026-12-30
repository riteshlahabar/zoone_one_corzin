{{-- The heading of one row of a list (PartRows): its label is the row's number.
     The field's key is "<list>.<row key>.row". --}}
@php([$list, $rowKey] = explode('.', $field->key))
<div class="border-top pt-2 w-100">
    <button type="button" class="btn btn-link btn-sm p-0 f-12 text-danger"
        wire:click="removePartRow({{ \Illuminate\Support\Js::from($list) }}, {{ \Illuminate\Support\Js::from($rowKey) }})">Remove this {{ $this->partNoun($list) }}</button>
</div>
