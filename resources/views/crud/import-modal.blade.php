{{-- Import panel, shown by WithCrudImport. Nothing is written unless every row
     passes, so the user always gets the whole file or none of it; on a
     WithRowByRowImport screen the good rows are saved and the rest go into an
     error file ($importErrorFile). --}}
<div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,.5)" role="dialog"
    x-data x-on:import-refused.window="$el.querySelector('[data-import-failure]')?.scrollIntoView({ behavior: 'smooth', block: 'center' })">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ $config->importLabel ?? 'Import '.\App\Support\FieldLabel::midSentence($config->title) }}</h5>
                <button type="button" class="btn-close" wire:click="closeImport" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                @if ($importFailure)
                    <div class="alert alert-danger dark" role="alert" data-import-failure>
                        <p class="mb-0">{{ $importFailure }}</p>
                    </div>
                @endif

                <p class="f-light">
                    Upload a CSV, XLSX or XLS file with these columns, in any order:
                </p>
                <p class="mb-3">
                    @foreach ($config->importColumns as $column)
                        <span class="badge badge-light-primary me-1 mb-1">{{ \App\Support\FieldLabel::for($column) }}</span>
                    @endforeach
                </p>

                <div class="mb-3">
                    <label class="form-label" for="import-file">
                        File <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input id="import-file" type="file" class="form-control @error('importFile') is-invalid @enderror"
                        wire:model="importFile" accept=".csv,.xlsx,.xls">
                    @error('importFile')
                        <div class="d-block invalid-feedback">{{ $message }}</div>
                    @enderror
                    @include('crud.clear-failed-upload', ['model' => 'importFile'])
                    <div wire:loading wire:target="importFile" class="form-text">Reading the file…</div>
                </div>

                @if ($config->hasImportSample())
                    <div class="mb-3">
                        <button type="button" class="btn btn-outline-primary btn-sm" wire:click="downloadImportSample"
                            wire:loading.attr="disabled" wire:target="downloadImportSample" data-import-window-sample>
                            <i class="fa-solid fa-download" aria-hidden="true"></i> Download sample Excel
                        </button>
                        <div class="form-text">Fill in this file with your own rows, then choose it above.</div>
                    </div>
                @endif

                @if ($importSummary)
                    @php($errorFile = ($importErrorFile ?? null) !== null)
                    <div class="alert alert-warning dark" role="alert">
                        <p class="mb-2">{{ $importSummary }}</p>
                        @if ($errorFile)
                            <p class="mb-2">Download the error file, fix the rows it lists and upload it again.</p>
                        @endif
                        <button type="button" class="btn btn-sm btn-warning" wire:click="downloadImportErrors">
                            {{ $errorFile ? 'Download error file' : 'Download failed rows' }}
                        </button>
                    </div>

                    <div class="table-responsive" style="max-height: 240px">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Row</th>
                                    <th>Field</th>
                                    <th>Why it failed</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (array_slice($importErrors, 0, 50) as $error)
                                    <tr>
                                        <td>{{ $error['line'] }}</td>
                                        <td>{{ \App\Support\FieldLabel::for($error['field']) }}</td>
                                        <td>{{ $error['message'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" wire:click="closeImport">Cancel</button>
                <button type="button" class="btn btn-primary" wire:click="import"
                    wire:loading.attr="disabled" wire:target="import,importFile">
                    <span wire:loading.remove wire:target="import">Import</span>
                    <span wire:loading wire:target="import">Importing…</span>
                </button>
            </div>
        </div>
    </div>
</div>
