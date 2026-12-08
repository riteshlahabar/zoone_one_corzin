<div class="container-fluid">
    @include('cuba.layouts.flash')
    @if ($categories->isEmpty())
        <div class="card"><div class="card-body">No service categories yet. Set a super category's display mode to “Service” and add categories under it.</div></div>
    @else
        <div class="row">
            <div class="col-xl-7">
                <div class="card">
                    <div class="card-header pb-0 d-flex gap-3 align-items-end flex-wrap">
                        <div style="min-width:260px">
                            <label class="form-label" for="qCategory">Service category</label>
                            <select id="qCategory" class="form-select" wire:model.live="categoryId">
                                @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
                            </select>
                        </div>
                        <p class="f-light f-12 mb-0">Customers answer these when they book any service in this category.</p>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead class="bg-light"><tr><th scope="col">#</th><th scope="col">Question</th><th scope="col">Answers</th><th scope="col">Required</th><th scope="col"></th></tr></thead>
                                <tbody>
                                    @forelse ($questions as $question)
                                        <tr>
                                            <td>{{ $question->position }}</td>
                                            <td>{{ $question->label }}</td>
                                            <td class="f-12">{{ implode(' · ', $question->optionList()) }}</td>
                                            <td>{{ $question->is_required ? 'Yes' : 'No' }}</td>
                                            <td class="text-end text-nowrap">
                                                <button type="button" class="btn btn-light btn-sm" wire:click="edit({{ $question->id }})">Edit</button>
                                                <button type="button" class="btn btn-outline-danger btn-sm" wire:click="delete({{ $question->id }})" wire:confirm="Remove this question?">Remove</button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center f-light">No questions for this category.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="card">
                    <div class="card-header pb-0"><h5 class="mb-0">{{ $editingId ? 'Edit question' : 'Add a question' }}</h5></div>
                    <form class="card-body" wire:submit="save" novalidate>
                        <div class="mb-3" data-crud-field="label">
                            <label class="form-label" for="qLabel">Question <span class="text-danger">*</span></label>
                            <input id="qLabel" class="form-control @error('label') is-invalid @enderror" maxlength="80" wire:model="label" placeholder="Home size">
                            @error('label')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3" data-crud-field="options">
                            <label class="form-label" for="qOptions">Answers, one per line <span class="text-danger">*</span></label>
                            <textarea id="qOptions" rows="5" class="form-control @error('options') is-invalid @enderror" wire:model="options" placeholder="1 BHK&#10;2 BHK&#10;3 BHK"></textarea>
                            @error('options')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3" style="max-width:140px">
                            <label class="form-label" for="qPosition">Order</label>
                            <input id="qPosition" type="number" min="0" class="form-control" wire:model="position">
                        </div>
                        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="qRequired" wire:model="required"><label class="form-check-label" for="qRequired">Customers must answer</label></div>
                        @error('categoryId')<div class="text-danger f-12 mb-2">{{ $message }}</div>@enderror
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Save question</button>
                            @if ($editingId)<button type="button" class="btn btn-light" wire:click="resetForm">Cancel</button>@endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
