@extends('layouts.admin')

@section('title', 'Galería · Amaranta Gótico')
@section('crumb', 'Galería')

@section('content')
<x-admin.page-head
    eyebrow="Gestión"
    title="Galería"
    subtitle="Las fotografías que dan vida al carrusel de la portada."
>
    <x-slot:actions>
        <a href="/" target="_blank" rel="noopener" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="external" :size="16" />
            Ver portada
        </a>
        <a href="#nueva-foto" class="adm-btn" data-variant="primary">
            <x-admin.icon name="plus" :size="16" />
            Subir foto
        </a>
    </x-slot:actions>
</x-admin.page-head>

<div class="adm-split adm-split--form-first">
    <section class="adm-card" data-gallery-block>
        <div class="adm-toolbar">
            <label class="adm-search">
                <x-admin.icon name="search" :size="16" />
                <input type="search" placeholder="Buscar por pie de foto…" data-gallery-search autocomplete="off">
            </label>
            <span class="adm-count"><strong data-gallery-count>{{ $images->count() }}</strong> fotos</span>
        </div>

        @if($images->isEmpty())
            <x-admin.empty icon="image" title="La galería está vacía" text="Sube la primera fotografía para empezar a construir el carrusel.">
                <x-slot:actions>
                    <a href="#nueva-foto" class="adm-btn" data-variant="primary">
                        <x-admin.icon name="image-plus" :size="16" />
                        Subir foto
                    </a>
                </x-slot:actions>
            </x-admin.empty>
        @else
            <div class="adm-gallery" data-gallery-grid>
                @foreach($images as $image)
                    <figure class="adm-gallery__item" data-gallery-item data-search="{{ $image->caption }}">
                        <div class="adm-gallery__media">
                            <img src="{{ $image->image_url }}" alt="{{ $image->caption ?: 'Foto de la galería' }}" loading="lazy" decoding="async">
                            <div class="adm-gallery__overlay">
                                <span class="adm-gallery__order">#{{ $image->display_order }}</span>
                                <div class="adm-gallery__actions">
                                    <a href="/admin/galeria?edit={{ $image->id }}#nueva-foto" class="adm-icon-btn adm-icon-btn--sm adm-icon-btn--glass" title="Editar foto">
                                        <x-admin.icon name="edit" :size="15" />
                                    </a>
                                    <form method="POST" action="/admin/galeria/{{ $image->id }}"
                                          data-confirm="Se eliminará esta fotografía de la galería. Esta acción no se puede deshacer."
                                          data-confirm-title="Eliminar foto"
                                          data-confirm-label="Eliminar foto">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="adm-icon-btn adm-icon-btn--sm adm-icon-btn--glass" data-tone="danger" title="Eliminar foto">
                                            <x-admin.icon name="trash" :size="15" />
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <figcaption>
                            <strong>{{ $image->caption ?: 'Sin pie de foto' }}</strong>
                            <small>Orden {{ $image->display_order }}</small>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
            <div data-gallery-empty hidden>
                <x-admin.empty icon="search" title="No hay fotos con ese pie" text="Prueba con otras palabras." />
            </div>
        @endif
    </section>

    <aside class="adm-split__side" id="nueva-foto">
        <div class="adm-card adm-card--form">
            <div class="adm-card__head">
                <div>
                    <h2 class="adm-card__title">{{ $editing->exists ? 'Editar foto' : 'Nueva foto' }}</h2>
                    <p class="adm-card__subtitle">{{ $editing->exists ? 'Cambia la imagen o su pie de foto.' : 'Añade una imagen al carrusel de portada.' }}</p>
                </div>
                @if($editing->exists)
                    <a href="/admin/galeria" class="adm-icon-btn adm-icon-btn--sm" title="Cancelar edición">
                        <x-admin.icon name="x" :size="15" />
                    </a>
                @endif
            </div>

            <form method="POST" action="/admin/galeria" enctype="multipart/form-data" class="adm-card__body">
                @csrf
                @if($editing->exists)<input type="hidden" name="id" value="{{ $editing->id }}">@endif

                @if($errors->any())
                    <div class="adm-form-errors" role="alert">
                        @foreach($errors->all() as $formError)
                            <p class="adm-error">{{ $formError }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="adm-field">
                    <label for="image">Imagen</label>
                    <input id="image" type="file" name="image" class="adm-file-input"
                           accept="image/png,image/jpeg,image/webp,image/gif"
                           data-preview-input="#gallery-image-preview"
                           @if(! $editing->exists) required @endif>
                    <p class="adm-hint">Recomendado: horizontal, mínimo 1600 px de ancho · máximo 20 MB.</p>
                    <div class="adm-preview" id="gallery-image-preview" data-preview-container @if(! filled($editing->image_url)) hidden @endif>
                        <img src="{{ $editing->image_url ?: '' }}" alt="Vista previa" data-preview-image loading="lazy" decoding="async">
                    </div>
                </div>

                <div class="adm-form-grid">
                    <x-admin.field name="caption" label="Pie de foto" :value="old('caption', $editing->caption)" placeholder="Ej. La brasa encendida" />
                    <x-admin.field name="display_order" label="Orden" type="number" :value="old('display_order', $editing->display_order ?? 0)" hint="Menor número, antes aparece." />
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="adm-btn" data-variant="primary">
                        <x-admin.icon name="save" :size="16" />
                        {{ $editing->exists ? 'Guardar cambios' : 'Subir foto' }}
                    </button>
                    @if($editing->exists)
                        <a href="/admin/galeria" class="adm-btn" data-variant="ghost">Cancelar</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="adm-tip">
            <x-admin.icon name="camera" :size="17" />
            <p>Las fotos se muestran a pantalla completa en la portada. Usa imágenes nítidas y bien iluminadas.</p>
        </div>
    </aside>
</div>
@endsection
