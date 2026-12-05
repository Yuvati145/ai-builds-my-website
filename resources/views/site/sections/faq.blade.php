@if(!empty($c['items']))
<section id="faq" class="block">
    <div class="wrap narrow">
        <h2>{{ $c['title'] ?: 'Questions' }}</h2>
        @foreach($c['items'] as $f)
            <details><summary>{{ $f['question'] }}</summary><p>{{ $f['answer'] }}</p></details>
        @endforeach
    </div>
</section>
@endif
