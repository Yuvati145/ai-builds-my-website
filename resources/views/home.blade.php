@extends('layouts.app')

@section('content')
<div class="landing-shell">
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}" aria-label="AI Builds My Website home">
            <span class="brand-mark">✳</span>
            <span>sitecraft<span class="brand-period">.</span></span>
        </a>
        <nav class="header-nav" aria-label="Main navigation">
            <a href="#how-it-works">How it works</a>
            <a href="#builder">What you’ll need</a>
            <a class="nav-cta" href="#builder">Build my site <span>↗</span></a>
        </nav>
    </header>

    <main>
        <section class="hero-section">
            <div class="hero-copy">
                <div class="eyebrow"><span class="eyebrow-dot"></span> YOUR BUSINESS, ONLINE</div>
                <h1>A website that feels like <span>you.</span></h1>
                <p class="hero-intro">You know your business. We’ll help the internet get to know it too. Share what you have and we’ll shape it into a website ready to make yours.</p>
                <div class="hero-actions">
                    <a class="primary-button" href="#builder">Let’s build your website <span>↗</span></a>
                    <span class="no-code-note"><span class="sparkle">✦</span> No code. Just your story.</span>
                </div>
                <div class="trust-row">
                    <div class="avatar-stack" aria-hidden="true"><span>R</span><span>A</span><span>M</span><span>+</span></div>
                    <p>Made for the people behind<br><strong>small businesses everywhere</strong></p>
                </div>
            </div>

            <div class="hero-art" aria-label="Preview of a handcrafted bakery website">
                <div class="art-sun"></div>
                <div class="art-flower flower-one">✳</div>
                <div class="art-flower flower-two">✿</div>
                <div class="browser-card">
                    <div class="browser-top"><div class="browser-dots"><i></i><i></i><i></i></div><div class="browser-address">yourbusiness.com</div><span class="browser-menu">•••</span></div>
                    <div class="preview-site">
                        <div class="preview-nav"><span class="preview-logo">little crumb<span>.</span></span><span>Our story&nbsp;&nbsp;&nbsp; Menu&nbsp;&nbsp;&nbsp; Visit us</span><b>ORDER AHEAD ↗</b></div>
                        <div class="preview-hero">
                            <div class="preview-text"><span class="preview-kicker">BAKED WITH A LITTLE JOY</span><h2>Good things<br>take <em>butter.</em></h2><p>Small-batch bakes, made fresh each morning in the heart of town.</p><span class="preview-link">COME ON IN <b>↗</b></span></div>
                            <div class="bread-illustration"><div class="bread-sun"></div><div class="bread-shape"><i></i><i></i><i></i></div><div class="bread-plate"></div><span class="bread-leaf">✳</span></div>
                        </div>
                        <div class="preview-foot"><span>FRESH FROM OUR OVEN, EVERY DAY</span><span>✦ &nbsp; MADE WITH LOVE &nbsp; ✦</span><span>COME SAY HELLO</span></div>
                    </div>
                </div>
                <div class="floating-note note-top"><span class="note-icon">✦</span><span><b>Your story,</b><br>beautifully told</span></div>
                <div class="floating-note note-bottom"><span class="note-check">✓</span><span><b>Ready when</b><br>you are</span></div>
                <div class="art-caption">A little preview of what’s possible <span>↗</span></div>
            </div>
        </section>

        <section class="steps-strip" id="how-it-works">
            <div class="steps-heading"><span class="eyebrow">SIMPLE AS THAT</span><h2>From “I have a business”<br>to “I have a website.”</h2></div>
            <div class="step-item"><span class="step-number">01</span><span class="step-icon">⌁</span><h3>Share what you have</h3><p>A name, a few links, a menu, some photos. Start wherever you are.</p></div>
            <div class="step-item"><span class="step-number">02</span><span class="step-icon">✳</span><h3>We put it together</h3><p>Your details become a thoughtful website you can make your own.</p></div>
            <div class="step-item"><span class="step-number">03</span><span class="step-icon">↗</span><h3>Make it yours</h3><p>Fine-tune the words, pick your look, then publish when you’re ready.</p></div>
        </section>

        @if($recent->isNotEmpty())
            <section class="recent-sites">
                <div><span class="eyebrow">PICK UP WHERE YOU LEFT OFF</span><h2>Your websites</h2></div>
                <ul>
                    @foreach($recent as $r)
                        <li><div><strong>{{ $r->name }}</strong><span>{{ $r->city }}</span><span class="status-pill">{{ $r->is_published ? 'Published' : $r->status }}</span></div><a href="{{ route('builder.edit', $r->edit_token) }}">Open editor <span>↗</span></a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="builder-section" id="builder">
            <div class="builder-intro">
                <span class="eyebrow light-eyebrow"><span class="eyebrow-dot"></span> LET’S GET STARTED</span>
                <h2>Tell us a little<br>about <em>your place.</em></h2>
                <p>There’s no perfect way to start. Add what you know, skip what you don’t, and we’ll take it from there.</p>
                <div class="builder-promise"><span>✦</span><p><strong>Your details stay yours.</strong><br>We only use what you share to build your website.</p></div>
            </div>

            <div class="form-card">
                @if($errors->any())
                    <div class="form-errors"><strong>Almost there — please check:</strong><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                @endif

                <form method="POST" action="{{ route('businesses.store') }}" enctype="multipart/form-data"
                      x-data="{ busy: false, names: [] }" @submit="busy = true">
                    @csrf
                    <div class="form-heading"><span class="form-step">YOUR BUSINESS</span><span class="required-note">* Required</span></div>
                    <div class="field-grid">
                        <label class="field-label">Business name <span>*</span>
                            <input name="name" value="{{ old('name') }}" required maxlength="120" placeholder="e.g. Little Crumb Bakery">
                        </label>
                        <label class="field-label">City <span>*</span>
                            <input name="city" value="{{ old('city') }}" required maxlength="80" placeholder="e.g. Mumbai">
                        </label>
                    </div>
                    <label class="field-label">What kind of business is it? <small>OPTIONAL</small>
                        <input name="category" value="{{ old('category') }}" placeholder="Bakery, yoga studio, design shop…">
                    </label>

                    <div class="form-divider"><span>GIVE US A LITTLE MORE TO GO ON</span></div>
                    <div class="field-grid">
                        <label class="field-label">Google Business / Maps <small>OPTIONAL</small><input name="google_business_url" value="{{ old('google_business_url') }}" type="url" placeholder="Paste your Maps link"></label>
                        <label class="field-label">Instagram <small>OPTIONAL</small><input name="instagram" value="{{ old('instagram') }}" type="url" placeholder="instagram.com/yourbusiness"></label>
                        <label class="field-label">Facebook <small>OPTIONAL</small><input name="facebook" value="{{ old('facebook') }}" type="url" placeholder="facebook.com/yourbusiness"></label>
                        <label class="field-label">Your current website <small>OPTIONAL</small><input name="website_url" value="{{ old('website_url') }}" type="url" placeholder="https://yourbusiness.com"></label>
                    </div>
                    <label class="field-label">Other links <small>ONE PER LINE</small><textarea name="other_links" rows="2" placeholder="Menu, reviews, LinkedIn, YouTube…">{{ old('other_links') }}</textarea></label>

                    <div class="form-divider"><span>THE GOOD STUFF</span></div>
                    <label class="upload-zone" for="business-files">
                        <span class="upload-icon">↑</span><span class="upload-copy"><strong>Drop in your files, or <u>browse</u></strong><small>Menus, price lists, photos, PDFs · up to 15 files, 10 MB each</small></span>
                        <input id="business-files" type="file" name="files[]" multiple accept=".pdf,.docx,.txt,.csv,.jpg,.jpeg,.png,.webp" @change="names = Array.from($event.target.files).map(f => f.name)">
                        <ul class="upload-names" x-show="names.length"><template x-for="n in names"><li x-text="n"></li></template></ul>
                    </label>
                    <label class="field-label notes-label">Anything else we should know? <small>OPTIONAL</small><textarea name="notes" rows="3" maxlength="3000" placeholder="Opening hours, what makes you special, the kind of people you serve…">{{ old('notes') }}</textarea></label>

                    <button class="submit-button" type="submit" :disabled="busy"><span x-show="!busy">Build my website <b>↗</b></span><span x-show="busy" x-cloak>Getting things ready…</span></button>
                    <p class="form-footnote">No commitment. You’ll be able to review and edit everything before it goes live.</p>
                </form>
            </div>
        </section>
    </main>
    <footer class="site-footer"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">✳</span><span>sitecraft<span class="brand-period">.</span></span></a><p>Good businesses deserve a good place on the internet.</p><a href="#builder">Make yours ↗</a></footer>
</div>
@endsection
