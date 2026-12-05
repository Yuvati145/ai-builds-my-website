@if($images->count() > 1)
<section id="gallery" class="block">
    <div class="wrap">
        <h2>{{ $c['title'] ?: 'Gallery' }}</h2>
        <div class="gallery">
            @foreach($images as $img)
                <img src="{{ $img->url }}" alt="{{ $img->alt_text ?: $business->name }}" loading="lazy">
            @endforeach
        </div>
    </div>
</section>
@endif
