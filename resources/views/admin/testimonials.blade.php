@extends('layouts.admin')

@section('title', 'Opiniones · Amaranta Gótico')
@section('crumb', 'Opiniones')

@section('content')
<x-admin.page-head
    eyebrow="Gestión"
    title="Opiniones"
    subtitle="Frases de los comensales que refuerzan la confianza en la web."
>
    <x-slot:actions>
        <a href="/" target="_blank" rel="noopener" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="external" :size="16" />
            Ver portada
        </a>
        <a href="#nueva-opinion" class="adm-btn" data-variant="primary">
            <x-admin.icon name="plus" :size="16" />
            Nueva opinión
        </a>
    </x-slot:actions>
</x-admin.page-head>

<div class="adm-split">
    <section class="adm-card" data-table-block>
        <div class="adm-toolbar">
            <label class="adm-search">
                <x-admin.icon name="search" :size="16" />
                <input type="search" placeholder="Buscar por autor o texto…" data-table-search autocomplete="off">
            </label>
            <span class="adm-count"><strong data-table-count>{{ $testimonials->count() }}</strong> opiniones</span>
        </div>

        @if($testimonials->isEmpty())
            <x-admin.empty icon="message" title="Todavía no hay opiniones" text="Añade la primera frase de un cliente para mostrarla en la portada.">
                <x-slot:actions>
                    <a href="#nueva-opinion" class="adm-btn" data-variant="primary">
                        <x-admin.icon name="plus" :size="16" />
                        Añadir opinión
                    </a>
                </x-slot:actions>
            </x-admin.empty>
        @else
            <div class="adm-table-scroll">
                <table class="adm-table" data-table>
                    <thead>
                        <tr>
                            <th data-sort="text">Autor <x-admin.icon name="sort" :size="12" /></th>
                            <th data-sort="text">Opinión <x-admin.icon name="sort" :size="12" /></th>
                            <th data-sort="number">Orden <x-admin.icon name="sort" :size="12" /></th>
                            <th class="adm-table__actions-head">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($testimonials as $testimonial)
                            <tr data-row
                                data-search="{{ $testimonial->author_name }} {{ $testimonial->quote }}"
                                data-active="{{ $editing->id === $testimonial->id ? 'true' : 'false' }}">
                                <td data-sort-value="{{ $testimonial->author_name }}">
                                    <div class="adm-person">
                                        <span class="adm-avatar adm-avatar--sm">{{ mb_strtoupper(mb_substr($testimonial->author_name, 0, 2)) }}</span>
                                        <div>
                                            <strong>{{ $testimonial->author_name }}</strong>
                                            <small>Comensal</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="adm-table__quote" data-sort-value="{{ $testimonial->quote }}">
                                    «{{ \Illuminate\Support\Str::limit($testimonial->quote, 110) }}»
                                </td>
                                <td data-sort-value="{{ $testimonial->display_order }}">{{ $testimonial->display_order }}</td>
                                <td>
                                    <div class="adm-row-actions">
                                        <a href="/admin/testimonios?edit={{ $testimonial->id }}#nueva-opinion" class="adm-icon-btn adm-icon-btn--sm" title="Editar opinión de {{ $testimonial->author_name }}">
                                            <x-admin.icon name="edit" :size="15" />
                                        </a>
                                        <form method="POST" action="/admin/testimonios/{{ $testimonial->id }}"
                                              data-confirm="Se eliminará la opinión de {{ $testimonial->author_name }}. Esta acción no se puede deshacer."
                                              data-confirm-title="Eliminar opinión"
                                              data-confirm-label="Eliminar opinión">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="adm-icon-btn adm-icon-btn--sm" data-tone="danger" title="Eliminar opinión">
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
                <x-admin.empty icon="search" title="No hay opiniones con esa búsqueda" text="Prueba con otro nombre o palabra." />
            </div>
        @endif
    </section>

    <aside class="adm-split__side" id="nueva-opinion">
        <div class="adm-card adm-card--form">
            <div class="adm-card__head">
                <div>
                    <h2 class="adm-card__title">{{ $editing->exists ? 'Editar opinión' : 'Nueva opinión' }}</h2>
                    <p class="adm-card__subtitle">{{ $editing->exists ? 'Modifica el texto o el autor.' : 'Una frase breve y cercana funciona mejor.' }}</p>
                </div>
                @if($editing->exists)
                    <a href="/admin/testimonios" class="adm-icon-btn adm-icon-btn--sm" title="Cancelar edición">
                        <x-admin.icon name="x" :size="15" />
                    </a>
                @endif
            </div>

            <form method="POST" action="/admin/testimonios" class="adm-card__body">
                @csrf
                @if($editing->exists)<input type="hidden" name="id" value="{{ $editing->id }}">@endif

                <div class="adm-form-grid">
                    <x-admin.field name="author_name" label="Nombre" :value="$editing->author_name" placeholder="Ej. Marta G." required />
                    <x-admin.field name="display_order" label="Orden" type="number" :value="$editing->display_order ?? 0" />
                </div>

                <x-admin.field name="quote" label="Opinión" type="textarea" :value="$editing->quote" placeholder="Escribe la opinión del cliente…" rows="5" required />

                <div class="adm-form-actions">
                    <button type="submit" class="adm-btn" data-variant="primary">
                        <x-admin.icon name="save" :size="16" />
                        {{ $editing->exists ? 'Guardar cambios' : 'Añadir opinión' }}
                    </button>
                    @if($editing->exists)
                        <a href="/admin/testimonios" class="adm-btn" data-variant="ghost">Cancelar</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="adm-tip">
            <x-admin.icon name="star" :size="17" />
            <p>Las opiniones se muestran en la portada. Evita frases demasiado largas para mantener la elegancia visual.</p>
        </div>
    </aside>
</div>
@endsection
