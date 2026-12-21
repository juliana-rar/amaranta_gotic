@extends('layouts.public')

@section('title', 'Grupos y eventos · Amaranta Gótico')
@section('page', 'grupos')

@section('content')
@php($site = site_content())
@php($gruposHero = trim((string) $site->grupos_hero_image))
@php($gruposHeroReady = $gruposHero !== '' && (! str_starts_with($gruposHero, '/') || is_file(public_path(ltrim($gruposHero, '/')))))
<section data-page-hero @if($gruposHeroReady)style="--hero-img: url('{{ $gruposHero }}')"@endif>
    <div class="container">
        <span class="eyebrow">{{ t('grupos.hero.eyebrow') }}</span>
        <h1>{{ t('grupos.hero.title') }}</h1>
        <p>{{ t('grupos.hero.text') }}</p>
    </div>
</section>

<section class="container" data-section>
    <div data-head>
        <h2>{{ t('grupos.s1.title') }}</h2>
        <p class="group-menus__intro">{{ t('grupos.s1.intro') }}</p>
    </div>
    <div class="group-menus stagger">
        @foreach([1, 2, 3] as $menuIndex)
            @php($menuVariant = ['standard', 'featured', 'exclusive'][$menuIndex - 1])
            <article class="group-menu group-menu--{{ $menuVariant }} reveal">
                <div class="group-menu__top">
                    <span class="group-menu__index">0{{ $menuIndex }}</span>
                    <span class="group-menu__badge">{{ t("grupos.m{$menuIndex}.badge") }}</span>
                </div>
                <h3 class="group-menu__name">{{ t("grupos.m{$menuIndex}.name") }}</h3>
                <p class="group-menu__price">{{ t("grupos.m{$menuIndex}.price") }}</p>

                <dl class="group-menu__specs">
                    <div><dt>Personas</dt><dd>{{ t("grupos.m{$menuIndex}.people") }}</dd></div>
                    <div><dt>Formato</dt><dd>{{ t("grupos.m{$menuIndex}.format") }}</dd></div>
                    <div><dt>Ideal para</dt><dd>{{ t("grupos.m{$menuIndex}.ideal") }}</dd></div>
                </dl>

                <p class="group-menu__label">Incluye</p>
                <ul class="group-menu__list">
                    @foreach(range(1, 3) as $line)
                        <li>{{ t("grupos.m{$menuIndex}.line{$line}") }}</li>
                    @endforeach
                </ul>

                <a class="group-menu__cta" href="/contacto">{{ t('grupos.s1.cta') }} <span aria-hidden="true">↗</span></a>
            </article>
        @endforeach
    </div>
</section>

<section class="container" data-section>
    <div data-head><h2>{{ t('grupos.s2.title') }}</h2></div>
    <div data-info-grid>
        @foreach(['col1', 'col2'] as $column)
            <div>
                <h2>{{ t("grupos.s2.{$column}.title") }}</h2>
                @foreach(range(1, 3) as $line)
                    <div data-item><span>{{ t("grupos.s2.{$column}.line{$line}") }}</span></div>
                @endforeach
            </div>
        @endforeach
    </div>
</section>

<section class="container" data-section>
    <div data-head><h2>{{ t('grupos.s3.title') }}</h2></div>
    <div data-info-grid>
        <div>
            <h3>{{ t('grupos.s3.phone.label') }}</h3>
            <p><a href="tel:{{ str_replace(' ', '', $site->contact_phone) }}">{{ $site->contact_phone }}</a></p>
        </div>
        <div>
            <h3>{{ t('grupos.s3.email.label') }}</h3>
            <p><a href="mailto:{{ $site->contact_email }}">{{ $site->contact_email }}</a></p>
        </div>
    </div>
    <div data-actions>
        <a class="btn" href="/contacto">{{ t('grupos.s3.cta1') }}</a>
        <a class="btn" href="/reservar">{{ t('grupos.s3.cta2') }}</a>
    </div>
</section>
@endsection
