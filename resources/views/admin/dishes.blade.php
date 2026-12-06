@extends('layouts.admin')

@section('title', 'Carta · Amaranta Gótico')
@section('crumb', 'Carta')

@section('content')
@php
    $dishCategories = $dishes->pluck('category')->filter(fn ($category) => filled($category))
        ->map(fn ($category) => trim($category))
        ->unique(fn ($category) => mb_strtolower($category))
        ->sort()
        ->values();
    $dishCategoryCounts = $dishes->groupBy(fn ($dish) => mb_strtolower(trim((string) $dish->category)))->map->count();
    $uncategorizedDishes = $dishes->filter(fn ($dish) => blank($dish->category))->count();
@endphp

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
        @if($dishes->isNotEmpty())
            <div class="adm-dish-categories" role="group" aria-label="Filtrar platos por categoría" data-category-chips>
                <span class="adm-dish-categories__label">Categorías</span>
                <div class="adm-dish-categories__list">
                    <button type="button" class="adm-dish-category is-active" data-row-filter-chip data-filter-key="category" data-filter-value="" aria-pressed="true">
                        Todas <span>{{ $dishes->count() }}</span>
                    </button>
                    @foreach($dishCategories as $category)
                        <button type="button" class="adm-dish-category" data-row-filter-chip data-filter-key="category" data-filter-value="{{ $category }}" aria-pressed="false">
                            {{ $category }} <span>{{ $dishCategoryCounts->get(mb_strtolower($category), 0) }}</span>
                        </button>
                    @endforeach
                    @if($uncategorizedDishes > 0)
                        <button type="button" class="adm-dish-category" data-row-filter-chip data-filter-key="category" data-filter-value="__uncategorized__" aria-pressed="false">
                            Sin categoría <span>{{ $uncategorizedDishes }}</span>
                        </button>
                    @endif
                </div>
            </div>
        @endif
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
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dishes as $dish)
                            <tr data-row data-dish-row
                                data-dish-id="{{ $dish->id }}"
                                data-dish-title="{{ $dish->title }}"
                                data-dish-category="{{ $dish->category }}"
                                data-dish-price="{{ $dish->price_text }}"
                                data-dish-order="{{ $dish->display_order }}"
                                data-dish-description="{{ $dish->description }}"
                                data-dish-image="{{ $dish->image_url }}"
                                data-dish-home="{{ $dish->show_on_home ? '1' : '0' }}"
                                data-category="{{ filled($dish->category) ? trim($dish->category) : '__uncategorized__' }}"
                                data-dish-delete-url="{{ route('admin.dishes.destroy', $dish) }}"
                                data-search="{{ $dish->title }} {{ $dish->category }} {{ $dish->description }}"
                                data-active="{{ $editing->id === $dish->id ? 'true' : 'false' }}">
                                <td data-sort-value="{{ $dish->title }}">
                                    <button type="button" class="adm-media adm-dish-open" data-dish-open aria-haspopup="dialog" aria-label="Ver {{ $dish->title }}">
                                        @if(filled($dish->image_url))
                                            <img src="{{ $dish->image_url }}" alt="" class="adm-media__thumb" loading="lazy" decoding="async">
                                        @else
                                            <span class="adm-media__thumb adm-media__thumb--empty"><x-admin.icon name="utensils" :size="16" /></span>
                                        @endif
                                        <span class="adm-media__text">
                                            <strong>{{ $dish->title }}</strong>
                                            <small>{{ \Illuminate\Support\Str::limit($dish->description ?: 'Sin descripción', 58) }}</small>
                                        </span>
                                    </button>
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
                    <h2 class="adm-card__title">Nuevo plato</h2>
                    <p class="adm-card__subtitle">Completa los datos para publicarlo en la carta.</p>
                </div>
            </div>

            <form method="POST" action="/admin/platos" enctype="multipart/form-data" class="adm-card__body">
                @csrf

                <div class="adm-form-grid">
                    <x-admin.field name="title" label="Título" placeholder="Ej. Arroz de brasa" required />
                    <x-admin.field name="category" label="Categoría" placeholder="Brasa, arroces…" />
                    <x-admin.field name="price_text" label="Precio" placeholder="24 €" />
                    <x-admin.field name="display_order" label="Orden" type="number" :value="0" hint="Los números menores aparecen antes." />
                </div>

                <x-admin.field name="description" label="Descripción" type="textarea" placeholder="Ingredientes, elaboración, alérgenos…" rows="4" />

                <div class="adm-field">
                    <label for="image">Fotografía</label>
                    <input id="image" type="file" name="image" class="adm-file-input"
                           accept="image/png,image/jpeg,image/webp,image/gif"
                           data-preview-input="#dish-image-preview">
                    <p class="adm-hint">JPG, PNG, WEBP o GIF · máximo 5 MB.</p>
                    <div class="adm-preview" id="dish-image-preview" data-preview-container hidden>
                        <img src="" alt="Vista previa" data-preview-image loading="lazy" decoding="async">
                    </div>
                </div>

                <div class="adm-field">
                    <x-admin.field name="show_on_home" label="Mostrar este plato en la portada" type="checkbox" />
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="adm-btn" data-variant="primary">
                        <x-admin.icon name="save" :size="16" />
                        Añadir plato
                    </button>
                </div>
            </form>
        </div>

        <div class="adm-tip">
            <x-admin.icon name="sparkles" :size="17" />
        </div>
    </aside>
</div>

<div class="adm-dish-modal" data-dish-modal data-auto-open-id="{{ $editing->exists ? $editing->id : '' }}" data-has-edit-errors="{{ $errors->any() && old('_dish_modal_edit') ? 'true' : 'false' }}" hidden>
    <button type="button" class="adm-dish-modal__backdrop" data-dish-close aria-label="Cerrar ficha del plato"></button>
    <section class="adm-dish-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="adm-dish-modal-title" tabindex="-1">
        <button type="button" class="adm-icon-btn adm-dish-modal__close" data-dish-close aria-label="Cerrar ficha"><x-admin.icon name="x" :size="18" /></button>
        <div class="adm-dish-modal__details" data-dish-details>
            <div class="adm-dish-modal__hero">
                <div class="adm-dish-modal__image" data-dish-image-wrap hidden><img src="" alt="" data-dish-image-preview></div>
                <span class="adm-dish-modal__image adm-dish-modal__image--empty" data-dish-image-empty><x-admin.icon name="utensils" :size="25" /></span>
            </div>
            <span class="adm-eyebrow" data-dish-category></span>
            <h2 id="adm-dish-modal-title" data-dish-title></h2>
            <p class="adm-dish-modal__description" data-dish-description></p>
            <div class="adm-dish-modal__facts">
                <div><small>Precio</small><strong data-dish-price></strong></div>
                <div><small>Orden</small><strong data-dish-order></strong></div>
                <div><small>Portada</small><strong data-dish-home></strong></div>
            </div>
            <div class="adm-dish-modal__actions">
                <button type="button" class="adm-btn" data-variant="secondary" data-dish-edit><x-admin.icon name="edit" :size="15" />Editar plato</button>
                <form method="POST" data-dish-delete-form data-confirm="Se eliminará este plato de la carta. Esta acción no se puede deshacer." data-confirm-title="Eliminar plato" data-confirm-label="Eliminar plato">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="adm-btn" data-variant="danger"><x-admin.icon name="trash" :size="15" />Eliminar</button>
                </form>
            </div>
        </div>

        <form method="POST" action="/admin/platos" enctype="multipart/form-data" class="adm-dish-modal__form" data-dish-edit-form hidden>
            @csrf
            <input type="hidden" name="id" value="{{ $editing->id }}" data-dish-edit-id>
            <input type="hidden" name="_dish_modal_edit" value="1">
            <span class="adm-eyebrow">Editar carta</span>
            <h2 id="adm-dish-edit-title" data-dish-edit-heading>Editar plato</h2>
            <div class="adm-form-grid">
                <label class="adm-field"><span>Título</span><input class="adm-input" name="title" value="{{ old('title', $editing->title) }}" data-dish-field="title" required maxlength="200"></label>
                <label class="adm-field"><span>Categoría</span><input class="adm-input" name="category" value="{{ old('category', $editing->category) }}" data-dish-field="category" maxlength="100"></label>
                <label class="adm-field"><span>Precio</span><input class="adm-input" name="price_text" value="{{ old('price_text', $editing->price_text) }}" data-dish-field="price_text" maxlength="40"></label>
                <label class="adm-field"><span>Orden</span><input class="adm-input" name="display_order" type="number" value="{{ old('display_order', $editing->display_order ?? 0) }}" data-dish-field="display_order"></label>
                <label class="adm-field adm-field--full"><span>Descripción</span><textarea class="adm-textarea" name="description" data-dish-field="description" rows="4">{{ old('description', $editing->description) }}</textarea></label>
                <label class="adm-field adm-field--full"><span>Fotografía</span><input type="file" name="image" class="adm-file-input" accept="image/png,image/jpeg,image/webp,image/gif" data-preview-input="#adm-dish-edit-preview"><small class="adm-hint">JPG, PNG, WEBP o GIF · máximo 5 MB.</small><div class="adm-preview" id="adm-dish-edit-preview" data-preview-container hidden><img src="{{ $editing->image_url ?: '' }}" alt="Vista previa del plato" data-preview-image loading="lazy" decoding="async"></div></label>
                <label class="adm-field adm-field--full adm-dish-modal__featured"><input type="hidden" name="show_on_home" value="0"><input type="checkbox" name="show_on_home" value="1" data-dish-field="show_on_home" @checked(old('show_on_home', $editing->show_on_home))><span>Mostrar este plato en la portada</span></label>
            </div>
            <div class="adm-dish-modal__actions">
                <button type="button" class="adm-btn" data-variant="ghost" data-dish-edit-cancel>Cancelar</button>
                <button type="submit" class="adm-btn" data-variant="primary"><x-admin.icon name="save" :size="15" />Guardar cambios</button>
            </div>
        </form>
    </section>
</div>
@endsection
