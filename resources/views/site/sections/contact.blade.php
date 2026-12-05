<section id="contact" class="block contact">
    <div class="wrap contact-grid">
        <div>
            <h2>{{ $c['title'] ?: 'Visit or contact us' }}</h2>
            <dl>
                @if($c['address'])<dt>Address</dt><dd>{{ $c['address'] }}</dd>@endif
                @if($c['phone'])<dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $c['phone']) }}">{{ $c['phone'] }}</a></dd>@endif
                @if($c['email'])<dt>Email</dt><dd><a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></dd>@endif
                @if($c['hours'])<dt>Opening hours</dt><dd class="pre">{{ $c['hours'] }}</dd>@endif
            </dl>
            @if(!empty($c['socials']))
                <p class="socials">@foreach($c['socials'] as $s)<a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer">{{ $s['label'] ?: 'Link' }}</a>@endforeach</p>
            @endif
        </div>
        @if($c['address'])
            <iframe title="Map" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                    src="https://www.google.com/maps?q={{ urlencode($c['address'] . ' ' . $business->city) }}&output=embed"></iframe>
        @endif
    </div>
</section>
