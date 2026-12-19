@extends('layouts.admin')

@section('title', 'Orígenes de reserva · Amaranta Gótico')
@section('crumb', 'Orígenes de reserva')

@section('content')
<x-admin.page-head
    eyebrow="Calendario"
    title="Orígenes de reserva"
    subtitle="Canales desde los que llegan las reservas: web, teléfono, Google Maps, Groupon…"
>
    <x-slot:actions>
        <a href="{{ route('admin.calendar') }}" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="calendar" :size="16" />
            Volver al calendario
        </a>
        <a href="#nuevo-origen" class="adm-btn" data-variant="primary">
            <x-admin.icon name="plus" :size="16" />
            Nuevo origen
        </a>
    </x-slot:actions>
</x-admin.page-head>

<div class="adm-split">
    <section class="adm-card" data-table-block>
        <div class="adm-toolbar">
            <label class="adm-search">
                <x-admin.icon name="search" :size="16" />
                <input type="search" placeholder="Buscar origen…" data-table-search autocomplete="off">
            </label>
            <span class="adm-count"><strong data-table-count>{{ $origins->count() }}</strong> orígenes</span>
        </div>

        @if($origins->isEmpty())
            <x-admin.empty icon="globe" title="Todavía no hay orígenes" text="Crea el primer canal (web, teléfono…) para saber de dónde llega cada reserva.">
                <x-slot:actions>
                    <a href="#nuevo-origen" class="adm-btn" data-variant="primary">
                        <x-admin.icon name="plus" :size="16" />
                        Crear origen
                    </a>
                </x-slot:actions>
            </x-admin.empty>
        @else
            <div class="adm-table-scroll">
                <table class="adm-table" data-table>
                    <thead>
                        <tr>
                            <th data-sort="text">Origen <x-admin.icon name="sort" :size="12" /></th>
                            <th data-sort="number">Reservas <x-admin.icon name="sort" :size="12" /></th>
                            <th data-sort="text">Estado <x-admin.icon name="sort" :size="12" /></th>
                            <th class="adm-table__actions-head">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($origins as $origin)
                            <tr data-row
                                data-search="{{ $origin->name }}"
                                data-active="{{ $editing->exists && $editing->id === $origin->id ? 'true' : 'false' }}">
                                <td data-sort-value="{{ $origin->name }}">
                                    <span class="adm-origin-cell">
                                        <span class="adm-origin-cell__color" style="--origin-color: {{ $origin->color }}" aria-hidden="true"></span>
                                        <div>
                                            <strong>{{ $origin->name }}</strong>
                                            <small>/{{ $origin->slug }}</small>
                                        </div>
                                    </span>
                                </td>
                                <td data-sort-value="{{ $origin->reservations_count }}">{{ $origin->reservations_count }}</td>
                                <td data-sort-value="{{ $origin->is_active ? '0' : '1' }}">
                                    @if($origin->is_active)
                                        <span class="adm-badge" data-tone="success"><span class="adm-badge__dot"></span>Activo</span>
                                    @else
                                        <span class="adm-badge" data-tone="neutral"><span class="adm-badge__dot"></span>Inactivo</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="adm-row-actions">
                                        <a href="{{ route('admin.calendar.origins', ['edit' => $origin->id]) }}#nuevo-origen" class="adm-icon-btn adm-icon-btn--sm" title="Editar origen {{ $origin->name }}">
                                            <x-admin.icon name="edit" :size="15" />
                                        </a>
                                        <form method="POST" action="{{ route('admin.calendar.origins.destroy', $origin) }}"
                                              data-confirm="Se eliminará el origen «{{ $origin->name }}». Las reservas que tengan este origen quedarán sin origen. Esta acción no se puede deshacer."
                                              data-confirm-title="Eliminar origen"
                                              data-confirm-label="Eliminar origen">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="adm-icon-btn adm-icon-btn--sm" data-tone="danger" title="Eliminar origen">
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
                <x-admin.empty icon="search" title="No hay orígenes con esa búsqueda" text="Prueba con otro nombre." />
            </div>
        @endif
    </section>

    <aside class="adm-split__side" id="nuevo-origen">
        <div class="adm-card adm-card--form">
            <div class="adm-card__head">
                <div>
                    <h2 class="adm-card__title">{{ $editing->exists ? 'Editar origen' : 'Nuevo origen' }}</h2>
                    <p class="adm-card__subtitle">{{ $editing->exists ? 'Modifica el nombre o el color del canal.' : 'Ej. Web, Teléfono, Google Maps, Groupon, WhatsApp…' }}</p>
                </div>
                @if($editing->exists)
                    <a href="{{ route('admin.calendar.origins') }}" class="adm-icon-btn adm-icon-btn--sm" title="Cancelar edición">
                        <x-admin.icon name="x" :size="15" />
                    </a>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.calendar.origins.store') }}" class="adm-card__body">
                @csrf
                @if($editing->exists)<input type="hidden" name="id" value="{{ $editing->id }}">@endif

                <div class="adm-form-grid">
                    <x-admin.field name="name" label="Nombre" :value="$editing->name" placeholder="Ej. Groupon" required />
                    <x-admin.field name="color" label="Color" type="color" :value="$editing->exists ? $editing->color : '#64748b'" hint="Etiqueta con la que se pinta en el calendario." />
                </div>

                <x-admin.field name="is_active" label="Activo (se ofrece al crear o editar reservas)" type="checkbox" :value="$editing->is_active ? '1' : ''" hint="Si lo desactivas, sigue visible en las reservas antiguas pero deja de aparecer en los formularios." />

                <div class="adm-form-actions">
                    <button type="submit" class="adm-btn" data-variant="primary">
                        <x-admin.icon name="save" :size="16" />
                        {{ $editing->exists ? 'Guardar cambios' : 'Añadir origen' }}
                    </button>
                    @if($editing->exists)
                        <a href="{{ route('admin.calendar.origins') }}" class="adm-btn" data-variant="ghost">Cancelar</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="adm-tip">
            <x-admin.icon name="globe" :size="17" />
            <p>Las reservas hechas desde la web se marcan solas como «Web». Las que llegan por teléfono, Maps o Groupon se asignan al crearlas o editándolas desde el calendario.</p>
        </div>
    </aside>
</div>
@endsection
