{{-- Rendered by every DataTable subclass. Screens supply a TableConfig, not markup. --}}
{{-- A ->poll() table refreshes itself: no websocket, which shared hosting cannot hold open. --}}
<div class="container-fluid" @if ($config->poll) wire:poll.{{ $config->poll }} @endif>
    <div class="row">
        <div class="col-sm-12">
            @if ($notice)
                <div class="alert alert-{{ $notice['variant'] }} dark alert-dismissible fade show" role="alert"
                    wire:key="table-notice-{{ md5($notice['text']) }}">
                    <p class="mb-0">{{ $notice['text'] }}</p>
                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h4 class="mb-0">{{ $config->title }}</h4>
                        <p class="f-light mb-0">{{ $rows->total() }}
                            {{ Str::plural('record', $rows->total()) }}</p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        @if ($config->exportName !== null)
                            <div class="btn-group">
                                <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fa-solid fa-download" aria-hidden="true"></i> Export
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @foreach (\App\Livewire\Crud\ExportHandler::FORMATS as $format)
                                        <li>
                                            <button type="button" class="dropdown-item"
                                                wire:click="export('{{ $format }}')"
                                                wire:loading.attr="disabled">
                                                {{ strtoupper($format) }}
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($config->toolbarView !== null)
                            @include($config->toolbarView, ['config' => $config])
                        @endif

                        @if ($config->importable)
                            <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="openImport">
                                <i class="fa-solid fa-upload" aria-hidden="true"></i> {{ $config->importLabel ?? 'Import' }}
                            </button>

                            @if ($config->hasImportSample())
                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                    wire:click="downloadImportSample" data-import-sample>
                                    <i class="fa-solid fa-file-lines" aria-hidden="true"></i> Download sample
                                </button>
                            @endif
                        @endif

                        @if ($config->createRoute !== null)
                            <a href="{{ route($config->createRoute) }}" class="btn btn-primary btn-sm" wire:navigate>
                                <i class="fa-solid fa-plus" aria-hidden="true"></i> {{ $config->createLabel }}
                            </a>
                        @endif
                    </div>
                </div>

                <div class="card-body">
                    @include('crud.filters', ['config' => $config])

                    @if ($config->bulkActions !== [])
                        @include('crud.bulk-bar', ['config' => $config])
                    @endif

                    @include('crud.table', ['config' => $config, 'rows' => $rows])

                    @include('crud.pagination', ['rows' => $rows])
                </div>
            </div>
        </div>
    </div>

    @include('crud.confirm-modal')

    @if ($config->importable && ($showImport ?? false))
        @include('crud.import-modal', ['config' => $config])
    @endif
</div>
