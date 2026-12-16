{{-- Rendered by every ResourceForm subclass. --}}
<div class="container-fluid">
    <div class="row">
        <div class="col-sm-12">
            <form wire:submit="submit" novalidate>
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="mb-0">{{ $config->title }}</h4>
                        @if ($config->subtitle)
                            <p class="f-light mb-0">{{ $config->subtitle }}</p>
                        @endif
                    </div>

                    <div class="card-body">
                        @if ($errors->any())
                            {{-- Fields, not messages: one field can break several rules. --}}
                            @php($invalidFields = count($errors->keys()))
                            <div class="alert alert-danger dark" role="alert">
                                <p class="mb-0">
                                    {{ $invalidFields }}
                                    {{ Str::plural('field', $invalidFields) }}
                                    {{ $invalidFields === 1 ? 'needs' : 'need' }} attention. See the messages below.
                                </p>
                            </div>
                        @endif

                        @foreach ($config->sections as $section)
                            @if ($section['title'])
                                <div class="crud-section-head @unless ($loop->first) crud-section-divided @endunless">
                                    @if ($section['icon'])
                                        <span class="crud-section-icon"><i class="{{ $section['icon'] }}"></i></span>
                                    @endif
                                    <div>
                                        <h6 class="mb-0 f-w-600">{{ $section['title'] }}</h6>
                                        @if ($section['description'])
                                            <p class="f-light f-12 mb-0">{{ $section['description'] }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="row g-3 mb-4">
                                @foreach ($section['fields'] as $field)
                                    @include('crud.form-field', ['field' => $field])
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    <div class="card-footer d-flex gap-2">
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="submit">{{ $config->submitLabel }}</span>
                            <span wire:loading wire:target="submit">Saving…</span>
                        </button>

                        @if ($config->cancelRoute)
                            <a href="{{ route($config->cancelRoute, $config->cancelParams) }}" class="btn btn-light" wire:navigate>Cancel</a>
                        @endif
                    </div>
                </div>
            </form>

            @if ($config->after)
                @include($config->after['view'], $config->after['data'])
            @endif
        </div>
    </div>
</div>
