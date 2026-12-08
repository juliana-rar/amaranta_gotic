@extends('layouts.public')

@section('title', 'La carta · Amaranta Gótico')
@section('page', 'menu')

@section('content')
<section class="menu-hero{{ $menuPdf ? ' menu-hero--book' : '' }}">
    <div class="container menu-hero__inner">
        <h1>{{ t('menu.hero.title') }}</h1>
        <p>{{ t('menu.hero.subtitle') }}</p>
    </div>
</section>

@if($menuPdf)
<section class="menu-book-section">
    <div class="container">
        <div class="menu-book" data-menu-book data-pdf="{{ $menuPdf }}" role="region" aria-label="Carta de Amaranta Gótico">
            <div class="menu-book__status" data-book-status>
                <span class="menu-book__spinner" aria-hidden="true"></span>
                <p>Preparando la carta…</p>
                <div class="menu-book__progress" aria-hidden="true"><span data-book-progress></span></div>
                <small>Un momento, estamos maquetando las páginas.</small>
            </div>

            <div class="menu-book__stage" data-book-stage hidden>
                <button type="button" class="menu-book__arrow menu-book__arrow--prev" data-book-prev aria-label="Páginas anteriores">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5 8 12l7 7"/></svg>
                </button>
                <div class="menu-book__book" data-book></div>
                <button type="button" class="menu-book__arrow menu-book__arrow--next" data-book-next aria-label="Páginas siguientes">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </button>
            </div>

            <div class="menu-book__bar" data-book-bar hidden>
                <button type="button" class="menu-book__nav" data-book-prev aria-label="Páginas anteriores" disabled>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5 8 12l7 7"/></svg>
                </button>
                <p class="menu-book__counter" data-book-counter aria-live="polite">Portada</p>
                <button type="button" class="menu-book__nav" data-book-next aria-label="Páginas siguientes" disabled>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </button>
            </div>

            <div class="menu-book__meta">
                <a class="menu-book__alt" href="{{ $menuPdf }}" target="_blank" rel="noopener">Abrir la carta en PDF <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </div>
</section>

<section class="container menu-book-footer">
@else
<section class="container menu-content">
    @forelse($categories as $key => $items)
        @php($categoryNumber = $loop->iteration)
        <article class="menu-category">
            <header class="menu-category__head">
                <span class="menu-category__index">{{ str_pad((string) $categoryNumber, 2, '0', STR_PAD_LEFT) }}</span>
                <h2>{{ $items->first()->category }}</h2>
                <span class="menu-category__rule" aria-hidden="true"></span>
            </header>
            <div class="menu-category__items">
                @foreach($items as $dish)
                    <article class="menu-dish">
                        <div class="menu-dish__thumb{{ filled($dish->image_url) ? '' : ' menu-dish__thumb--empty' }}">
                            @if(filled($dish->image_url))<img src="{{ $dish->image_url }}" alt="{{ $dish->title }}" loading="lazy" decoding="async">@endif
                        </div>
                        <div class="menu-dish__body">
                            <div class="menu-dish__line">
                                <h3>{{ $dish->title }}</h3>
                                @if(filled($dish->price_text))<span class="menu-dish__price">{{ $dish->price_text }}</span>@endif
                            </div>
                            @if(filled($dish->description))<p>{{ $dish->description }}</p>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        </article>
    @empty
        <div class="menu-empty"><p>{{ t('menu.empty') }}</p></div>
    @endforelse
@endif

    <aside class="menu-groups">
        <h2>{{ t('menu.groups.title') }}</h2>
        <ul class="menu-groups__list">
            @foreach(range(1, 3) as $i)
                <li>{{ t("menu.groups.line{$i}") }}</li>
            @endforeach
        </ul>
        <a class="btn" href="/grupos">{{ t('menu.groups.cta') }} <span aria-hidden="true">↗</span></a>
    </aside>
</section>
@endsection
