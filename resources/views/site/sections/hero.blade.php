@php $img = $images->first(); @endphp
<section id="hero" class="hero {{ $img ? 'has-image' : '' }}">
    @if($img)<img class="hero-bg" src="{{ $img->url }}" alt="{{ $img->alt_text }}">@endif
    <div class="hero-inner">
        <h1>{{ $c['headline'] ?: $business->name }}</h1>
        @if($c['subheadline'])<p class="lead">{{ $c['subheadline'] }}</p>@endif
        <a class="btn" href="#contact">{{ $c['cta_label'] ?: 'Get in touch' }}</a>
    </div>
</section>
