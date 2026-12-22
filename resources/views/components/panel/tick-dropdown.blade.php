{{-- A dropdown of tick boxes with a search box and an "All" tick at the top,
     for picking several (Delivery Areas: states, cities, pincodes).

     Every option is a checkbox on wire:model.live="model". With several groups,
     each has its own "All of …" tick on wire:model.live="groupModel". The top
     "All" calls allAction. menu: groups (key, label, options value => text,
     all), total, allTicked, summary — built by the Livewire component.
     Alpine only opens the panel and hides what does not match the search. --}}
@props(['id', 'noun', 'model', 'menu', 'allAction', 'groupModel' => null, 'disabled' => false, 'invalid' => false, 'none' => null])
@php($grouped = count($menu['groups']) > 1)
<div class="zo-tick"
    x-data="{
        open: false,
        q: '',
        shows(text) { const q = this.q.trim().toLowerCase(); return q === '' || text.toLowerCase().includes(q); },
        any(root) { return Array.from(root.querySelectorAll('[data-label]')).some((row) => this.shows(row.dataset.label)); },
        toggle() { this.open = ! this.open; if (this.open) { this.q = ''; this.$nextTick(() => setTimeout(() => this.$refs.search.focus({ preventScroll: true }))); } },
    }"
    x-on:click.outside="open = false"
    x-on:focusout="if ($event.relatedTarget && ! $el.contains($event.relatedTarget)) open = false"
    x-on:keydown.escape.prevent.stop="open = false; $refs.toggle.focus()">
    <button type="button" id="{{ $id }}" x-ref="toggle" data-select-toggle @class(['form-select', 'is-invalid' => $invalid])
        aria-haspopup="true" aria-controls="{{ $id }}-panel" x-bind:aria-expanded="open" title="{{ $menu['summary'] }}"
        @disabled($disabled || $menu['groups'] === []) x-on:click="toggle()">
        <span data-select-value>{{ $menu['summary'] }}</span>
    </button>
    <div class="zo-tick-panel" id="{{ $id }}-panel" x-show="open" x-cloak>
        <div class="zo-search-box">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="text" x-ref="search" x-model="q" placeholder="Search {{ $noun }}…" aria-label="Search {{ $noun }}"
                autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search" x-on:keydown.enter.prevent>
            <button type="button" aria-label="Clear search" title="Clear search" x-show="q !== ''" x-on:click="q = ''; $refs.search.focus()">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="zo-tick-list" x-ref="list" role="group" aria-label="{{ ucfirst($noun) }}">
            <label class="zo-tick-row zo-tick-all" wire:key="{{ $id }}-all-{{ $menu['allTicked'] ? 'on' : 'off' }}">
                <input type="checkbox" class="form-check-input" @checked($menu['allTicked']) wire:click="{{ $allAction }}">
                <span>All ({{ $menu['total'] }})</span>
            </label>
            @foreach ($menu['groups'] as $group)
                <div wire:key="{{ $id }}-group-{{ md5($group['key']) }}" x-show="any($el)">
                    @if ($grouped)
                        <label class="zo-tick-row zo-tick-group">
                            <input type="checkbox" class="form-check-input" wire:model.live="{{ $groupModel }}" value="{{ $group['key'] }}">
                            <span>All of {{ $group['label'] }}</span>
                        </label>
                    @endif
                    @foreach ($group['options'] as $value => $text)
                        <label class="zo-tick-row" wire:key="{{ $id }}-{{ md5((string) $value) }}" data-label="{{ $text }}" x-show="shows($el.dataset.label)">
                            <input type="checkbox" class="form-check-input" wire:model.live="{{ $model }}" value="{{ $value }}">
                            <span>{{ $text }}</span>
                        </label>
                    @endforeach
                </div>
            @endforeach
        </div>
        <p class="zo-search-none" x-show="q.trim() !== '' && ! any($refs.list)">{{ $none ?? 'No '.$noun.' found' }}</p>
    </div>
</div>
