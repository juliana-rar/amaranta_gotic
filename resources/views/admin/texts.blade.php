@extends('layouts.admin')

@section('title', 'Textos de la web · Amaranta Gótico')
@section('crumb', 'Textos de la web')

@section('content')
@php
    $grouped = [];
    foreach ($definitions as $definition) {
        $grouped[$definition['group']][] = $definition;
    }
@endphp

<x-admin.page-head
    eyebrow="Contenido"
    title="Textos de la web"
    subtitle="Ajusta las palabras, etiquetas y mensajes que aparecen en la web pública."
>
    <x-slot:actions>
        <a href="/" target="_blank" rel="noopener" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="external" :size="16" />
            Ver la web
        </a>
    </x-slot:actions>
</x-admin.page-head>

<div class="adm-content-layout">
    <aside class="adm-content-nav adm-content-nav--filters" aria-label="Grupos de textos">
        <span class="adm-content-nav__label">Grupos</span>
        <label class="adm-search adm-search--nav">
            <x-admin.icon name="search" :size="15" />
            <input type="search" placeholder="Buscar texto…" data-text-search autocomplete="off">
        </label>
        <button type="button" class="adm-content-nav__item" data-text-filter="all" data-active="true">
            <x-admin.icon name="list" :size="16" />
            <span>Todos</span>
            <span class="adm-content-nav__count">{{ count($definitions) }}</span>
        </button>
        @foreach($grouped as $group => $items)
            <button type="button" class="adm-content-nav__item" data-text-filter="{{ $group }}">
                <x-admin.icon name="type" :size="16" />
                <span>{{ $group }}</span>
                <span class="adm-content-nav__count">{{ count($items) }}</span>
            </button>
        @endforeach
    </aside>

    <form method="POST" action="/admin/textos" class="adm-form" data-texts>
        @csrf

        @foreach($grouped as $group => $items)
            <section class="adm-card adm-content-section" data-text-group="{{ $group }}">
                <div class="adm-card__head">
                    <div class="adm-card__head-icon"><x-admin.icon name="type" :size="19" /></div>
                    <div>
                        <h2 class="adm-card__title">{{ $group }}</h2>
                        <p class="adm-card__subtitle">{{ count($items) }} textos editables</p>
                    </div>
                </div>
                <div class="adm-card__body">
                    <div class="adm-form-grid">
                        @foreach($items as $definition)
                            <x-admin.field
                                :name="'texts.'.$definition['key']"
                                :label="$definition['label']"
                                :type="$definition['multiline'] ? 'textarea' : 'text'"
                                :value="$values[$definition['key']] ?? $definition['value']"
                            />
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach

        <div class="adm-texts-empty" data-texts-empty hidden>
            <x-admin.empty icon="search" title="No hay textos con esa búsqueda" text="Prueba con otra palabra o selecciona otro grupo." />
        </div>

        <div class="adm-form-actions adm-form-actions--sticky">
            <button type="submit" class="adm-btn" data-variant="primary">
                <x-admin.icon name="save" :size="16" />
                Guardar textos
            </button>
            <span class="adm-form-actions__hint">Si dejas un campo vacío, se mostrará su clave interna.</span>
        </div>
    </form>
</div>
@endsection
