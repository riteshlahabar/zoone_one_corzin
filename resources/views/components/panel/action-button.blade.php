{{-- A worded action beside a record: the same icon, colour and size for the same
     action on every panel screen (.btn-action in zooneone-panel.css).

     kind: view|edit|delete|add. subject: what it acts on, for screen readers.
     href makes it a link. loading: the Livewire call it waits for; the icon turns
     into a spinner and the button is disabled meanwhile. --}}
@props(['kind', 'subject', 'href' => null, 'loading' => null])
@php
    [$word, $icon, $style] = match ($kind) {
        'view' => ['View', 'fa-eye', 'btn-outline-info'],
        'edit' => ['Edit', 'fa-pen-to-square', 'btn-outline-primary'],
        'delete' => ['Delete', 'fa-trash-can', 'btn-outline-danger'],
        'add' => ['Add', 'fa-plus', 'btn-primary'],
    };
    $tag = $href ? 'a' : 'button';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @else type="button" @endif
    {{ $attributes->class(['btn', 'btn-action', $style]) }} aria-label="{{ $word }} {{ $subject }}"
    @if ($loading) wire:loading.attr="disabled" wire:target="{{ $loading }}" @endif>
    <i class="fa-solid {{ $icon }}" aria-hidden="true" @if ($loading) wire:loading.remove wire:target="{{ $loading }}" @endif></i>
    @if ($loading)
        <span class="spinner-border" aria-hidden="true" wire:loading wire:target="{{ $loading }}"></span>
    @endif
    {{ $word }}
</{{ $tag }}>
