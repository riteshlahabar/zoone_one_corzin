{{-- One KYC document and its buttons. Expects: $type (SellerDocumentType),
     $document (?SellerDocument), $account, $kyc (KycRequirement). --}}
@php
    $url = $document === null ? null : route('seller.kyc.document', ['document' => $document->id]);
    $openUpload = "openUpload('{$type->value}')";
@endphp
<x-panel.document-row :type="$type" :document="$document" :url="$url" :hint="$type->hint()"
    :required="$type->isRequired()" group="kyc" wire:key="kyc-{{ $type->value }}" data-kyc-row="{{ $type->value }}">
    @if ($document === null)
        <x-panel.action-button kind="add" :subject="$type->label()" :loading="$openUpload"
            data-kyc-action="add" wire:click="{{ $openUpload }}" />
    @else
        <x-panel.action-button kind="view" :subject="$type->label()" :href="$url" data-kyc-action="view"
            :data-viewer="$type->label()" :data-viewer-type="$document->isImage() ? 'image' : 'pdf'"
            :data-viewer-note="$document->original_name" data-viewer-group="kyc" />
        <x-panel.action-button kind="edit" :subject="$type->label()" :loading="$openUpload"
            data-kyc-action="edit" wire:click="{{ $openUpload }}" />
        <x-panel.action-button kind="delete" :subject="$type->label()" :loading="'rowAction(\'delete\', '.$document->id.')'"
            data-kyc-action="delete"
            data-crud-confirm
            data-crud-title="Delete this document?"
            data-crud-message="{{ $type->label() }} and its file will be deleted for good.{{ $type->isRequired() ? ' It is a required document, so you will need to add it again.' : '' }}{{ $kyc->tradingRestsOn($account, $document) ? ' Your stores will be hidden from customers until a new one is verified.' : '' }}"
            data-crud-button="Delete"
            data-crud-action="delete"
            data-crud-id="{{ $document->id }}" />
    @endif
</x-panel.document-row>
