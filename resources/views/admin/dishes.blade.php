@extends('layouts.admin')

@section('title', 'Carta · Amaranta Gótico')
@section('crumb', 'Carta')

@section('content')
<x-admin.page-head
    eyebrow="Gestión"
    title="Carta"
    subtitle="Organiza los platos, sus precios y las fotografías que se muestran en la web."
>
    <x-slot:actions>
        <a href="/menu" target="_blank" rel="noopener" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="external" :size="16" />
            Ver carta pública
        </a>
        <a href="#nuevo-plato" class="adm-btn" data-variant="primary">
            <x-admin.icon name="plus" :size="16" />
            Nuevo plato
        </a>
    </x-slot:actions>
</x-admin.page-head>

<div class="adm-split adm-split--form-first">
    <section class="adm-card" data-table-block>
        <div class="adm-toolbar">
            <label class="adm-search">
                <x-admin.icon name="search" :size="16" />
                <input type="search" placeholder="Buscar por plato, categoría o descripción…" data-table-search autocomplete="off">
            </label>
            <span class="adm-count"><strong data-table-count>{{ $dishes->count() }}</strong> platos</span>
        </div>

        @if($dishes->isEmpty())
            <x-admin.empty icon="utensils" title="La carta está vacía" text="Añade tu primer plato desde el formulario lateral.">
                <x-slot:actions>
                    <a href="#nuevo-plato" class="adm-btn" data-variant="primary">
                        <x-admin.icon name="plus" :size="16" />
                        Añadir plato
                    </a>
                </x-slot:actions>
            </x-admin.empty>
        @else
            <div class="adm-table-scroll">
                <table class="adm-table" data-table>
                    <thead>
                        <tr>
                            <th data-sort="text">Plato <x-admin.icon name="sort" :size="12" /></th>
                            <th data-sort="text">Categoría <x-admin.icon name="sort" :size="12" /></th>
                            <th data-sort="number">Precio <x-admin.icon name="sort" :size="12" /></th>
                            <th data-sort="number">Orden <x-admin.icon name="sort" :size="12" /></th>
                            <th>Inicio</th>
                            <th class="adm-table__actions-head">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dishes as $dish)
                            <tr data-row
                                data-search="{{ $dish->title }} {{ $dish->category }} {{ $dish->description }}"
                                data-active="{{ $editing->id === $dish->id ? 'true' : 'false' }}">
                                <td data-sort-value="{{ $dish->title }}">
                                    <div class="adm-media">
                                        @if(filled($dish->image_url))
                                            <img src="{{ $dish->image_url }}" alt="" class="adm-media__thumb">
                                        @else
                                            <span class="adm-media__thumb adm-media__thumb--empty"><x-admin.icon name="utensils" :size="16" /></span>
                                        @endif
                                        <div class="adm-media__text">
                                            <strong>{{ $dish->title }}</strong>
                                            <small>{{ \Illuminate\Support\Str::limit($dish->description ?: 'Sin descripción', 58) }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if(filled($dish->category))
                                        <span class="adm-tag">{{ $dish->category }}</span>
                                    @else
                                        <span class="adm-muted">—</span>
                                    @endif
                                </td>
                                <td data-sort-value="{{ (float) preg_replace('/[^0-9,.]/', '', str_replace(',', '.', (string) $dish->price_text)) }}">
                                    <span class="adm-price">{{ $dish->price_text ?: '—' }}</span>
                                </td>
                                <td data-sort-value="{{ $dish->display_order }}">{{ $dish->display_order }}</td>
                                <td>
                                    @if($dish->show_on_home)
                                        <span class="adm-badge" data-tone="success"><span class="adm-badge__dot"></span>Destacado</span>
                                    @else
                                        <span class="adm-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="adm-row-actions">
                                        <a href="/admin/platos?edit={{ $dish->id }}#nuevo-plato" class="adm-icon-btn adm-icon-btn--sm" title="Editar {{ $dish->title }}">
                                            <x-admin.icon name="edit" :size="15" />
                                        </a>
                                        <form method="POST" action="/admin/platos/{{ $dish->id }}"
                                              data-confirm="Se eliminará «{{ $dish->title }}» de la carta. Esta acción no se puede deshacer."
                                              data-confirm-title="Eliminar plato"
                                              data-confirm-label="Eliminar plato">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="adm-icon-btn adm-icon-btn--sm" data-tone="danger" title="Eliminar {{ $dish->title }}">
                                                <x-admin.icon name="trash" :size="15" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div data-table-empty hidden>
                <x-admin.empty icon="search" title="No hay platos con esa búsqueda" text="Prueba con otro nombre o categoría." />
            </div>
        @endif
    </section>

    <aside class="adm-split__side" id="nuevo-plato">
        <div class="adm-card adm-card--form">
            <div class="adm-card__head">
                <div>
                    <h2 class="adm-card__title">{{ $editing->exists ? 'Editar plato' : 'Nuevo plato' }}</h2>
                    <p class="adm-card__subtitle">{{ $editing->exists ? 'Modifica los datos y guarda los cambios.' : 'Completa los datos para publicarlo en la carta.' }}</p>
                </div>
                @if($editing->exists)
                    <a href="/admin/platos" class="adm-icon-btn adm-icon-btn--sm" title="Cancelar edición">
                        <x-admin.icon name="x" :size="15" />
                    </a>
                @endif
            </div>

            <form method="POST" action="/admin/platos" enctype="multipart/form-data" class="adm-card__body">
                @csrf
                @if($editing->exists)<input type="hidden" name="id" value="{{ $editing->id }}">@endif

                <div class="adm-form-grid">
                    <x-admin.field name="title" label="Título" :value="$editing->title" placeholder="Ej. Arroz de brasa" required />
                    <x-admin.field name="category" label="Categoría" :value="$editing->category" placeholder="Brasa, arroces…" />
                    <x-admin.field name="price_text" label="Precio" :value="$editing->price_text" placeholder="24 €" />
                    <x-admin.field name="display_order" label="Orden" type="number" :value="$editing->display_order ?? 0" hint="Los números menores aparecen antes." />
                </div>

                <x-admin.field name="description" label="Descripción" type="textarea" :value="$editing->description" placeholder="Ingredientes, elaboración, alérgenos…" rows="4" />

                <div class="adm-field">
                    <label for="image">Fotografía</label>
                    <input id="image" type="file" name="image" class="adm-file-input"
                           accept="image/png,image/jpeg,image/webp,image/gif"
                           data-preview-input="#dish-image-preview">
                    <p class="adm-hint">JPG, PNG, WEBP o GIF · máximo 5 MB.</p>
                    <div class="adm-preview" id="dish-image-preview" data-preview-container @if(! filled($editing->image_url)) hidden @endif>
                        <img src="{{ $editing->image_url ?: '' }}" alt="Vista previa" data-preview-image>
                    </div>
                </div>

                <div class="adm-field">
                    <x-admin.field name="show_on_home" label="Mostrar este plato en la portada" type="checkbox" :value="$editing->show_on_home" />
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="adm-btn" data-variant="primary">
                        <x-admin.icon name="save" :size="16" />
                        {{ $editing->exists ? 'Guardar cambios' : 'Añadir plato' }}
                    </button>
                    @if($editing->exists)
                        <a href="/admin/platos" class="adm-btn" data-variant="ghost">Cancelar</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="adm-tip">
            <x-admin.icon name="sparkles" :size="17" />
            <p>Los platos destacados aparecen en la portada. Mantén las descripciones breves y apetecibles.</p>
        </div>
    </aside>
</div>
@endsection
