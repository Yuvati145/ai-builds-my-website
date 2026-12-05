@php $paras = array_filter(preg_split('/\R\s*\R/', (string) $c['body'])); $img = $images->get(1) ?? $images->first(); @endphp
@if($paras)
<section id="about" class="block">
    <div class="wrap about-grid {{ $img ? 'with-image' : '' }}">
        <div>
            <h2>{{ $c['title'] ?: 'About us' }}</h2>
            @foreach($paras as $p)<p>{{ $p }}</p>@endforeach
            @if(!empty($c['highlights']))
                <ul class="ticks">@foreach($c['highlights'] as $h)<li>{{ $h }}</li>@endforeach</ul>
            @endif
        </div>
        @if($img)<img class="about-img" src="{{ $img->url }}" alt="{{ $img->alt_text }}" loading="lazy">@endif
    </div>
</section>
@endif
