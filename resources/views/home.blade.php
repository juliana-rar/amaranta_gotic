@extends('layouts.public')

@section('title', 'Amaranta Gótico · Brasería en el Barrio Gótico')
@section('page', 'home')

@section('content')
@php
    $site = site_content();
    $fallbacks = ['🔥', '🍚', '🥘', '🍸'];
    $heroBackdrop = is_file(base_path('media' . DIRECTORY_SEPARATOR . 'catedral.JPG'))
        ? '/media/catedral.JPG'
        : ($gallery->get(0)?->image_url
            ?: ($dishes->first(fn ($dish) => filled($dish->image_url))?->image_url ?: '/images/amaranta-ambiente.jpg'));
    $heroEmblem = is_file(base_path('media' . DIRECTORY_SEPARATOR . 'amarantalogo.JPG'))
        ? '/media/amarantalogo.JPG'
        : null;
    $brasaSlides = collect([
        ['src' => '/images/amaranta-brasa.jpg', 'file' => public_path('images/amaranta-brasa.jpg'), 'alt' => 'Brasa encendida en la cocina de Amaranta Gótico'],
        ['src' => '/media/2.jpg', 'file' => base_path('media/2.jpg'), 'alt' => 'Producto marcado por el fuego en Amaranta Gótico'],
        ['src' => '/images/amaranta-mesa.jpg', 'file' => public_path('images/amaranta-mesa.jpg'), 'alt' => 'Brasas y arroces para compartir en la mesa'],
        ['src' => '/images/amaranta-ambiente.jpg', 'file' => public_path('images/amaranta-ambiente.jpg'), 'alt' => 'Ambiente cálido del local entre piedra y luz baja'],
    ])->filter(fn ($slide) => is_file($slide['file']))->values();
    $mapQuery = rawurlencode(str_replace(["\r", "\n"], ' ', $site->location_address));
    $mapLink = "https://www.google.com/maps?q={$mapQuery}&z=16";
    $mapLat = 41.3814694;
    $mapLng = 2.1767447;
    $mapEmbed = "https://www.openstreetmap.org/export/embed.html?bbox=2.1707%2C41.3775%2C2.1830%2C41.3855&layer=mapnik&marker={$mapLat}%2C{$mapLng}";
@endphp

<section class="hero">
    <img class="hero__bg" src="{{ $heroBackdrop }}" alt="" fetchpriority="high" decoding="async">
    <div class="hero__overlay"></div>
    @if ($heroEmblem)
        <figure class="hero__emblem">
            <img src="{{ $heroEmblem }}" alt="Logotipo de Amaranta Gótico" fetchpriority="high">
        </figure>
    @endif
    <div class="container hero__inner">
        <div class="hero__content">
            <span class="eyebrow hero__eyebrow">{{ $site->hero_eyebrow }}</span>
            <h1>{{ $site->hero_title }}</h1>
            @if (filled($site->hero_subtitle))
                <p class="hero__subtitle">{{ $site->hero_subtitle }}</p>
            @endif
            <div class="hero__actions">
                <a class="button" data-size="lg" href="/reservar">{{ t('home.hero.cta') }}</a>
                <a class="hero__link" href="/menu">{{ t('home.hero.secondary') }} <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </div>
</section>

<section class="menu-band">
    <div class="container">
        <div class="menu-band__grid stagger">
            @foreach(range(1, 4) as $i)
                <article class="menu-band__item reveal">
                    <div class="menu-band__figure">
                        <div class="menu-band__arch">
                            <div class="menu-band__arch-inner">
                                @if(filled($site->{"category{$i}_image"}))
                                    <img src="{{ $site->{"category{$i}_image"} }}" alt="{{ $site->{"category{$i}_title"} }}" loading="lazy" decoding="async">
                                @else
                                    <span class="menu-band__fallback" data-empty="true">{{ $fallbacks[$i - 1] }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <span class="menu-band__index">0{{ $i }}</span>
                    <h3>{{ $site->{"category{$i}_title"} }}</h3>
                    <p>{{ $site->{"category{$i}_description"} }}</p>
                </article>
            @endforeach
        </div>
        <div class="menu-band__cta reveal"><a class="button" href="/menu">{{ t('home.menu.cta') }} <span aria-hidden="true">↗</span></a></div>
    </div>
</section>

@if($brasaSlides->isNotEmpty())
    <section class="brasa-feature">
        <div class="carousel carousel--brasa">
            <div class="carousel__track">
                @foreach($brasaSlides as $i => $slide)
                    <div class="carousel__slide" @if($i === 0) data-active="true" @endif>
                        <img @if($i === 0) src="{{ $slide['src'] }}" loading="lazy" @else data-src="{{ $slide['src'] }}" @endif alt="{{ $slide['alt'] }}" decoding="async">
                    </div>
                @endforeach
            </div>
            <div class="brasa-feature__label reveal">
                <span class="eyebrow">La brasa</span>
            </div>
            @if($brasaSlides->count() > 1)
                <button type="button" class="carousel__nav" data-dir="prev" aria-label="Foto anterior">‹</button>
                <button type="button" class="carousel__nav" data-dir="next" aria-label="Foto siguiente">›</button>
                <div class="carousel__counter" aria-hidden="true">
                    <span data-carousel-current>01</span><i></i><span>{{ str_pad((string) $brasaSlides->count(), 2, '0', STR_PAD_LEFT) }}</span>
                </div>
                <div class="carousel__dots">
                    @foreach($brasaSlides as $i => $slide)
                        <button type="button" class="carousel__dot" @if($i === 0) data-active="true" @endif aria-label="Ir a la foto {{ $i + 1 }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif

<section class="features container stagger">
    @foreach(range(1, 3) as $i)
        <div class="feature-card reveal">
            <div class="feature-card__icon">{{ $site->{"feature{$i}_icon"} }}</div>
            <h3>{{ $site->{"feature{$i}_title"} }}</h3>
            <p>{{ $site->{"feature{$i}_description"} }}</p>
        </div>
    @endforeach
</section>

<section class="origin container stagger">
    <div class="origin__block reveal">
        <h2>{{ t('home.origin.heading1') }}</h2>
        <p>{{ $site->story_paragraph1 }}</p>
    </div>
    <div class="origin__block reveal">
        <h2>{{ t('home.origin.heading2') }}</h2>
        <p>{{ $site->story_paragraph2 }}</p>
    </div>
    <div class="origin__block reveal">
        <h2>{{ t('home.origin.heading3') }}</h2>
        <p>“{{ $site->story_quote }}” — {{ $site->story_quote_author }}</p>
    </div>
</section>

<section class="ribbon">
    <a class="reveal" href="/reservar">{{ str_replace('{phone}', $site->contact_phone, t('home.ribbon')) }}</a>
</section>

<section class="home-map">
    <iframe class="home-map__canvas" src="{{ $mapEmbed }}" title="Mapa de Amaranta Gótico en la Baixada de Sant Miquel" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
    <a class="home-map__link" href="{{ $mapLink }}" target="_blank" rel="noopener">Ver en Google Maps</a>
</section>

@if($dishes->isNotEmpty())
    <section class="dish-showcase container">
        <div class="section-head reveal" data-align="center">
            <span class="eyebrow">{{ t('home.dishes.eyebrow') }}</span>
            <h2>{{ t('home.dishes.title') }}</h2>
        </div>
        <div class="dish-grid stagger">
            @foreach($dishes as $dish)
                <div class="dish-card reveal">
                    @if(filled($dish->image_url))
                        <div class="dish-card__image-wrap"><img src="{{ $dish->image_url }}" alt="{{ $dish->title }}" loading="lazy" decoding="async"></div>
                    @else
                        <div class="dish-card__image-wrap" data-empty="true">🔥</div>
                    @endif
                    <div class="dish-card__body">
                        <h3>
                            {{ $dish->title }}
                            @if(filled($dish->price_text))<span class="menu-item__price">{{ $dish->price_text }}</span>@endif
                        </h3>
                        <p>{{ $dish->description }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif

@if($gallery->isNotEmpty())
    <section class="gallery">
        <div class="reveal">
            <div class="carousel">
                <div class="carousel__track">
                    @foreach($gallery as $i => $image)
                        <div class="carousel__slide" @if($i === 0) data-active="true" @endif>
                            <img @if($loop->first) src="{{ $image->image_url }}" loading="lazy" @else data-src="{{ $image->image_url }}" @endif alt="{{ $image->caption }}" decoding="async">
                            @if(filled($image->caption))<div class="carousel__caption"><span>{{ $image->caption }}</span></div>@endif
                        </div>
                    @endforeach
                </div>
                @if($gallery->count() > 1)
                    <button type="button" class="carousel__nav" data-dir="prev" aria-label="Foto anterior">‹</button>
                    <button type="button" class="carousel__nav" data-dir="next" aria-label="Foto siguiente">›</button>
                    <div class="carousel__counter" aria-hidden="true">
                        <span data-carousel-current>01</span><i></i><span>{{ str_pad((string) $gallery->count(), 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <div class="carousel__dots">
                        @foreach($gallery as $i => $image)
                            <button type="button" class="carousel__dot" @if($i === 0) data-active="true" @endif aria-label="Ir a la foto {{ $i + 1 }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif

@if($testimonials->isNotEmpty())
    <section class="testimonials">
        <div class="container">
            <div class="section-head reveal" data-align="center">
                <span class="eyebrow">{{ t('home.testimonials.eyebrow') }}</span>
                <h2>{{ t('home.testimonials.title') }}</h2>
            </div>
        </div>
        <div class="testimonial-viewport">
            <div class="testimonial-track">
                <div class="testimonial-group">
                    @foreach($testimonials as $testimonial)
                        <article class="testimonial-card">
                            <div class="testimonial-card__stars">★★★★★</div>
                            <p class="testimonial-card__quote">“{{ $testimonial->quote }}”</p>
                            <p class="testimonial-card__author">
                                <span class="testimonial-card__avatar">{{ mb_substr($testimonial->author_name, 0, 1) }}</span>
                                {{ $testimonial->author_name }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif

<section class="stats">
    <div class="container stats__inner stagger">
        @foreach(range(1, 4) as $i)
            <div class="stats__item reveal">
                <span class="stats__number">{{ $site->{"stat{$i}_number"} }}</span>
                <span class="stats__label">{{ $site->{"stat{$i}_label"} }}</span>
            </div>
        @endforeach
    </div>
</section>

<section class="cta-banner">
    <div class="container cta-banner__inner reveal">
        <div>
            <h2>{{ t('home.cta.title') }}</h2>
            <p>{{ t('home.cta.text') }}</p>
        </div>
        <a class="button" data-size="lg" href="/grupos">{{ t('home.cta.button') }}</a>
    </div>
</section>
@endsection
