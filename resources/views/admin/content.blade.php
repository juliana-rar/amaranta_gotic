@extends('layouts.admin')

@section('title', 'Contenido web · Amaranta Gótico')
@section('crumb', 'Contenido web')

@section('content')
@php
    $sections = [
        'Portada' => [
            'description' => 'El mensaje principal que recibe cada visitante al entrar.',
            'icon' => 'home',
            'fields' => [
                'hero_eyebrow' => ['Etiqueta superior', 'text'],
                'hero_title' => ['Título principal', 'text'],
                'hero_subtitle' => ['Subtítulo', 'textarea'],
            ],
        ],
        'Cifras' => [
            'description' => 'Los datos destacados que resumen la experiencia del local.',
            'icon' => 'chart',
            'fields' => [
                'stat1_number' => ['Cifra 1', 'text'], 'stat1_label' => ['Etiqueta 1', 'text'],
                'stat2_number' => ['Cifra 2', 'text'], 'stat2_label' => ['Etiqueta 2', 'text'],
                'stat3_number' => ['Cifra 3', 'text'], 'stat3_label' => ['Etiqueta 3', 'text'],
                'stat4_number' => ['Cifra 4', 'text'], 'stat4_label' => ['Etiqueta 4', 'text'],
            ],
        ],
        'Valores' => [
            'description' => 'Aquello que hace diferente a Amaranta Gótico.',
            'icon' => 'sparkles',
            'fields' => [
                'feature1_icon' => ['Icono 1', 'text'], 'feature1_title' => ['Título 1', 'text'], 'feature1_description' => ['Texto 1', 'textarea'],
                'feature2_icon' => ['Icono 2', 'text'], 'feature2_title' => ['Título 2', 'text'], 'feature2_description' => ['Texto 2', 'textarea'],
                'feature3_icon' => ['Icono 3', 'text'], 'feature3_title' => ['Título 3', 'text'], 'feature3_description' => ['Texto 3', 'textarea'],
            ],
        ],
        'Categorías de la carta' => [
            'description' => 'Las imágenes y títulos que organizan la carta en la portada.',
            'icon' => 'grid',
            'fields' => [
                'category1_image' => ['Imagen 1', 'text'], 'category1_title' => ['Título 1', 'text'], 'category1_description' => ['Texto 1', 'textarea'],
                'category2_image' => ['Imagen 2', 'text'], 'category2_title' => ['Título 2', 'text'], 'category2_description' => ['Texto 2', 'textarea'],
                'category3_image' => ['Imagen 3', 'text'], 'category3_title' => ['Título 3', 'text'], 'category3_description' => ['Texto 3', 'textarea'],
                'category4_image' => ['Imagen 4', 'text'], 'category4_title' => ['Título 4', 'text'], 'category4_description' => ['Texto 4', 'textarea'],
            ],
        ],
        'Historia' => [
            'description' => 'El relato del barrio, la brasa y la firma del restaurante.',
            'icon' => 'book-open',
            'fields' => [
                'story_eyebrow' => ['Etiqueta', 'text'], 'story_title' => ['Título', 'text'],
                'story_paragraph1' => ['Párrafo 1', 'textarea'], 'story_paragraph2' => ['Párrafo 2', 'textarea'],
                'story_quote' => ['Cita', 'text'], 'story_quote_author' => ['Autor de la cita', 'text'],
            ],
        ],
        'Contacto' => [
            'description' => 'Dirección y canales de contacto visibles en toda la web.',
            'icon' => 'mail',
            'fields' => [
                'location_address' => ['Dirección', 'textarea'],
                'contact_phone' => ['Teléfono', 'text'], 'contact_email' => ['Email', 'text'], 'contact_instagram' => ['Instagram', 'text'],
            ],
        ],
        'Google Maps / Reseñas' => [
            'description' => 'Conecta tu ficha de Google para importar reseñas y enlazar la valoración.',
            'icon' => 'star',
            'fields' => [
                'google_place_id' => ['Place ID de Google', 'text'],
                'google_maps_url' => ['Enlace a tu ficha de Google Maps', 'text'],
            ],
        ],
    ];
@endphp

<x-admin.page-head
    eyebrow="Contenido"
    title="Contenido web"
    subtitle="Edita los textos e imágenes que dan forma a la portada y a la información del local."
>
    <x-slot:actions>
        <a href="/" target="_blank" rel="noopener" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="external" :size="16" />
            Ver portada
        </a>
    </x-slot:actions>
</x-admin.page-head>

<div class="adm-content-layout">
    <aside class="adm-content-nav" aria-label="Secciones de contenido">
        <span class="adm-content-nav__label">Secciones</span>
        @foreach($sections as $title => $section)
            <a href="#seccion-{{ $loop->index }}" data-content-nav>
                <x-admin.icon :name="$section['icon']" :size="16" />
                {{ $title }}
            </a>
        @endforeach
        <a href="#seccion-pdf" data-content-nav>
            <x-admin.icon name="file" :size="16" />
            Carta en PDF
        </a>
        <a href="#seccion-cta" data-content-nav>
            <x-admin.icon name="image" :size="16" />
            Banner final
        </a>
        <a href="#seccion-grupos" data-content-nav>
            <x-admin.icon name="image" :size="16" />
            Hero de grupos
        </a>
        <a href="#seccion-logo" data-content-nav>
            <x-admin.icon name="image" :size="16" />
            Logotipo
        </a>
    </aside>

    <form method="POST" action="/admin/contenido" class="adm-form" data-content-form enctype="multipart/form-data">
        @csrf

        @foreach($sections as $title => $section)
            <section class="adm-card adm-content-section" id="seccion-{{ $loop->index }}" data-content-section>
                <div class="adm-card__head">
                    <div class="adm-card__head-icon">
                        <x-admin.icon :name="$section['icon']" :size="19" />
                    </div>
                    <div>
                        <h2 class="adm-card__title">{{ $title }}</h2>
                        <p class="adm-card__subtitle">{{ $section['description'] }}</p>
                    </div>
                </div>
                <div class="adm-card__body">
                    <div class="adm-form-grid">
                        @foreach($section['fields'] as $field => $definition)
                            <x-admin.field
                                :name="$field"
                                :label="$definition[0]"
                                :type="$definition[1]"
                                :value="$content->{$field}"
                                :hint="match(true) {
                                    str_ends_with($field, '_image') => 'Ruta local (/images/...) o URL completa de la imagen.',
                                    $field === 'google_place_id' => 'ID de tu ficha (empieza por ChIJ...). Consíguelo en el buscador de Place ID de Google.',
                                    $field === 'google_maps_url' => 'Enlace a tu ficha (se completa automáticamente al importar).',
                                    default => null,
                                }"
                            />
                            @if(str_ends_with($field, '_image') && filled($content->{$field}))
                                <div class="adm-field-preview">
                                    <img src="{{ $content->{$field} }}" alt="Vista previa de {{ $definition[0] }}" loading="lazy" decoding="async">
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach

        <section class="adm-card adm-content-section" id="seccion-pdf" data-content-section>
            <div class="adm-card__head">
                <div class="adm-card__head-icon">
                    <x-admin.icon name="file" :size="19" />
                </div>
                <div>
                    <h2 class="adm-card__title">Carta en PDF</h2>
                    <p class="adm-card__subtitle">El PDF que se muestra como libro en la página de la carta. Arrastra o selecciona el archivo para sustituirlo.</p>
                </div>
            </div>
            <div class="adm-card__body">
                <div class="adm-form-grid">
                    <x-admin.field
                        name="menu_pdf"
                        label="Archivo PDF de la carta"
                        type="file"
                        accept="application/pdf,.pdf"
                        hint="PDF de hasta 50 MB. Al subir uno nuevo se reemplaza el anterior."
                    />
                    @if(filled($content->menu_pdf_path))
                        <div class="adm-pdf-current">
                            <div class="adm-pdf-current__info">
                                <x-admin.icon name="file" :size="20" />
                                <div>
                                    <strong>{{ basename($content->menu_pdf_path) }}</strong>
                                    <span>Visible ahora en la página de la carta.</span>
                                </div>
                            </div>
                            <div class="adm-pdf-current__actions">
                                <a href="{{ $content->menu_pdf_path }}" target="_blank" rel="noopener" class="adm-btn" data-variant="secondary">Ver PDF</a>
                                <label class="adm-check" for="menu_pdf_remove">
                                    <input id="menu_pdf_remove" type="checkbox" name="menu_pdf_remove" value="1">
                                    <span class="adm-check__box" aria-hidden="true"><x-admin.icon name="check" :size="13" /></span>
                                    <span class="adm-check__label">Quitar PDF</span>
                                </label>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <section class="adm-card adm-content-section" id="seccion-cta" data-content-section>
            <div class="adm-card__head">
                <div class="adm-card__head-icon">
                    <x-admin.icon name="image" :size="19" />
                </div>
                <div>
                    <h2 class="adm-card__title">Banner final</h2>
                    <p class="adm-card__subtitle">Imagen de fondo del bloque de cierre de la portada. Se muestra detrás del degradado actual, que la tiñe para conservar el estilo.</p>
                </div>
            </div>
            <div class="adm-card__body">
                <div class="adm-form-grid">
                    <x-admin.field
                        name="cta_banner_image"
                        label="Imagen de fondo"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        hint="JPG, PNG o WebP de hasta 5 MB. Recomendado horizontal y amplio (por ejemplo 1600×700)."
                    />
                    @if(filled($content->cta_banner_image))
                        <div class="adm-field-preview">
                            <img src="{{ $content->cta_banner_image }}" alt="Vista previa del banner final" loading="lazy" decoding="async">
                        </div>
                        <label class="adm-check" for="cta_banner_image_remove">
                            <input id="cta_banner_image_remove" type="checkbox" name="cta_banner_image_remove" value="1">
                            <span class="adm-check__box" aria-hidden="true"><x-admin.icon name="check" :size="13" /></span>
                            <span class="adm-check__label">Quitar imagen</span>
                        </label>
                    @endif
                </div>
            </div>
        </section>

        <section class="adm-card adm-content-section" id="seccion-grupos" data-content-section>
            <div class="adm-card__head">
                <div class="adm-card__head-icon">
                    <x-admin.icon name="image" :size="19" />
                </div>
                <div>
                    <h2 class="adm-card__title">Hero de grupos</h2>
                    <p class="adm-card__subtitle">Imagen de fondo de la cabecera de /grupos. Si no se elige ninguna, se usa la imagen por defecto del diseño.</p>
                </div>
            </div>
            <div class="adm-card__body">
                <div class="adm-form-grid">
                    <x-admin.field
                        name="grupos_hero_image"
                        label="Imagen de la cabecera"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        hint="JPG, PNG o WebP de hasta 5 MB. Recomendado horizontal y amplio (por ejemplo 1920×1000); el texto se superpone a la izquierda."
                    />
                    @if(filled($content->grupos_hero_image))
                        <div class="adm-field-preview">
                            <img src="{{ $content->grupos_hero_image }}" alt="Vista previa de la cabecera de grupos" loading="lazy" decoding="async">
                        </div>
                        <label class="adm-check" for="grupos_hero_image_remove">
                            <input id="grupos_hero_image_remove" type="checkbox" name="grupos_hero_image_remove" value="1">
                            <span class="adm-check__box" aria-hidden="true"><x-admin.icon name="check" :size="13" /></span>
                            <span class="adm-check__label">Quitar imagen</span>
                        </label>
                    @endif
                </div>
            </div>
        </section>

        <section class="adm-card adm-content-section" id="seccion-logo" data-content-section>
            <div class="adm-card__head">
                <div class="adm-card__head-icon">
                    <x-admin.icon name="image" :size="19" />
                </div>
                <div>
                    <h2 class="adm-card__title">Logotipo</h2>
                    <p class="adm-card__subtitle">Archivo de la marca que se muestra en la cabecera de la web (site-header__brand-mark) y en la barra lateral del panel (adm-brand__mark, visible por ejemplo en el calendario).</p>
                </div>
            </div>
            <div class="adm-card__body">
                <div class="adm-form-grid">
                    <x-admin.field
                        name="brand_logo"
                        label="Archivo del logotipo"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        hint="JPG, PNG o WebP de hasta 5 MB. Recomendado cuadrado y con fondo transparente (por ejemplo 300×300). Sin archivo, se usa el logotipo por defecto."
                    />
                    <div class="adm-field-preview">
                        <img src="{{ filled($content->brand_logo) ? $content->brand_logo : '/images/amaranta-logo.png' }}" alt="Logotipo actual" loading="lazy" decoding="async">
                    </div>
                    @if(filled($content->brand_logo))
                        <label class="adm-check" for="brand_logo_remove">
                            <input id="brand_logo_remove" type="checkbox" name="brand_logo_remove" value="1">
                            <span class="adm-check__box" aria-hidden="true"><x-admin.icon name="check" :size="13" /></span>
                            <span class="adm-check__label">Quitar logotipo (volver al de diseño)</span>
                        </label>
                    @endif
                </div>
            </div>
        </section>

        <div class="adm-form-actions adm-form-actions--sticky">
            <button type="submit" class="adm-btn" data-variant="primary">
                <x-admin.icon name="save" :size="16" />
                Guardar contenido
            </button>
            <span class="adm-form-actions__hint">Los cambios se publican al guardar.</span>
        </div>
    </form>
</div>
@endsection
