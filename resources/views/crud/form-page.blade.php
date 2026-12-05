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
                            <div class="alert alert-danger dark" role="alert">
                                <p class="mb-0">
                                    {{ $errors->count() }}
                                    {{ Str::plural('field', $errors->count()) }}
                                    {{ $errors->count() === 1 ? 'needs' : 'need' }} attention. See the messages below.
                                </p>
                            </div>
                        @endif

                        @foreach ($config->sections as $section)
                            @if ($section['title'])
                                <h6 class="mt-2 mb-3 f-w-600">{{ $section['title'] }}</h6>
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
        </div>
    </div>
</div>
