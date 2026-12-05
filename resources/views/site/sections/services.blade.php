@if(!empty($c['items']))
<section id="services" class="block alt">
    <div class="wrap">
        <h2>{{ $c['title'] ?: 'What we offer' }}</h2>
        @if($c['intro'])<p class="lead muted">{{ $c['intro'] }}</p>@endif
        <ul class="offer-list">
            @foreach($c['items'] as $item)
                <li>
                    <div class="offer-head"><h3>{{ $item['name'] }}</h3>@if($item['price'])<span class="price">{{ $item['price'] }}</span>@endif</div>
                    @if($item['description'])<p>{{ $item['description'] }}</p>@endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif
