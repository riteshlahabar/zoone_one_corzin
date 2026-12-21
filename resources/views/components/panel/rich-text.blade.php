{{-- A text box with a small formatting toolbar: bold, italic, underline, heading, lists.

     The real textarea stays in the page and stays the field: wire:model, the id
     and the error class are on it, and Livewire redraws it as usual.
     zooneone-rich-text.js hides it and writes the editor's HTML back to it.
     Without the script the plain textarea is shown.

     value: what the editor opens with. It is browser HTML when it comes back, so
     the screen's save must clean it (App\Support\HtmlSanitizer).
     wire:model and any other attribute land on the textarea. --}}
@props([
    'id', 'label', 'value' => '', 'rows' => 6, 'placeholder' => null,
    'required' => false, 'invalid' => false, 'disabled' => false,
])
<zo-rich-text wire:key="rich-text-{{ $id }}">
    <div wire:ignore data-rich-ui>
        <div class="zo-rich-bar" role="group" aria-label="Formatting for {{ $label }}">
            @foreach ([
                'bold' => ['Bold', 'fa-bold'],
                'italic' => ['Italic', 'fa-italic'],
                'underline' => ['Underline', 'fa-underline'],
                'heading' => ['Heading', 'fa-heading'],
                'insertUnorderedList' => ['Bullet list', 'fa-list-ul'],
                'insertOrderedList' => ['Numbered list', 'fa-list-ol'],
            ] as $command => [$name, $icon])
                <button type="button" class="zo-rich-btn" data-rich-command="{{ $command }}" aria-pressed="false"
                    aria-label="{{ $name }}" title="{{ $name }}" @disabled($disabled)>
                    <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                </button>
            @endforeach
        </div>
        <div class="form-control zo-rich-editor" data-rich-editor contenteditable="{{ $disabled ? 'false' : 'true' }}"
            role="textbox" aria-multiline="true" aria-label="{{ $label }}{{ $required ? ', required' : '' }}"
            aria-describedby="{{ $id }}-error" data-placeholder="{{ $placeholder }}" style="min-height: {{ $rows * 24 }}px"></div>
    </div>
    <textarea id="{{ $id }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}" @disabled($disabled)
        {{ $attributes->class(['form-control', 'is-invalid' => $invalid]) }}>{{ $value }}</textarea>
</zo-rich-text>
