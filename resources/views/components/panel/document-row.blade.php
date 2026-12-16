{{-- One uploaded (or missing) document: a photo thumbnail or a coloured icon, its
     name, file, size, date and status, and its buttons in the slot. Styles live in
     public/assets/css/zooneone-documents.css. Put several inside <div class="doclist">.

     type: SellerDocumentType, for the name, icon and colour. document: the upload,
     or null when there is none. url: the authorised route that streams the file;
     the only address a thumbnail ever uses, so a private file stays private. The
     thumbnail opens in the viewer popup. group: see x-viewer.thumb. --}}
@props(['type', 'document' => null, 'url' => null, 'group' => null, 'required' => false, 'hint' => null])
@php
    $isPdf = $document !== null && ! $document->isImage();
    $iconTag = $document !== null && $url ? 'a' : 'span';
    $tone = match (true) {
        $document === null => 'secondary',
        $document->isVerified() => 'success',
        $document->isRejected() => 'danger',
        default => 'warning',
    };
    $statusIcon = ['secondary' => 'fa-circle-minus', 'success' => 'fa-circle-check', 'danger' => 'fa-circle-xmark', 'warning' => 'fa-clock'][$tone];
@endphp
<div {{ $attributes->class(['docrow', 'is-missing' => $document === null]) }}>
    <{{ $iconTag }} class="docicon tone-{{ $isPdf ? 'danger' : $type->colour() }}" @if ($iconTag === 'a') href="{{ $url }}" aria-label="View {{ $type->label() }}" data-viewer="{{ $type->label() }}" data-viewer-type="{{ $isPdf ? 'pdf' : 'image' }}" data-viewer-note="{{ $document->original_name }}" @if ($group) data-viewer-group="{{ $group }}" @endif @endif>
        <i class="fa-solid {{ $isPdf ? 'fa-file-pdf' : $type->icon() }}" aria-hidden="true"></i>
        @if ($document?->isImage() && $url)
            {{-- A photo that cannot be read leaves the icon under it. --}}
            <img src="{{ $url }}" alt="" loading="lazy" onerror="this.remove()">
        @endif
    </{{ $iconTag }}>

    <div class="docbody">
        <div class="docname">
            {{ $type->label() }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="visually-hidden">required</span>
            @endif
        </div>
        @if (filled($hint))
            <div class="dochint">{{ $hint }}</div>
        @endif
        @if ($document !== null)
            <div class="docfile">
                <span class="docfilename" title="{{ $document->original_name }}">{{ $document->original_name }}</span>
                <span class="docmeta">{{ $document->sizeForHumans() }} · Uploaded {{ \App\Support\IstDate::date($document->created_at) }}</span>
            </div>
        @endif
    </div>

    <div class="docstatus">
        <span class="badge badge-light-{{ $tone }}" data-document-status>
            <i class="fa-solid {{ $statusIcon }}" aria-hidden="true"></i>
            {{ $document?->statusLabel() ?? 'Not uploaded' }}
        </span>
    </div>

    <div class="docactions">{{ $slot }}</div>

    @if ($document?->isRejected() && filled($document->rejection_reason))
        <p class="docreason tone-danger">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <span><strong>Reason:</strong> {{ $document->rejection_reason }}</span>
        </p>
    @endif
</div>
