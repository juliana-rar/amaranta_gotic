@extends('layouts.admin')

@section('title', 'Clientes · Amaranta Gótico')
@section('crumb', 'Clientes')

@section('content')
<x-admin.page-head
    eyebrow="Relaciones"
    title="Clientes"
    subtitle="Consulta quién reserva, cuántas veces ha venido y todas sus fechas registradas."
>
    <x-slot:actions>
        <a href="/admin/calendario" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="list" :size="16" />
            Ver reservas
        </a>
        <a href="/admin/calendario" class="adm-btn" data-variant="primary">
            <x-admin.icon name="calendar" :size="16" />
            Abrir calendario
        </a>
    </x-slot:actions>
</x-admin.page-head>

<div class="adm-card" data-table-block>
    <div class="adm-toolbar">
        <label class="adm-search">
            <x-admin.icon name="search" :size="16" />
            <input type="search" placeholder="Buscar por nombre o teléfono…" data-table-search autocomplete="off">
        </label>

        <label class="adm-select-wrap">
            <x-admin.icon name="filter" :size="15" />
            <select class="adm-select adm-select--sm" data-row-filter="segment" aria-label="Filtrar clientes">
                <option value="">Todos los clientes</option>
                <option value="repeat">Recurrentes (2 o más)</option>
                <option value="upcoming">Con reservas próximas</option>
            </select>
        </label>

        <span class="adm-count"><strong data-table-count>{{ $clients->count() }}</strong> clientes</span>
    </div>

    @if($clients->isEmpty())
        <x-admin.empty icon="users" title="Todavía no hay clientes" text="Cuando se reciba la primera reserva, aquí aparecerá el historial de cada comensal." />
    @else
        <div class="adm-table-scroll">
            <table class="adm-table adm-table--clients" data-table>
                <thead>
                    <tr>
                        <th data-sort="text">Cliente <x-admin.icon name="sort" :size="12" /></th>
                        <th data-sort="number">Reservas <x-admin.icon name="sort" :size="12" /></th>
                        <th data-sort="number">Comensales <x-admin.icon name="sort" :size="12" /></th>
                        <th data-sort="text">Última reserva <x-admin.icon name="sort" :size="12" /></th>
                        <th>Historial</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($clients as $client)
                        @php($initials = collect(explode(' ', trim((string) $client['name'])))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode(''))
                        <tr data-row
                            data-segment="{{ $client['total'] >= 2 ? 'repeat' : 'single' }} {{ $client['upcoming'] > 0 ? 'upcoming' : '' }}"
                            data-search="{{ $client['name'] }} {{ $client['phone'] }}">
                            <td>
                                <div class="adm-person">
                                    <span class="adm-avatar adm-avatar--sm">{{ mb_strtoupper($initials ?: mb_substr($client['name'], 0, 1)) }}</span>
                                    <div>
                                        <button type="button" class="adm-client-open" data-client-open
                                                data-client-name="{{ $client['name'] }}"
                                                data-client-phone="{{ $client['phone'] }}"
                                                data-client-total="{{ $client['total'] }}"
                                                data-client-guests="{{ $client['guests'] }}"
                                                data-client-past="{{ $client['past'] }}"
                                                data-client-upcoming="{{ $client['upcoming'] }}"
                                                data-client-cancelled="{{ $client['cancelled'] }}"
                                                data-client-children="{{ $client['children'] }}"
                                                data-client-high-chairs="{{ $client['high_chairs'] }}"
                                                data-client-first="{{ $client['first_date']->format('Y-m-d') }}"
                                                data-client-last="{{ $client['last_date']->format('Y-m-d') }}"
                                                data-client-pending="{{ $client['status_counts']['pendiente'] }}"
                                                data-client-confirmed="{{ $client['status_counts']['confirmada'] }}"
                                                data-client-completed="{{ $client['status_counts']['completada'] }}"
                                                data-client-reservations="{{ $client['reservations']->map(fn ($reservation) => [
                                                    'date' => $reservation->date->format('Y-m-d'),
                                                    'time' => substr((string) $reservation->time, 0, 5),
                                                    'party_size' => $reservation->party_size,
                                                    'children_count' => $reservation->children_count,
                                                    'high_chair_count' => $reservation->high_chair_count,
                                                    'status' => $reservation->status,
                                                    'comments' => $reservation->comments,
                                                ])->values()->toJson() }}">
                                            <strong>{{ $client['name'] }}</strong>
                                            <x-admin.icon name="arrow-up-right" :size="12" />
                                        </button>
                                        <small>
                                            @if($client['phone'])
                                                <a href="tel:{{ $client['phone'] }}">{{ $client['phone'] }}</a>
                                            @else
                                                Sin teléfono
                                            @endif
                                        </small>
                                    </div>
                                </div>
                                @if($client['upcoming'] > 0)
                                    <span class="adm-client-tag">
                                        <x-admin.icon name="calendar" :size="11" />
                                        {{ $client['upcoming'] }} próxima{{ $client['upcoming'] === 1 ? '' : 's' }}
                                    </span>
                                @endif
                            </td>
                            <td data-sort-value="{{ $client['total'] }}">
                                <span class="adm-client-count">{{ $client['total'] }}</span>
                                <span class="adm-table__sub">{{ $client['total'] === 1 ? 'vez' : 'veces' }}</span>
                            </td>
                            <td data-sort-value="{{ $client['guests'] }}">
                                <span class="adm-people">{{ $client['guests'] }}</span>
                                <span class="adm-table__sub">en total</span>
                            </td>
                            <td data-sort-value="{{ $client['last_date']->toDateString() }}">
                                <span class="adm-client-last">{{ $client['last_date']->format('d/m/Y') }}</span>
                                <span class="adm-table__sub"><x-admin.status :status="$client['last_status']" /></span>
                            </td>
                            <td>
                                <details class="adm-history">
                                    <summary>
                                        <x-admin.icon name="clock" :size="13" />
                                        Ver fechas ({{ $client['total'] }})
                                    </summary>
                                    <div class="adm-history__panel">
                                        <div class="adm-history__range">
                                            Primera: {{ $client['first_date']->format('d/m/Y') }} · Última: {{ $client['last_date']->format('d/m/Y') }}
                                        </div>
                                        <ul>
                                            @foreach($client['reservations'] as $reservation)
                                                <li class="adm-history__item">
                                                    <span class="adm-history__date">{{ $reservation->date->format('d/m/Y') }}</span>
                                                    <span class="adm-history__time">{{ substr((string) $reservation->time, 0, 5) }}</span>
                                                    <span class="adm-history__party">{{ $reservation->party_size }} pers.</span>
                                                    <x-admin.status :status="$reservation->status" />
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div data-table-empty hidden>
            <x-admin.empty icon="search" title="No hay clientes con esos filtros" text="Prueba cambiando la búsqueda o el tipo de cliente seleccionado." />
        </div>
    @endif
</div>

<div class="adm-client-modal" data-client-modal hidden>
    <div class="adm-client-modal__backdrop" data-client-modal-close></div>
    <section class="adm-client-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="adm-client-modal-title" tabindex="-1">
        <button type="button" class="adm-icon-btn adm-client-modal__close" data-client-modal-close aria-label="Cerrar ficha del cliente">
            <x-admin.icon name="x" :size="18" />
        </button>
        <div class="adm-client-modal__identity">
            <span class="adm-avatar adm-avatar--lg" data-client-avatar></span>
            <div class="adm-client-modal__identity-text">
                <span class="adm-eyebrow">Ficha del cliente</span>
                <h2 id="adm-client-modal-title" data-client-title></h2>
                <a data-client-phone></a>
            </div>
        </div>
        <div class="adm-client-modal__stats">
            <div><strong data-client-total></strong><span>Reservas</span></div>
            <div><strong data-client-past></strong><span>Pasadas</span></div>
            <div><strong data-client-upcoming></strong><span>Próximas</span></div>
            <div><strong data-client-guests></strong><span>Comensales acumulados</span></div>
        </div>
        <div class="adm-client-modal__summary">
            <div><span>Primera reserva</span><strong data-client-first></strong></div>
            <div><span>Última reserva</span><strong data-client-last></strong></div>
            <div><span>Canceladas</span><strong data-client-cancelled></strong></div>
            <div><span>Niños · tronas</span><strong><span data-client-children></span> · <span data-client-high-chairs></span></strong></div>
        </div>
        <div class="adm-client-modal__statuses" aria-label="Reservas por estado">
            <span class="adm-badge" data-tone="warning"><span class="adm-badge__dot"></span>Pendientes <strong data-client-pending></strong></span>
            <span class="adm-badge" data-tone="success"><span class="adm-badge__dot"></span>Confirmadas <strong data-client-confirmed></strong></span>
            <span class="adm-badge" data-tone="info"><span class="adm-badge__dot"></span>Completadas <strong data-client-completed></strong></span>
        </div>
        <section class="adm-client-modal__history">
            <div class="adm-client-modal__history-head"><h3>Historial completo</h3><span data-client-history-count></span></div>
            <ol data-client-reservations-list></ol>
        </section>
    </section>
</div>
@endsection
