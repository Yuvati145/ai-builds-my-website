@if(!empty($c['items']))
<section id="testimonials" class="block alt">
    <div class="wrap">
        <h2>{{ $c['title'] ?: 'What people say' }}</h2>
        <div class="quotes">
            @foreach($c['items'] as $q)
                <figure><blockquote>{{ $q['quote'] }}</blockquote>@if($q['author'])<figcaption>{{ $q['author'] }}</figcaption>@endif</figure>
            @endforeach
        </div>
    </div>
</section>
@endif
