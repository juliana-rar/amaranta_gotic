@extends('layouts.admin')

@section('title', 'Opiniones · Amaranta Gótico')
@section('crumb', 'Opiniones')

@section('content')
<x-admin.page-head
    eyebrow="Gestión"
    title="Opiniones"
    subtitle="Gestiona las reseñas que se muestran en la portada: impórtalas desde Google Maps o añádelas a mano, y elige cuáles son visibles."
>
    <x-slot:actions>
        <a href="/" target="_blank" rel="noopener" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="external" :size="16" />
            Ver portada
        </a>
        <form method="POST" action="{{ route('admin.testimonials.import') }}">
            @csrf
            <button type="submit" class="adm-btn" data-variant="secondary" @unless($googleConfigured) title="Configura la clave API y el Place ID en Contenido web para importar" @endunless>
                <x-admin.icon name="download" :size="16" />
                Importar de Google
            </button>
        </form>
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
                <input type="search" placeholder="Buscar por autor, texto u origen…" data-table-search autocomplete="off">
            </label>
            <span class="adm-count"><strong data-table-count>{{ $testimonials->count() }}</strong> opiniones</span>
        </div>

        @if($testimonials->isEmpty())
            <x-admin.empty icon="message" title="Todavía no hay opiniones" text="Importa tus reseñas de Google Maps o añade la primera manualmente.">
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
                            <th data-sort="number">Valoración <x-admin.icon name="sort" :size="12" /></th>
                            <th data-sort="text">Origen <x-admin.icon name="sort" :size="12" /></th>
                            <th data-sort="number">Orden <x-admin.icon name="sort" :size="12" /></th>
                            <th data-sort="text">Visible <x-admin.icon name="sort" :size="12" /></th>
                            <th class="adm-table__actions-head">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($testimonials as $testimonial)
                            <tr data-row
                                data-search="{{ $testimonial->author_name }} {{ $testimonial->quote }} {{ $testimonial->source }}"
                                data-active="{{ $editing->id === $testimonial->id ? 'true' : 'false' }}">
                                <td data-sort-value="{{ $testimonial->author_name }}">
                                    <div class="adm-person">
                                        <span class="adm-avatar adm-avatar--sm">{{ mb_strtoupper(mb_substr($testimonial->author_name, 0, 2)) }}</span>
                                        <div>
                                            <strong>{{ $testimonial->author_name }}</strong>
                                            <small>{{ $testimonial->published_at ? $testimonial->published_at->format('d/m/Y') : 'Sin fecha' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="adm-table__quote" data-sort-value="{{ $testimonial->quote }}">
                                    «{{ \Illuminate\Support\Str::limit($testimonial->quote, 110) }}»
                                </td>
                                <td data-sort-value="{{ $testimonial->rating ?? 0 }}">
                                    @if($testimonial->rating)
                                        <span class="adm-stars" title="{{ $testimonial->rating }} de 5">{{ str_repeat('★', $testimonial->rating) }}{{ str_repeat('☆', 5 - $testimonial->rating) }}</span>
                                    @else
                                        <span class="adm-muted">—</span>
                                    @endif
                                </td>
                                <td data-sort-value="{{ $testimonial->source }}">
                                    @if($testimonial->source === 'google')
                                        <span class="adm-badge" data-tone="info"><span class="adm-badge__dot"></span>Google</span>
                                    @else
                                        <span class="adm-badge" data-tone="neutral"><span class="adm-badge__dot"></span>Manual</span>
                                    @endif
                                </td>
                                <td data-sort-value="{{ $testimonial->display_order }}">{{ $testimonial->display_order }}</td>
                                <td data-sort-value="{{ $testimonial->is_visible ? 1 : 0 }}">
                                    <form method="POST" action="{{ route('admin.testimonials.toggle', $testimonial) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="adm-toggle {{ $testimonial->is_visible ? 'is-on' : '' }}" title="{{ $testimonial->is_visible ? 'Visible en la web (pulsa para ocultar)' : 'Oculta (pulsa para mostrar)' }}">
                                            <span class="adm-toggle__dot"></span>
                                            <span class="adm-toggle__label">{{ $testimonial->is_visible ? 'Sí' : 'No' }}</span>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <div class="adm-row-actions">
                                        @if($testimonial->source_url)
                                            <a href="{{ $testimonial->source_url }}" target="_blank" rel="noopener" class="adm-icon-btn adm-icon-btn--sm" title="Ver reseña original">
                                                <x-admin.icon name="external" :size="15" />
                                            </a>
                                        @endif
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
                    <p class="adm-card__subtitle">{{ $editing->exists ? 'Modifica el texto, la valoración o su visibilidad.' : 'Añade una reseña manual o importa desde Google y ajústala aquí.' }}</p>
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
                @if($editing->exists && $editing->source === 'google')<input type="hidden" name="source" value="google">@endif

                <div class="adm-form-grid">
                    <x-admin.field name="author_name" label="Nombre" :value="$editing->author_name" placeholder="Ej. Marta G." required />
                    <x-admin.field name="display_order" label="Orden" type="number" :value="$editing->display_order ?? 0" min="0" />
                </div>

                <x-admin.field name="quote" label="Opinión" type="textarea" :value="$editing->quote" placeholder="Escribe la opinión del cliente…" rows="5" required />

                <div class="adm-form-grid">
                    <x-admin.field name="rating" label="Valoración (1-5)" type="number" :value="$editing->rating" min="1" max="5" placeholder="5" />
                    <x-admin.field name="source_url" label="Enlace (opcional)" type="url" :value="$editing->source_url" placeholder="https://maps.google.com/…" />
                </div>

                <label class="adm-check">
                    <input type="hidden" name="is_visible" value="0">
                    <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $editing->exists ? $editing->is_visible : true))>
                    <span class="adm-check__box" aria-hidden="true"><x-admin.icon name="check" :size="13" /></span>
                    <span class="adm-check__label">Mostrar en la web</span>
                </label>

                @if($editing->exists && $editing->source === 'google')
                    <p class="adm-hint">Importada desde Google{{ $editing->published_at ? ' · '.$editing->published_at->format('d/m/Y') : '' }}. Puedes editar el texto y elegir si se muestra.</p>
                @endif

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

        <div class="adm-card adm-card--form" style="margin-top:16px">
            <div class="adm-card__head">
                <div>
                    <h2 class="adm-card__title">Google Maps</h2>
                    <p class="adm-card__subtitle">Conecta tu ficha para importar reseñas.</p>
                </div>
            </div>
            <div class="adm-card__body">
                <dl class="adm-kv">
                    <div><dt>Place ID</dt><dd>{{ $site->google_place_id ?: 'No configurado' }}</dd></div>
                    <div><dt>Clave API</dt><dd>{{ filled(config('services.google.maps_api_key')) ? 'Configurada' : 'No configurada (.env)' }}</dd></div>
                    @if(filled($site->google_rating))
                        <div><dt>Valoración Google</dt><dd>{{ number_format((float) $site->google_rating, 1, ',', '.') }} ★ @if($site->google_rating_count)({{ $site->google_rating_count }})@endif</dd></div>
                    @endif
                </dl>
                <p class="adm-hint" style="margin-top:10px">1) Pon tu <strong>Place ID</strong> en <a class="adm-link" href="/admin/contenido#seccion-6">Contenido web → Google Maps / Reseñas</a>. 2) Añade <code>GOOGLE_MAPS_API_KEY=...</code> en el <code>.env</code> (Google Cloud → Places API). 3) Pulsa “Importar de Google”.</p>
                <p class="adm-hint" style="margin-top:8px">Nota: la API de Google devuelve hasta 5 reseñas “más relevantes”. Puedes ocultar/mostrar cada una y también añadir reseñas a mano.</p>
                @if($site->google_maps_url)
                    <p style="margin-top:10px"><a class="adm-link" href="{{ $site->google_maps_url }}" target="_blank" rel="noopener">Abrir ficha en Google Maps ↗</a></p>
                @endif
            </div>
        </div>

        <div class="adm-tip">
            <x-admin.icon name="star" :size="17" />
            <p>Solo se muestran en la portada las opiniones marcadas como visibles.</p>
        </div>
    </aside>
</div>
@endsection
