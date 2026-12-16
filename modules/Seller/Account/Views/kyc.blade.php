{{-- Account → KYC. One "KYC documents" list (Add, View, Edit and Delete per row) and
     the bank details card below it. Reachable at every status: a pending store
     is sent here, because these uploads are what a review waits on. --}}
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card" data-kyc-documents>
                <div class="card-header pb-0">
                    <h5 class="mb-0">KYC documents</h5>
                    <p class="f-light mb-0">
                        Upload each document separately. {{ \App\Pictures\DocumentStore::HINT }}
                        <span class="text-danger">*</span> marks a required document. You can edit or delete a
                        document at any time; an edited document is checked again.
                    </p>
                </div>
                <div class="card-body p-0">
                    @include('seller-account::partials.kyc-summary')
                    <div class="doclist">
                        @foreach ($rows as $row)
                            @include('seller-account::partials.kyc-row', ['type' => $row['type'], 'document' => $row['document']])
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <livewire:seller.account.bank-details />
        </div>
    </div>

    @if ($uploadingType !== null)
        @include('seller-account::partials.kyc-upload-modal', ['type' => $uploadingType, 'editing' => $editing])
    @endif

    @include('crud.confirm-modal')
</div>
