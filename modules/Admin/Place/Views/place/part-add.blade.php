{{-- "Add product" below the rows of a list (PartRows). The field's key is the list. --}}
<button type="button" class="btn btn-outline-primary btn-sm" wire:click="addPartRow({{ \Illuminate\Support\Js::from($field->key) }})"
    wire:loading.attr="disabled" @disabled($this->partIsFull($field->key))>
    <i class="fa-solid fa-plus" aria-hidden="true"></i> Add {{ $this->partNoun($field->key) }}</button>
