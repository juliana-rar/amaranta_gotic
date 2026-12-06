@extends('layouts.admin')

@section('title', 'Reservas · Amaranta Gótico')
@section('crumb', 'Reservas')

@section('content')
<x-admin.page-head
    eyebrow="Gestión"
    title="Reservas"
    subtitle="Consulta las solicitudes recibidas, confirma mesas y controla la ocupación prevista."
>
    <x-slot:actions>
        <a href="/reservar" target="_blank" rel="noopener" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="external" :size="16" />
            Ver formulario público
        </a>
    </x-slot:actions>
</x-admin.page-head>

<div class="adm-stats adm-stats--compact">
    <article class="adm-stat" data-tone="warning">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="alert" :size="18" /></span>
        </div>
        <div class="adm-stat__value">{{ $stats['pending'] }}</div>
        <div class="adm-stat__label">Pendientes</div>
    </article>
    <article class="adm-stat" data-tone="success">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="check-circle" :size="18" /></span>
        </div>
        <div class="adm-stat__value">{{ $stats['confirmed'] }}</div>
        <div class="adm-stat__label">Confirmadas</div>
    </article>
    <article class="adm-stat" data-tone="info">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="calendar" :size="18" /></span>
        </div>
        <div class="adm-stat__value">{{ $stats['today'] }}</div>
        <div class="adm-stat__label">Reservas hoy</div>
    </article>
    <article class="adm-stat" data-tone="accent">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="users" :size="18" /></span>
        </div>
        <div class="adm-stat__value">{{ $stats['upcoming_guests'] }}</div>
        <div class="adm-stat__label">Comensales próximos</div>
    </article>
</div>

<div class="adm-card" data-table-block>
    <div class="adm-toolbar">
        <label class="adm-search">
            <x-admin.icon name="search" :size="16" />
            <input type="search" placeholder="Buscar por nombre, teléfono o comentario…" data-table-search autocomplete="off">
        </label>

        <label class="adm-select-wrap">
            <x-admin.icon name="filter" :size="15" />
            <select class="adm-select adm-select--sm" data-row-filter="status" aria-label="Filtrar por estado">
                <option value="">Todos los estados</option>
                <option value="pendiente">Pendientes</option>
                <option value="confirmada">Confirmadas</option>
                <option value="cancelada">Canceladas</option>
                <option value="completada">Completadas</option>
            </select>
        </label>

        <label class="adm-select-wrap">
            <x-admin.icon name="calendar" :size="15" />
            <select class="adm-select adm-select--sm" data-row-filter="scope" aria-label="Filtrar por fecha">
                <option value="">Todas las fechas</option>
                <option value="today">Hoy</option>
                <option value="upcoming">Próximas</option>
                <option value="past">Anteriores</option>
            </select>
        </label>

        <span class="adm-count"><strong data-table-count>{{ $reservations->count() }}</strong> reservas</span>
    </div>

    @if($reservations->isEmpty())
        <x-admin.empty icon="calendar" title="Todavía no hay reservas" text="Las solicitudes del formulario público aparecerán aquí automáticamente." />
    @else
        <div class="adm-table-scroll">
            <table class="adm-table" data-table>
                <thead>
                    <tr>
                        <th data-sort="date">Fecha <x-admin.icon name="sort" :size="12" /></th>
                        <th data-sort="text">Cliente <x-admin.icon name="sort" :size="12" /></th>
                        <th data-sort="number">Personas <x-admin.icon name="sort" :size="12" /></th>
                        <th>Detalles</th>
                        <th data-sort="text">Estado <x-admin.icon name="sort" :size="12" /></th>
                        <th class="adm-table__actions-head">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reservations as $reservation)
                        @php
                            $dateKey = $reservation->date->toDateString();
                            $scope = $dateKey === $today ? 'today' : ($dateKey > $today ? 'upcoming' : 'past');
                        @endphp
                        <tr data-row
                            data-status="{{ $reservation->status }}"
                            data-scope="{{ $scope }}"
                            data-search="{{ $reservation->customer_name }} {{ $reservation->phone }} {{ $reservation->comments }}">
                            <td data-sort-value="{{ $dateKey }} {{ $reservation->time }}">
                                <div class="adm-datecell">
                                    <span class="adm-datecell__day">{{ $reservation->date->format('d') }}</span>
                                    <span class="adm-datecell__month">{{ mb_substr(day_names()[$reservation->date->dayOfWeekIso - 1], 0, 3) }}</span>
                                    @if($scope === 'today')<span class="adm-datecell__tag">Hoy</span>@endif
                                </div>
                                <span class="adm-table__sub">{{ substr((string) $reservation->time, 0, 5) }} h</span>
                            </td>
                            <td>
                                <div class="adm-person">
                                    <span class="adm-avatar adm-avatar--sm">{{ mb_strtoupper(mb_substr($reservation->customer_name, 0, 1)) }}</span>
                                    <div>
                                        <strong>{{ $reservation->customer_name }}</strong>
                                        <small>
                                            @if($reservation->phone)
                                                <a href="tel:{{ $reservation->phone }}">{{ $reservation->phone }}</a>
                                            @else
                                                Sin teléfono
                                            @endif
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td data-sort-value="{{ $reservation->party_size }}">
                                <span class="adm-people">{{ $reservation->party_size }}</span>
                                @if($reservation->children_count || $reservation->high_chair_count)
                                    <span class="adm-table__sub">
                                        {{ $reservation->children_count }} niños · {{ $reservation->high_chair_count }} sillas altas
                                    </span>
                                @endif
                            </td>
                            <td class="adm-table__details">
                                {{ $reservation->comments ?: '—' }}
                            </td>
                            <td data-sort-value="{{ $reservation->status }}">
                                <form method="POST" action="{{ route('admin.reservations.status', $reservation) }}" class="adm-status-form">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="adm-select adm-select--sm adm-status-select" data-autosubmit aria-label="Cambiar estado de la reserva">
                                        @foreach(['pendiente' => 'Pendiente', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada', 'completada' => 'Completada'] as $value => $label)
                                            <option value="{{ $value }}" @selected($reservation->status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="adm-sr-only">Actualizar estado</button>
                                </form>
                            </td>
                            <td>
                                <div class="adm-row-actions">
                                    @if($reservation->phone)
                                        <a href="tel:{{ $reservation->phone }}" class="adm-icon-btn adm-icon-btn--sm" title="Llamar a {{ $reservation->customer_name }}">
                                            <x-admin.icon name="phone" :size="15" />
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('admin.reservations.destroy', $reservation) }}"
                                          data-confirm="Se eliminará la reserva de {{ $reservation->customer_name }} del {{ $reservation->date->format('d/m/Y') }}. Esta acción no se puede deshacer."
                                          data-confirm-title="Eliminar reserva"
                                          data-confirm-label="Eliminar reserva">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="adm-icon-btn adm-icon-btn--sm" data-tone="danger" title="Eliminar reserva">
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
            <x-admin.empty icon="search" title="No hay reservas con esos filtros" text="Prueba cambiando la búsqueda o el estado seleccionado." />
        </div>
    @endif
</div>
@endsection
