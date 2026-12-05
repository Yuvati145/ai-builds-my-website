@php
    // Theme values are validated server-side (hex regex + font whitelist), so raw output in <style> is safe.
    $fontQuery = collect([$theme['font_heading'], $theme['font_body']])->unique()
        ->map(fn ($f) => 'family=' . str_replace(' ', '+', $f) . ':wght@400;600;700')->implode('&');
    $nav = $sections->reject(fn ($s) => $s->key === 'hero');
    $hero = $sections->firstWhere('key', 'hero');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $business->seo_title ?: $business->name }}</title>
    <meta name="description" content="{{ $business->seo_description }}">
    <meta property="og:title" content="{{ $business->seo_title ?: $business->name }}">
    <meta property="og:description" content="{{ $business->seo_description }}">
    @if($images->first())<meta property="og:image" content="{{ url($images->first()->url) }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?{!! $fontQuery !!}&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <style>:root{--primary:{!! $theme['primary'] !!};--accent:{!! $theme['accent'] !!};--font-h:'{!! $theme['font_heading'] !!}',Georgia,serif;--font-b:'{!! $theme['font_body'] !!}',system-ui,sans-serif}</style>
</head>
<body class="style-{{ $theme['style'] }}">
<header class="site-nav">
    <a class="brand" href="#top">
        @if($logo)<img src="{{ $logo->url }}" alt="{{ $business->name }} logo">@else{{ $business->name }}@endif
    </a>
    <nav aria-label="Sections">
        @foreach($nav as $s)
            <a href="#{{ $s->key }}">{{ $s->content['title'] ?? config("sections.{$s->key}.label") }}</a>
        @endforeach
    </nav>
</header>

<main id="top">
    @foreach($sections as $section)
        @includeIf('site.sections.' . $section->key, ['c' => $section->content, 'business' => $business, 'images' => $images])
    @endforeach
</main>

<footer class="site-footer">
    <p>© {{ now()->year }} {{ $business->name }}, {{ $business->city }}</p>
</footer>
</body>
</html>
