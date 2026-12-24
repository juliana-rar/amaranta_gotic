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
    // Imagen representativa de cada menú de grupo (recortes 4:3 generados
    // desde media/; si falta el archivo, la tarjeta se queda con el degradado).
    $groupMenuImages = [
        ['src' => '/images/menu-brasa.jpg', 'file' => public_path('images/menu-brasa.jpg'), 'alt' => 'Hamburguesa a la brasa servida en Amaranta Gótico'],
        ['src' => '/images/menu-banquete.jpg', 'file' => public_path('images/menu-banquete.jpg'), 'alt' => 'Mesa de entrantes y platos para compartir junto a la brasa'],
        ['src' => '/images/menu-local.jpg', 'file' => public_path('images/menu-local.jpg'), 'alt' => 'Salón del local montado con mesas y cubiertos para un grupo'],
    ];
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
                    <h3>{{ $site->{"category{$i}_title"} }}</h3>
                </article>
            @endforeach
        </div>
    </div>
</section>

@if($brasaSlides->isNotEmpty())
    <section class="brasa-feature">
        <div class="carousel carousel--brasa">
            <div class="carousel__track">
                <div class="carousel__slide" data-active="true">
                    <video class="carousel__video" data-carousel-video muted loop playsinline preload="metadata" poster="/images/amaranta-brasa.jpg" aria-hidden="true" tabindex="-1">
                        <source src="/videos/amaranta-fuego.mp4" type="video/mp4">
                    </video>
                </div>
            </div>
        </div>
    </section>
@endif

@php
    $services = [
        [
            'title' => 'Restaurante',
            'text' => 'Cocina de brasa, arroces y pescados para compartir en el corazón del Gótico.',
            'icon' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 4v10.5c-2.1-.7-3.5-2.8-3.9-5.3C16.7 7.2 18.5 5 21 4Z"/><path d="M19.1 14.5v7"/>',
        ],
        [
            'title' => 'Cafetería',
            'text' => 'Café, infusiones y algo dulce para alargar la sobremesa.',
            'icon' => '<path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v2"/><path d="M10 2v2"/><path d="M14 2v2"/>',
        ],
        [
            'title' => 'Coctelería',
            'text' => 'Copas, coctelería y vinos para cerrar la noche entre piedras y brasas.',
            'icon' => '<path d="M4.5 3.5h15L12 12z"/><path d="M12 12v7.5"/><path d="M8.5 20.5h7"/><circle cx="12" cy="7.4" r="1.35"/>',
        ],
        [
            'title' => 'Eventos',
            'text' => 'Grupos, celebraciones y privatización del local hasta 50 personas.',
            'icon' => '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M8 2.5v4"/><path d="M16 2.5v4"/><path d="M3 10.5h18"/><path d="m12 12.9 1.06 2.14 2.36.35-1.71 1.67.41 2.35-2.12-1.11-2.12 1.11.41-2.35-1.71-1.67 2.36-.35z"/>',
        ],
    ];
@endphp

<section class="features container">
    <div class="features__head reveal">
        <h2 class="features__title">{{ t('home.services.title') }}</h2>
        <span class="features__ornament" aria-hidden="true"><i></i><b>✦</b><i></i></span>
    </div>

    <div class="features__grid stagger">
        @foreach ($services as $i => $service)
            <article class="feature-card reveal">
                <span class="feature-card__index" aria-hidden="true">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <span class="feature-card__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" focusable="false">{!! $service['icon'] !!}</svg>
                </span>
                <h3>{{ $service['title'] }}</h3>
            </article>
        @endforeach
    </div>
</section>

<section class="origin container stagger">
    <div class="origin__block reveal">
        <div class="origin__content">
            <h2>{{ t('home.origin.heading1') }}</h2>
            <p>{{ $site->story_paragraph1 }}</p>
        </div>
    </div>
    <div class="origin__block reveal">
        <div class="origin__content">
            <h2>{{ t('home.origin.heading2') }}</h2>
            <p>{{ $site->story_paragraph2 }}</p>
        </div>
    </div>
    <div class="origin__block reveal">
        <div class="origin__content">
            <h2>{{ t('home.origin.heading3') }}</h2>
            <p>“{{ $site->story_quote }}” — {{ $site->story_quote_author }}</p>
        </div>
    </div>
</section>

<section class="home-map">
    <div class="home-map__canvas" data-leaflet-map data-lat="{{ $mapLat }}" data-lng="{{ $mapLng }}" data-href="{{ $mapLink }}" role="img" aria-label="Mapa de Amaranta Gótico en la Baixada de Sant Miquel, 6"></div>
    <p class="map-caption">
        <strong>{{ preg_replace('/\s+/', ' ', trim((string) $site->location_address)) }}</strong>
    </p>
</section>

<section class="dish-showcase container">
    <div class="section-head reveal" data-align="center">
        <span class="eyebrow">{{ t('home.menus.eyebrow') }}</span>
    </div>

    <div class="menus-grid stagger">
        @foreach ([1, 2, 3] as $i)
            @php($menuImage = $groupMenuImages[$i - 1])
            <article class="menu-card{{ $i === 2 ? ' menu-card--featured' : '' }} reveal">
                <div class="menu-card__media">
                    @if (is_file($menuImage['file']))
                        <img src="{{ $menuImage['src'] }}" alt="{{ $menuImage['alt'] }}" width="900" height="675" loading="lazy" decoding="async">
                    @endif
                    <span class="menu-card__badge">{{ t("grupos.m{$i}.badge") }}</span>
                </div>
                <div class="menu-card__body">
                    <span class="menu-card__index" aria-hidden="true">0{{ $i }}</span>
                    <h3 class="menu-card__name">{{ t("grupos.m{$i}.name") }}</h3>
                    <p class="menu-card__price">{{ t("grupos.m{$i}.price") }}</p>
                    <p class="menu-card__meta">{{ t("grupos.m{$i}.people") }}</p>
                    <a class="menu-card__cta" href="/grupos">{{ t('grupos.s1.cta') }} <span aria-hidden="true">↗</span></a>
                </div>
            </article>
        @endforeach
    </div>
</section>

@if($gallery->isNotEmpty())
    <section class="gallery">
        <div>
            <div class="carousel" data-autoplay="off">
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
                @if(filled($site->google_rating) || filled($site->google_maps_url))
                    <p class="testimonial-source">
                        @if(filled($site->google_rating))
                            <strong class="testimonial-source__score">{{ number_format((float) $site->google_rating, 1, ',', '.') }} ★</strong>
                            @if(filled($site->google_rating_count))<span>{{ $site->google_rating_count }} opiniones en</span>@else<span>en</span>@endif
                        @else
                            <span>Opiniones de</span>
                        @endif
                        @if(filled($site->google_maps_url))
                            <a href="{{ $site->google_maps_url }}" target="_blank" rel="noopener">Google Maps</a>
                        @else
                            <span>Google Maps</span>
                        @endif
                    </p>
                @endif
            </div>
        </div>
        <div class="testimonial-viewport">
            <div class="testimonial-track">
                <div class="testimonial-group">
                    @foreach($testimonials as $testimonial)
                        <article class="testimonial-card">
                            <div class="testimonial-card__stars" aria-label="{{ $testimonial->rating ?? 5 }} de 5 estrellas">{{ str_repeat('★', $testimonial->rating ?? 5) }}</div>
                            <p class="testimonial-card__quote">“{{ $testimonial->quote }}”</p>
                            <p class="testimonial-card__author">
                                @if($testimonial->author_avatar)
                                    <img class="testimonial-card__avatar" src="{{ $testimonial->author_avatar }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                @else
                                    <span class="testimonial-card__avatar">{{ mb_substr($testimonial->author_name, 0, 1) }}</span>
                                @endif
                                {{ $testimonial->author_name }}
                                @if($testimonial->source === 'google')
                                    <span class="testimonial-card__source">Google</span>
                                @endif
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

@php($ctaBannerImage = trim((string) $site->cta_banner_image))
@php($ctaBannerReady = $ctaBannerImage !== '' && (! str_starts_with($ctaBannerImage, '/') || is_file(public_path(ltrim($ctaBannerImage, '/')))))
<section class="cta-banner{{ $ctaBannerReady ? ' cta-banner--has-bg' : '' }}"@if($ctaBannerReady) style="--cta-img: url('{{ $ctaBannerImage }}')"@endif>
    <div class="container cta-banner__inner reveal">
        <div>
            <h2>{{ t('home.cta.title') }}</h2>
            <p>{{ t('home.cta.text') }}</p>
        </div>
        <a class="button" data-size="lg" href="/grupos">{{ t('home.cta.button') }}</a>
    </div>
</section>
@endsection
