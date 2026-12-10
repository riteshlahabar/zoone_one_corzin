{{--
    /page/{slug} — an admin-written content page, inside the canonical shell.
    The body is printed unescaped ONLY because safeBody() has already run it
    through App\Support\HtmlSanitizer's whitelist. Expects: $page
--}}
<main id="cms-page">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp; <b>{{ $page->title }}</b>
        </div>

        <article class="panel cms-article">
            <h1>{{ $page->title }}</h1>
            <p class="cms-updated">Last updated {{ \App\Support\IstDate::date($page->updated_at) }}</p>
            <div class="cms-body">{!! $page->safeBody() !!}</div>
        </article>
    </div>
</main>

@push('styles')
    <style>
        .cms-article{max-width:860px;margin:0 auto 48px;padding:32px}
        .cms-article h1{font-size:28px;color:var(--navy);margin:0 0 6px}
        .cms-updated{font-size:12px;color:var(--muted);margin:0 0 22px}
        .cms-body{font-size:14px;line-height:1.8;color:var(--text, #3b3552)}
        .cms-body h2{font-size:19px;color:var(--navy);margin:26px 0 10px}
        .cms-body h3,.cms-body h4{font-size:16px;color:var(--navy);margin:20px 0 8px}
        .cms-body p,.cms-body ul,.cms-body ol,.cms-body blockquote{margin:0 0 14px}
        .cms-body ul,.cms-body ol{padding-left:22px}
        .cms-body a{color:var(--purple);text-decoration:underline}
        .cms-body blockquote{border-left:3px solid var(--line);padding-left:14px;color:var(--muted)}
        .cms-body hr{border:0;border-top:1px solid var(--line);margin:22px 0}
    </style>
@endpush
