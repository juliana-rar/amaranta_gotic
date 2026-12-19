@extends('layouts.admin')

@section('title', 'Calendario · Amaranta Gótico')
@section('crumb', 'Calendario')

@section('content')
@php($occasionLabels = ['cumpleanos' => 'Cumpleaños', 'aniversario' => 'Aniversario', 'cena_empresa' => 'Cena de empresa', 'celebracion' => 'Celebración', 'comunion' => 'Comunión / bautizo', 'otro' => 'Otro evento'])
@php($originIcons = ['web' => 'globe', 'telefono' => 'phone', 'google-maps' => 'map-pin', 'groupon' => 'tag', 'otro' => 'more-horizontal'])
@php($calendarUrl = fn (array $overrides = []) => route('admin.calendar', array_filter(array_merge($periodQuery, ['estado' => $selectedStatus, 'ocasion' => $selectedOccasion, 'origen' => $selectedOrigin], $overrides))))
@php($weekdayIndexes = $selectedView === 'dia' ? [$days[0]['date']->dayOfWeekIso - 1] : range(0, 6))

<div class="adm-calendar-layout">
    <aside class="adm-calendar-sidebar" aria-label="Herramientas del calendario">
        <button type="button" class="adm-btn adm-calendar-create" data-variant="primary" data-create-reservation-open aria-label="Crear una nueva reserva" title="Crear una nueva reserva">
            <span class="adm-calendar-create__icon"><x-admin.icon name="plus" :size="18" /></span>
            <span class="adm-calendar-create__copy"><strong>Crear reserva</strong></span>
        </button>

        <div class="adm-notif {{ $newCount > 0 ? 'has-new' : '' }}" data-notif>
            <button type="button" class="adm-notif__trigger" data-notif-toggle aria-expanded="false" aria-controls="adm-notif-panel">
                <span class="adm-notif__icon">
                    <x-admin.icon name="bell" :size="18" />
                    <span class="adm-notif__badge" data-notif-badge @if($newCount === 0) hidden @endif>{{ $newCount > 99 ? '99+' : $newCount }}</span>
                </span>
                <span class="adm-notif__copy">
                    <strong>Notificaciones</strong>
                    <small data-notif-label>{{ $newCount > 0 ? $newCount.' reserva(s) nueva(s)' : 'Sin novedades' }}</small>
                </span>
            </button>
            <div class="adm-notif__panel" id="adm-notif-panel" data-notif-panel hidden>
                <div class="adm-notif__head">
                    <strong>Nuevas reservas</strong>
                    <button type="button" class="adm-notif__read" data-notif-read data-url="{{ route('admin.calendar.notifications.read') }}" @if($newCount === 0) hidden @endif>Marcar todas como vistas</button>
                </div>
                <ul class="adm-notif__list" data-notif-list>
                    @foreach($newReservations as $newReservation)
                    <li>
                        <a href="{{ $calendarUrl(['fecha' => $newReservation->date->toDateString()]) }}" data-notif-item data-seen-url="{{ route('admin.calendar.reservations.seen', $newReservation) }}">
                            <i data-status="{{ $newReservation->status }}"></i>
                            <span class="adm-notif__body">
                                <strong>{{ $newReservation->customer_name }}</strong>
                                <small>{{ $newReservation->date->format('d/m/Y') }} · {{ substr((string) $newReservation->time, 0, 5) }} · {{ $newReservation->party_size }} pers.</small>
                            </span>
                        </a>
                    </li>
                    @endforeach
                    <li class="adm-notif__empty" data-notif-empty @if($newCount > 0) hidden @endif>No hay reservas nuevas: todas están vistas.</li>
                </ul>
            </div>
        </div>

        <section class="adm-calendar-side-card adm-calendar-mini" aria-label="Mini calendario">
            <div class="adm-calendar-mini__head">
                <strong>{{ ucfirst($monthStart->translatedFormat('F Y')) }}</strong>
                <div>
                    <a href="{{ $calendarUrl($previousQuery) }}" aria-label="Periodo anterior"><x-admin.icon name="chevron-left" :size="14" /></a>
                    <a href="{{ $calendarUrl($nextQuery) }}" aria-label="Periodo siguiente"><x-admin.icon name="chevron-right" :size="14" /></a>
                </div>
            </div>
            <div class="adm-calendar-mini__grid adm-calendar-mini__weekdays">
                @foreach(['L', 'M', 'X', 'J', 'V', 'S', 'D'] as $dayName)
                    <span>{{ $dayName }}</span>
                @endforeach
            </div>
            <div class="adm-calendar-mini__grid">
                @foreach($miniDays as $miniDay)
                    @php($miniDateKey = $miniDay['date']->toDateString())
                    @if($selectedView === 'mes' && $miniDay['in_month'])
                        <a href="#cal-day-{{ $miniDateKey }}" data-today="{{ $miniDay['is_today'] ? 'true' : 'false' }}">{{ $miniDay['date']->format('j') }}</a>
                    @else
                        @php($miniQuery = $selectedView === 'mes' ? ['vista' => 'mes', 'mes' => $miniDay['date']->format('Y-m')] : ['vista' => $selectedView, 'fecha' => $miniDateKey])
                        <a href="{{ route('admin.calendar', array_filter(array_merge($miniQuery, ['estado' => $selectedStatus, 'ocasion' => $selectedOccasion, 'origen' => $selectedOrigin]))) }}" data-outside="{{ $miniDay['in_month'] ? 'false' : 'true' }}" data-today="{{ $miniDay['is_today'] ? 'true' : 'false' }}">{{ $miniDay['date']->format('j') }}</a>
                    @endif
                @endforeach
            </div>
        </section>

        <section class="adm-calendar-side-card">
            <h2>Estados</h2>
            <nav class="adm-calendar-side-links" aria-label="Filtrar calendario por estado">
                <a href="{{ $calendarUrl(['estado' => null]) }}" data-active="{{ $selectedStatus === '' ? 'true' : 'false' }}"><i data-status="todos"></i>Todos <span>{{ $allMonthCount }}</span></a>
                <a href="{{ $calendarUrl(['estado' => 'pendiente']) }}" data-active="{{ $selectedStatus === 'pendiente' ? 'true' : 'false' }}"><i data-status="pendiente"></i>Pendientes <span>{{ $monthStatusCounts->get('pendiente', 0) }}</span></a>
                <a href="{{ $calendarUrl(['estado' => 'confirmada']) }}" data-active="{{ $selectedStatus === 'confirmada' ? 'true' : 'false' }}"><i data-status="confirmada"></i>Confirmadas <span>{{ $monthStatusCounts->get('confirmada', 0) }}</span></a>
                <a href="{{ $calendarUrl(['estado' => 'cancelada']) }}" data-active="{{ $selectedStatus === 'cancelada' ? 'true' : 'false' }}"><i data-status="cancelada"></i>Canceladas <span>{{ $monthStatusCounts->get('cancelada', 0) }}</span></a>
                <a href="{{ $calendarUrl(['estado' => 'completada']) }}" data-active="{{ $selectedStatus === 'completada' ? 'true' : 'false' }}"><i data-status="completada"></i>Completadas <span>{{ $monthStatusCounts->get('completada', 0) }}</span></a>
            </nav>
        </section>

        <section class="adm-calendar-side-card">
            <h2>Etiquetas de eventos</h2>
            <div class="adm-calendar-side-tags">
                <a href="{{ $calendarUrl(['ocasion' => null]) }}" data-occasion="todos" data-active="{{ $selectedOccasion === '' ? 'true' : 'false' }}">Todas las ocasiones <span>{{ $allMonthCount }}</span></a>
                @foreach($occasionLabels as $occasionValue => $occasionLabel)
                    <a href="{{ $calendarUrl(['ocasion' => $occasionValue]) }}" data-occasion="{{ $occasionValue }}" data-active="{{ $selectedOccasion === $occasionValue ? 'true' : 'false' }}"><x-admin.icon name="{{ $occasionValue === 'aniversario' ? 'star' : ($occasionValue === 'celebracion' ? 'sparkles' : 'tag') }}" :size="14" />{{ $occasionLabel }}<span>{{ $monthOccasionCounts->get($occasionValue, 0) }}</span></a>
                @endforeach
            </div>
        </section>

        <section class="adm-calendar-side-card">
            <h2>Origen de la reserva</h2>
            <div class="adm-calendar-side-tags">
                <a href="{{ $calendarUrl(['origen' => null]) }}" data-active="{{ $selectedOrigin === '' ? 'true' : 'false' }}"><x-admin.icon name="filter" :size="14" />Todos los orígenes <span>{{ $allMonthCount }}</span></a>
                @foreach($origins->where('is_active', true) as $origin)
                    <a href="{{ $calendarUrl(['origen' => $origin->id]) }}" data-origin-filter data-active="{{ $selectedOrigin === $origin->id ? 'true' : 'false' }}" style="--origin-color: {{ $origin->color }}" title="Filtrar por reservas de {{ $origin->name }}"><x-admin.icon name="{{ $originIcons[$origin->slug] ?? 'tag' }}" :size="14" />{{ $origin->name }}<span>{{ $monthOriginCounts->get($origin->id, 0) }}</span></a>
                @endforeach
                <a href="{{ $calendarUrl(['origen' => 'sin']) }}" data-active="{{ $selectedOrigin === 'sin' ? 'true' : 'false' }}"><x-admin.icon name="help" :size="14" />Sin origen <span>{{ $noOriginCount }}</span></a>
                <a href="{{ route('admin.calendar.origins') }}" class="adm-calendar-side-tags__manage" data-origin-manage><x-admin.icon name="settings" :size="14" />Gestionar orígenes<x-admin.icon name="chevron-right" :size="13" /></a>
            </div>
        </section>
    </aside>

    <div class="adm-calendar-main">
<section class="adm-card adm-card--calendar">
    <div class="adm-cal__toolbar">
        <div class="adm-cal__month">
            <h2>{{ $periodTitle }}</h2>
        </div>
        <div class="adm-cal__nav">
            <a href="{{ $calendarUrl($previousQuery) }}" class="adm-icon-btn" title="Periodo anterior" aria-label="Periodo anterior">
                <x-admin.icon name="chevron-left" :size="18" />
            </a>
            <a href="{{ $calendarUrl($todayQuery) }}" class="adm-btn {{ $isCurrentPeriod ? 'is-current' : '' }}" data-variant="ghost">
                Hoy
            </a>
            <a href="{{ $calendarUrl($nextQuery) }}" class="adm-icon-btn" title="Periodo siguiente" aria-label="Periodo siguiente">
                <x-admin.icon name="chevron-right" :size="18" />
            </a>
            <form method="GET" action="{{ route('admin.calendar') }}" class="adm-cal__view-form">
                <input type="hidden" name="fecha" value="{{ $anchorDate->toDateString() }}">
                <input type="hidden" name="mes" value="{{ $monthStart->format('Y-m') }}">
                @if($selectedStatus !== '')<input type="hidden" name="estado" value="{{ $selectedStatus }}">@endif
                @if($selectedOccasion !== '')<input type="hidden" name="ocasion" value="{{ $selectedOccasion }}">@endif
                @if($selectedOrigin !== '')<input type="hidden" name="origen" value="{{ $selectedOrigin }}">@endif
                <div class="adm-cal__dropdown adm-cal__dropdown--view" data-calendar-dropdown data-dropdown-kind="view">
                    <button type="button" class="adm-cal__dropdown-trigger" data-dropdown-trigger aria-haspopup="listbox" aria-expanded="false" aria-label="Cambiar vista del calendario">
                        <span class="adm-cal__dropdown-copy"><strong data-dropdown-current>{{ mb_strtoupper(['mes' => 'Mes', 'semana' => 'Semana', 'dia' => 'Día'][$selectedView]) }}</strong></span>
                        <x-admin.icon name="chevron-down" :size="15" />
                    </button>
                    <input type="hidden" name="vista" value="{{ $selectedView }}" data-dropdown-value>
                    <div class="adm-cal__dropdown-menu" data-dropdown-menu role="listbox" aria-label="Vista del calendario" hidden>
                        @foreach(['mes' => 'Mes', 'semana' => 'Semana', 'dia' => 'Día'] as $viewValue => $viewLabel)
                            <button type="button" role="option" class="adm-cal__dropdown-option" data-calendar-dropdown-option data-value="{{ $viewValue }}" data-label="{{ mb_strtoupper($viewLabel) }}" aria-selected="{{ $selectedView === $viewValue ? 'true' : 'false' }}">{{ $viewLabel }}</button>
                        @endforeach
                    </div>
                </div>
            </form>
            <form method="GET" action="{{ route('admin.calendar') }}" class="adm-cal__filter-form">
                <input type="hidden" name="mes" value="{{ $monthStart->format('Y-m') }}">
                <input type="hidden" name="fecha" value="{{ $anchorDate->toDateString() }}">
                <input type="hidden" name="vista" value="{{ $selectedView }}">
                <input type="hidden" name="ocasion" value="{{ $selectedOccasion }}">
                @if($selectedOrigin !== '')<input type="hidden" name="origen" value="{{ $selectedOrigin }}">@endif
                <div class="adm-cal__dropdown adm-cal__filter" data-calendar-dropdown data-dropdown-kind="status" data-status="{{ $selectedStatus }}">
                    <button type="button" class="adm-cal__dropdown-trigger" data-dropdown-trigger aria-haspopup="listbox" aria-expanded="false" aria-label="Filtrar reservas por estado">
                        <span class="adm-cal__filter-dot" aria-hidden="true"></span>
                        <span class="adm-cal__dropdown-current" data-dropdown-current>{{ ['' => 'Todos los estados', 'pendiente' => 'Pendientes', 'confirmada' => 'Confirmadas', 'cancelada' => 'Canceladas', 'completada' => 'Completadas'][$selectedStatus] }}</span>
                        <x-admin.icon name="chevron-down" :size="15" />
                    </button>
                    <input type="hidden" name="estado" value="{{ $selectedStatus }}" data-dropdown-value>
                    <div class="adm-cal__dropdown-menu" data-dropdown-menu role="listbox" aria-label="Filtrar por estado" hidden>
                        @foreach(['' => 'Todos los estados', 'pendiente' => 'Pendientes', 'confirmada' => 'Confirmadas', 'cancelada' => 'Canceladas', 'completada' => 'Completadas'] as $statusValue => $statusLabel)
                            <button type="button" role="option" class="adm-cal__dropdown-option" data-calendar-dropdown-option data-value="{{ $statusValue }}" data-label="{{ $statusLabel }}" data-status-option="{{ $statusValue ?: 'todos' }}" aria-selected="{{ $selectedStatus === $statusValue ? 'true' : 'false' }}"><i></i>{{ $statusLabel }}</button>
                        @endforeach
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="adm-cal__scroll">
        <div class="adm-cal__inner" data-view="{{ $selectedView }}">
            <div class="adm-cal__weekdays" data-view="{{ $selectedView }}" aria-hidden="true">
                @foreach($weekdayIndexes as $dayIndex)
                    <span>{{ mb_substr(day_names()[$dayIndex], 0, 3) }}</span>
                @endforeach
            </div>

                <div class="adm-cal__grid" data-view="{{ $selectedView }}">
                @foreach($days as $day)
                    @php($dateKey = $day['date']->toDateString())
                    <div class="adm-cal__day"
                         id="cal-day-{{ $dateKey }}"
                         data-outside="{{ $day['in_month'] ? 'false' : 'true' }}"
                         data-today="{{ $day['is_today'] ? 'true' : 'false' }}">
                        <div class="adm-cal__dayhead">
                            <span class="adm-cal__daynum">{{ $day['date']->format('j') }}</span>
                            @if($day['reservations']->isNotEmpty())
                                <span class="adm-cal__count">{{ $day['reservations']->count() }}</span>
                            @endif
                        </div>

                        <div class="adm-cal__chips">
                            @foreach($day['reservations']->take(8) as $reservation)
                                <a href="#reserva-{{ $reservation->id }}"
                                   class="adm-cal__chip"
                                   data-status="{{ $reservation->status }}"
                                   data-reservation-open
                                   data-reservation-name="{{ $reservation->customer_name }}"
                                   data-reservation-phone="{{ $reservation->phone }}"
                                   data-reservation-date="{{ $reservation->date->translatedFormat('l, j \\d\\e F') }}"
                                   data-reservation-date-value="{{ $reservation->date->format('Y-m-d') }}"
                                   data-reservation-time="{{ substr((string) $reservation->time, 0, 5) }}"
                                   data-reservation-party="{{ $reservation->party_size }}"
                                   data-reservation-children="{{ $reservation->children_count }}"
                                   data-reservation-high-chairs="{{ $reservation->high_chair_count }}"
                                   data-reservation-comments="{{ $reservation->comments }}"
                                   data-reservation-occasion="{{ $reservation->occasion }}"
                                   data-reservation-occasion-label="{{ $occasionLabels[$reservation->occasion] ?? '' }}"
                                   data-reservation-origin="{{ $reservation->origin_id }}"
                                   data-reservation-origin-label="{{ $reservation->origin?->name }}"
                                   data-reservation-status="{{ $reservation->status }}"
                                   data-reservation-update-url="{{ route('admin.calendar.reservations.update', $reservation) }}"
                                   data-reservation-status-url="{{ route('admin.calendar.reservations.status', $reservation) }}"
                                   data-reservation-delete-url="{{ route('admin.calendar.reservations.destroy', $reservation) }}"
                                   aria-haspopup="dialog"
                                   title="{{ substr((string) $reservation->time, 0, 5) }} · {{ $reservation->customer_name }} · {{ $reservation->party_size }} personas{{ $reservation->occasion ? ' · '.$occasionLabels[$reservation->occasion] : '' }}{{ $reservation->origin ? ' · '.$reservation->origin->name : '' }}">
                                    <span class="adm-cal__status-dot" aria-hidden="true"></span>
                                    <span class="adm-cal__chiptime">{{ substr((string) $reservation->time, 0, 5) }}</span>
                                    <span class="adm-cal__party-dot" aria-label="{{ $reservation->party_size }} personas" title="{{ $reservation->party_size }} personas"></span>
                                    <span class="adm-cal__chipname">{{ $reservation->customer_name }}</span>
                                    @if($reservation->occasion)
                                        <span class="adm-cal__occasion" data-occasion="{{ $reservation->occasion }}">{{ $occasionLabels[$reservation->occasion] ?? 'Evento' }}</span>
                                    @endif
                                </a>
                            @endforeach

                            @if($day['reservations']->count() > 8)
                                <a href="#agenda-{{ $dateKey }}" class="adm-cal__more">
                                    +{{ $day['reservations']->count() - 4 }} más
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<div class="adm-reservation-modal" data-reservation-modal hidden>
    <div class="adm-reservation-modal__backdrop" data-reservation-close></div>
    <section class="adm-reservation-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="adm-reservation-title" tabindex="-1">
        <div class="adm-reservation-modal__toolbar">
            <button type="button" class="adm-icon-btn" data-reservation-edit-toggle title="Editar información" aria-label="Editar información">
                <x-admin.icon name="edit" :size="17" />
            </button>
            <form method="POST" data-reservation-delete-form data-confirm="Esta reserva se eliminará permanentemente." data-confirm-title="Eliminar reserva" data-confirm-label="Eliminar">
                @csrf
                @method('DELETE')
                <button type="submit" class="adm-icon-btn" data-tone="danger" title="Borrar reserva" aria-label="Borrar reserva">
                    <x-admin.icon name="trash" :size="17" />
                </button>
            </form>
            <a class="adm-icon-btn" data-reservation-call title="Llamar al cliente" aria-label="Llamar al cliente" hidden>
                <x-admin.icon name="phone" :size="17" />
            </a>
            <button type="button" class="adm-icon-btn adm-reservation-modal__close" data-reservation-close aria-label="Cerrar detalle">
            <x-admin.icon name="x" :size="18" />
            </button>
        </div>
        <div class="adm-reservation-modal__statusline">
            <div class="adm-reservation-modal__status" data-modal-status>
                <button type="button" class="adm-reservation-modal__statusbadge" data-modal-status-trigger aria-haspopup="listbox" aria-expanded="false" title="Cambiar estado de la reserva">
                    <span class="adm-reservation-modal__statusdot" data-reservation-status-dot></span>
                    <span class="adm-badge" data-tone="success" data-reservation-badge>
                        <span class="adm-badge__dot"></span>
                        <span data-reservation-status-label>Confirmada</span>
                    </span>
                    <x-admin.icon name="chevron-down" :size="13" class="adm-reservation-modal__statuschevron" />
                </button>
                <div class="adm-reservation-modal__statusmenu" role="listbox" aria-label="Estado de la reserva" data-modal-status-menu hidden>
                    @foreach(['pendiente' => 'Pendiente', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada', 'completada' => 'Completada'] as $statusValue => $statusLabel)
                        <button type="button" role="option" class="adm-reservation-modal__statusoption" data-modal-status-option="{{ $statusValue }}" aria-selected="false"><i aria-hidden="true"></i><span>{{ $statusLabel }}</span></button>
                    @endforeach
                </div>
                <span class="adm-sr-only" data-modal-status-feedback aria-live="polite"></span>
            </div>
        </div>
        <h2 id="adm-reservation-title" data-reservation-title></h2>
        <p class="adm-reservation-modal__when">
            <span data-reservation-date></span>
            <span class="adm-reservation-modal__separator">·</span>
            <strong data-reservation-time></strong>
        </p>
        <form method="POST" class="adm-reservation-edit-form" data-reservation-edit-form hidden>
            @csrf
            @method('PATCH')
            <div class="adm-reservation-edit-form__grid">
                <label class="adm-field"><span>Nombre</span><input class="adm-input" name="customer_name" data-edit-field="customer_name" required maxlength="255"></label>
                <label class="adm-field"><span>Teléfono</span><input class="adm-input" name="phone" data-edit-field="phone" type="tel" maxlength="30"></label>
                <label class="adm-field"><span>Fecha</span><input class="adm-input" name="date" data-edit-field="date" type="date" required></label>
                <label class="adm-field"><span>Hora</span><input class="adm-input" name="time" data-edit-field="time" type="time" required></label>
                <label class="adm-field"><span>Personas</span><input class="adm-input" name="party_size" data-edit-field="party_size" type="number" min="1" max="100" required></label>
                <label class="adm-field"><span>Niños</span><input class="adm-input" name="children_count" data-edit-field="children_count" type="number" min="0" max="100" required></label>
                <label class="adm-field"><span>Tronas</span><input class="adm-input" name="high_chair_count" data-edit-field="high_chair_count" type="number" min="0" max="100" required></label>
                <label class="adm-field"><span>Estado</span><select class="adm-select" name="status" data-edit-field="status" required><option value="pendiente">Pendiente</option><option value="confirmada">Confirmada</option><option value="cancelada">Cancelada</option><option value="completada">Completada</option></select></label>
                <label class="adm-field"><span>Ocasión</span><select class="adm-select" name="occasion" data-edit-field="occasion"><option value="">Sin etiqueta</option>@foreach($occasionLabels as $occasionValue => $occasionLabel)<option value="{{ $occasionValue }}">{{ $occasionLabel }}</option>@endforeach</select></label>
                <label class="adm-field"><span>Origen</span><select class="adm-select" name="origin_id" data-edit-field="origin_id"><option value="">Sin origen</option>@foreach($origins as $origin)<option value="{{ $origin->id }}">{{ $origin->name }}{{ $origin->is_active ? '' : ' (inactivo)' }}</option>@endforeach</select></label>
                <label class="adm-field adm-field--full"><span>Comentarios</span><textarea class="adm-textarea" name="comments" data-edit-field="comments" maxlength="2000"></textarea></label>
            </div>
            <div class="adm-reservation-edit-form__actions">
                <button type="button" class="adm-btn" data-variant="ghost" data-reservation-edit-cancel><x-admin.icon name="x" :size="15" />Cancelar</button>
                <button type="submit" class="adm-btn" data-variant="primary"><x-admin.icon name="check" :size="15" />Guardar cambios</button>
            </div>
        </form>
        <div class="adm-reservation-modal__details">
            <div class="adm-reservation-modal__row" data-reservation-phone-row>
                <span class="adm-reservation-modal__icon"><x-admin.icon name="phone" :size="17" /></span>
                <a data-reservation-phone></a>
            </div>
            <div class="adm-reservation-modal__row">
                <span class="adm-reservation-modal__icon"><x-admin.icon name="users" :size="17" /></span>
                <span data-reservation-guests></span>
            </div>
            <div class="adm-reservation-modal__row" data-reservation-occasion-row hidden>
                <span class="adm-reservation-modal__icon"><x-admin.icon name="tag" :size="17" /></span>
                <span data-reservation-occasion-label></span>
            </div>
            <div class="adm-reservation-modal__row" data-reservation-origin-row hidden>
                <span class="adm-reservation-modal__icon"><x-admin.icon name="globe" :size="17" /></span>
                <span data-reservation-origin-label></span>
            </div>
            <div class="adm-reservation-modal__row" data-reservation-extras-row hidden>
                <span class="adm-reservation-modal__icon"><x-admin.icon name="user" :size="17" /></span>
                <span data-reservation-extras></span>
            </div>
            <div class="adm-reservation-modal__row adm-reservation-modal__notes" data-reservation-notes-row hidden>
                <span class="adm-reservation-modal__icon"><x-admin.icon name="message" :size="17" /></span>
                <span data-reservation-notes></span>
            </div>
        </div>
    </section>
</div>

<section class="adm-card adm-card--reservations-list">
    <div class="adm-card__head">
        @if($reservations->isNotEmpty())
            <div class="adm-reservations-filters" data-reservations-filter>
                <div class="adm-reservations-filters__field">
                    <span class="adm-reservations-filters__label">Desde la fecha</span>
                    <div class="adm-cal__dropdown adm-reservations-filters__dropdown" data-filter-dropdown data-dropdown-kind="date">
                        <button type="button" class="adm-cal__dropdown-trigger" data-dropdown-trigger aria-haspopup="dialog" aria-expanded="false">
                            <x-admin.icon name="calendar" :size="14" />
                            <span class="adm-cal__dropdown-current" data-dropdown-current>Todas las fechas</span>
                            <x-admin.icon name="chevron-down" :size="14" />
                        </button>
                        <input type="hidden" value="" data-reservations-date data-dropdown-value>
                        <div class="adm-filter-picker" data-filter-menu hidden>
                            <div class="adm-filter-picker__head">
                                <button type="button" class="adm-icon-btn" data-filter-prev aria-label="Mes anterior"><x-admin.icon name="chevron-left" :size="15" /></button>
                                <strong data-filter-month></strong>
                                <button type="button" class="adm-icon-btn" data-filter-next aria-label="Mes siguiente"><x-admin.icon name="chevron-right" :size="15" /></button>
                            </div>
                            <div class="adm-filter-picker__weekdays" aria-hidden="true"><span>L</span><span>M</span><span>X</span><span>J</span><span>V</span><span>S</span><span>D</span></div>
                            <div class="adm-filter-picker__days" data-filter-days></div>
                            <div class="adm-filter-picker__foot">
                                <button type="button" class="adm-btn" data-variant="ghost" data-filter-reset>Quitar fecha</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="adm-reservations-filters__field">
                    <span class="adm-reservations-filters__label">Hora</span>
                    <div class="adm-cal__dropdown adm-reservations-filters__dropdown" data-filter-dropdown data-dropdown-kind="time">
                        <button type="button" class="adm-cal__dropdown-trigger" data-dropdown-trigger aria-haspopup="listbox" aria-expanded="false">
                            <x-admin.icon name="clock" :size="14" />
                            <span class="adm-cal__dropdown-current" data-dropdown-current>Todas las horas</span>
                            <x-admin.icon name="chevron-down" :size="14" />
                        </button>
                        <input type="hidden" value="" data-reservations-time data-dropdown-value>
                        <div class="adm-cal__dropdown-menu adm-filter-menu" data-filter-menu role="listbox" aria-label="Hora de la reserva" hidden>
                            @for($filterHour = 0; $filterHour < 24; $filterHour++)
                                <button type="button" role="option" class="adm-cal__dropdown-option" data-filter-option data-value="{{ sprintf('%02d:00', $filterHour) }}" aria-selected="false">{{ sprintf('%02d:00', $filterHour) }} – {{ sprintf('%02d:59', $filterHour) }}</button>
                            @endfor
                        </div>
                    </div>
                </div>

                <label><span>Cliente</span><input type="search" placeholder="Buscar cliente" aria-label="Buscar reservas por cliente" data-reservations-client autocomplete="off"></label>
                <button type="button" class="adm-reservations-filters__clear" data-reservations-clear>Limpiar</button>
                <div class="adm-reservations-filters__export adm-cal__dropdown" data-export-dropdown>
                    <button type="button" class="adm-reservations-filters__clear adm-reservations-filters__export-trigger" data-export-trigger aria-haspopup="menu" aria-expanded="false">
                        <x-admin.icon name="download" :size="14" /><span>Descargar</span><x-admin.icon name="chevron-down" :size="13" />
                    </button>
                    <div class="adm-cal__dropdown-menu adm-export-menu" data-export-menu role="menu" aria-label="Formato de descarga" hidden>
                        <button type="button" class="adm-cal__dropdown-option" role="menuitem" data-export-format="csv"><x-admin.icon name="file-text" :size="14" />CSV — Excel / Google Sheets</button>
                        <button type="button" class="adm-cal__dropdown-option" role="menuitem" data-export-format="xls"><x-admin.icon name="file" :size="14" />Excel (.xls)</button>
                    </div>
                    <span class="adm-sr-only" data-export-feedback aria-live="polite"></span>
                </div>
            </div>

            <div class="adm-reservations-pager" data-reservations-pager hidden>
                <p class="adm-reservations-pager__summary" data-reservations-summary aria-live="polite"></p>
                <div class="adm-reservations-pager__controls">
                    <label class="adm-reservations-pager__size">
                        <span>Por página</span>
                        <select class="adm-select adm-select--sm" data-reservations-per-page aria-label="Reservas por página">
                            <option value="10" selected>10 reservas</option>
                            <option value="25">25 reservas</option>
                            <option value="50">50 reservas</option>
                            <option value="100">100 reservas</option>
                            <option value="0">Todas</option>
                        </select>
                    </label>
                    <div class="adm-reservations-pager__nav">
                        <button type="button" class="adm-icon-btn" data-reservations-prev aria-label="Página anterior" title="Página anterior">
                            <x-admin.icon name="chevron-left" :size="16" />
                        </button>
                        <span class="adm-reservations-pager__page" data-reservations-page></span>
                        <button type="button" class="adm-icon-btn" data-reservations-next aria-label="Página siguiente" title="Página siguiente">
                            <x-admin.icon name="chevron-right" :size="16" />
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
    <div class="adm-card__body adm-card__body--flush">
        <div class="adm-table-scroll adm-reservations-table-scroll">
            @if($reservations->isNotEmpty())
                <table class="adm-table adm-reservations-table">
                    <thead><tr><th class="adm-reservations-table__created-head">Fecha de creación</th><th>Estado</th><th>Hora / personas</th><th class="adm-reservations-table__day-head">Día reservado</th><th>Cliente</th><th>Teléfono</th><th>Ocasión</th><th>Origen</th><th>Observaciones</th></tr></thead>
                    <tbody>
                    @foreach($reservations as $reservation)
                        <tr id="reserva-{{ $reservation->id }}" class="adm-reservations-table__row" data-status="{{ $reservation->status }}" data-reservations-row data-date="{{ $reservation->date->toDateString() }}" data-time="{{ substr((string) $reservation->time, 0, 5) }}" data-client="{{ $reservation->customer_name }} {{ $reservation->phone }} {{ $reservation->client?->email }}">
                            <td data-label="Creación"><time class="adm-reservations-table__created" @if($reservation->created_at) datetime="{{ $reservation->created_at->toIso8601String() }}" @endif><strong>{{ $reservation->created_at?->format('d/m/Y') ?? '—' }}</strong><small>{{ $reservation->created_at?->format('H:i') }}</small></time></td>
                            <td data-label="Estado">
                                <form class="adm-reservations-status-form" method="POST" action="{{ route('admin.calendar.reservations.status', $reservation) }}" data-reservation-status-form>
                                    @csrf
                                    @method('PATCH')
                                    <label class="adm-sr-only" for="reservation-status-{{ $reservation->id }}">Estado de {{ $reservation->customer_name }}</label>
                                    <span class="adm-reservations-status" data-reservations-status="{{ $reservation->status }}">
                                        <select id="reservation-status-{{ $reservation->id }}" class="adm-sr-only" name="status" data-reservation-status-select aria-label="Cambiar estado de {{ $reservation->customer_name }}" tabindex="-1">
                                            @foreach(['pendiente' => 'Pendiente', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada', 'completada' => 'Completada'] as $statusValue => $statusLabel)
                                                <option value="{{ $statusValue }}" @selected($reservation->status === $statusValue)>{{ $statusLabel }}</option>
                                            @endforeach
                                        </select>
                                        <button class="adm-reservations-status__trigger" type="button" aria-haspopup="listbox" aria-expanded="false" data-status-trigger>
                                            <i aria-hidden="true"></i><span data-status-current>{{ ['pendiente' => 'Pendiente', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada', 'completada' => 'Completada'][$reservation->status] ?? 'Pendiente' }}</span><x-admin.icon name="chevron-down" :size="12" />
                                        </button>
                                        <div class="adm-reservations-status__menu" role="listbox" aria-label="Estado de la reserva" hidden>
                                            @foreach(['pendiente' => 'Pendiente', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada', 'completada' => 'Completada'] as $statusValue => $statusLabel)
                                                <button class="adm-reservations-status__option" type="button" role="option" data-status-option="{{ $statusValue }}" aria-selected="{{ $reservation->status === $statusValue ? 'true' : 'false' }}"><i aria-hidden="true"></i><span>{{ $statusLabel }}</span></button>
                                            @endforeach
                                        </div>
                                    </span>
                                    <span class="adm-sr-only" data-reservation-status-feedback aria-live="polite"></span>
                                    <noscript><button class="adm-btn" type="submit" data-variant="secondary">Guardar</button></noscript>
                                </form>
                            </td>
                            <td class="adm-reservations-table__when-cell" data-label="Hora / personas"><span class="adm-reservations-table__when"><span class="adm-reservations-table__time">{{ substr((string) $reservation->time, 0, 5) }}</span><span class="adm-reservations-table__party">{{ $reservation->party_size }} <small>pers.</small></span></span></td>
                            <td data-label="Día"><span class="adm-reservations-table__date"><strong @if($loop->first || $reservations->get($loop->index - 1)?->date?->toDateString() !== $reservation->date->toDateString()) id="agenda-{{ $reservation->date->toDateString() }}" @endif>{{ $reservation->date->format('d/m/Y') }}</strong><small>{{ ucfirst(day_names()[$reservation->date->dayOfWeekIso - 1]) }}</small></span></td>
                            <td data-label="Cliente">
                                <a href="#reserva-{{ $reservation->id }}" class="adm-reservations-table__customer"
                                   data-reservation-open
                                   data-reservation-name="{{ $reservation->customer_name }}"
                                   data-reservation-phone="{{ $reservation->phone }}"
                                   data-reservation-date="{{ $reservation->date->translatedFormat('l, j \\d\\e F') }}"
                                   data-reservation-date-value="{{ $reservation->date->format('Y-m-d') }}"
                                   data-reservation-time="{{ substr((string) $reservation->time, 0, 5) }}"
                                   data-reservation-party="{{ $reservation->party_size }}"
                                   data-reservation-children="{{ $reservation->children_count }}"
                                   data-reservation-high-chairs="{{ $reservation->high_chair_count }}"
                                   data-reservation-comments="{{ $reservation->comments }}"
                                   data-reservation-occasion="{{ $reservation->occasion }}"
                                   data-reservation-occasion-label="{{ $occasionLabels[$reservation->occasion] ?? '' }}"
                                   data-reservation-origin="{{ $reservation->origin_id }}"
                                   data-reservation-origin-label="{{ $reservation->origin?->name }}"
                                   data-reservation-status="{{ $reservation->status }}"
                                   data-reservation-update-url="{{ route('admin.calendar.reservations.update', $reservation) }}"
                                   data-reservation-status-url="{{ route('admin.calendar.reservations.status', $reservation) }}"
                                   data-reservation-delete-url="{{ route('admin.calendar.reservations.destroy', $reservation) }}"
                                   aria-haspopup="dialog" title="Abrir reserva de {{ $reservation->customer_name }}">
                                    {{ $reservation->customer_name }}
                                </a>
                                @if($reservation->client?->email)<span class="adm-reservations-table__contact-detail adm-reservations-table__email" title="{{ $reservation->client->email }}">{{ $reservation->client->email }}</span>@endif
                            </td>
                            <td class="adm-reservations-table__phone-cell" data-label="Teléfono">@if($reservation->phone)<a class="adm-reservations-table__phone" href="tel:{{ preg_replace('/[^+\d]/', '', $reservation->phone) }}" title="Llamar a {{ $reservation->customer_name }}">{{ $reservation->phone }}</a>@else<span class="adm-reservations-table__muted">—</span>@endif</td>
                            <td data-label="Ocasión">@if($reservation->occasion)<span class="adm-reservations-table__occasion" data-occasion="{{ $reservation->occasion }}">{{ $occasionLabels[$reservation->occasion] ?? 'Evento' }}</span>@else<span class="adm-reservations-table__muted">—</span>@endif</td>
                            <td data-label="Origen">@if($reservation->origin)<span class="adm-reservations-table__origin" style="--origin-color: {{ $reservation->origin->color }}"><i aria-hidden="true"></i>{{ $reservation->origin->name }}</span>@else<span class="adm-reservations-table__muted">—</span>@endif</td>
                            <td data-label="Observaciones">
                                <form class="adm-reservation-notes" method="POST" action="{{ route('admin.calendar.reservations.notes', $reservation) }}" data-notes-form>
                                    @csrf
                                    @method('PATCH')
                                    <label class="adm-sr-only" for="reservation-notes-{{ $reservation->id }}">Observaciones de {{ $reservation->customer_name }}</label>
                                    <textarea id="reservation-notes-{{ $reservation->id }}" class="adm-input adm-reservation-notes__input" name="comments" rows="2" maxlength="2000" placeholder="Añadir observaciones…" data-notes-input>{{ $reservation->comments }}</textarea>
                                    <span class="adm-reservation-notes__feedback" data-notes-feedback aria-live="polite"></span>
                                    <noscript><button class="adm-btn" type="submit" data-variant="ghost">Guardar</button></noscript>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    <tr data-reservations-empty hidden><td colspan="9">No hay reservas que coincidan con esos filtros.</td></tr>
                    </tbody>
                </table>
            @else
                @unless($selectedView === 'dia')
                    <x-admin.empty icon="calendar" title="No hay reservas en este periodo" text="Prueba otra vista o avanza a otra fecha." />
                @endunless
            @endif
        </div>
    </div>
</section>
</div>
</div>

<div class="adm-create-reservation" data-create-reservation-modal data-auto-open="{{ old('_create_reservation') ? 'true' : 'false' }}" hidden>
    <div class="adm-create-reservation__backdrop" data-create-reservation-close></div>
    <section class="adm-create-reservation__dialog" role="dialog" aria-modal="true" aria-labelledby="adm-create-reservation-title" tabindex="-1">
        <button type="button" class="adm-icon-btn adm-create-reservation__close" data-create-reservation-close aria-label="Cerrar formulario">
            <x-admin.icon name="x" :size="18" />
        </button>
        <h2 id="adm-create-reservation-title">Crear reserva</h2>
        <p class="adm-create-reservation__intro">Añade una reserva, marca desde dónde llega (teléfono, web, Groupon…) y la ocasión especial.</p>
        <form method="POST" action="{{ route('admin.calendar.reservations.store') }}" class="adm-create-reservation__form">
            @csrf
            <input type="hidden" name="_create_reservation" value="1">
            <div class="adm-reservation-edit-form__grid">
                <label class="adm-field adm-field--full adm-client-picker"><span>Cliente</span><div class="adm-client-picker__control" data-client-picker><input class="adm-input" name="customer_name" value="{{ old('customer_name') }}" data-client-search role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="adm-calendar-clients" aria-haspopup="listbox" placeholder="Busca un cliente o escribe un nombre nuevo" required maxlength="255" autocomplete="off"><div class="adm-client-picker__menu" id="adm-calendar-clients" data-client-menu role="listbox" aria-label="Clientes" hidden>@foreach($clients as $client)<button type="button" class="adm-client-picker__option" role="option" aria-selected="false" data-client-option data-client-id="{{ $client->id }}" data-client-name="{{ $client->name }}" data-client-phone="{{ $client->phone }}" data-client-email="{{ $client->email }}"><span class="adm-client-picker__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($client->name, 0, 1)) }}</span><span class="adm-client-picker__identity"><strong>{{ $client->name }}</strong><small>{{ $client->phone ?: ($client->email ?: 'Cliente') }}</small></span><span class="adm-client-picker__check" aria-hidden="true"><x-admin.icon name="check" :size="15" /></span></button>@endforeach<p class="adm-client-picker__empty" data-client-empty hidden>No hay clientes con ese nombre. Puedes escribirlo y crear su ficha al guardar.</p></div></div><input type="hidden" name="client_id" value="{{ old('client_id') }}" data-client-id><small data-client-hint>Selecciona un cliente para completar sus datos o escribe un nombre nuevo para crear su ficha junto con la reserva.</small></label>
                <label class="adm-field"><span>Teléfono</span><input class="adm-input" name="phone" value="{{ old('phone') }}" type="tel" maxlength="30" autocomplete="tel" data-client-phone></label>
                <label class="adm-field"><span>Email</span><input class="adm-input" name="email" value="{{ old('email') }}" type="email" maxlength="150" autocomplete="email" data-client-email></label>
                <label class="adm-field"><span>Origen</span>@php($selectedOriginId = (string) old('origin_id', (string) ($defaultOriginId ?? '')))<select class="adm-select" name="origin_id"><option value="">Sin origen</option>@foreach($activeOrigins as $origin)<option value="{{ $origin->id }}" @selected($selectedOriginId === (string) $origin->id)>{{ $origin->name }}</option>@endforeach</select></label>
                <label class="adm-field"><span>Fecha</span><input class="adm-input" name="date" type="date" value="{{ old('date', $selectedView === 'dia' ? $anchorDate->toDateString() : ($isCurrentMonth ? now()->toDateString() : $monthStart->format('Y-m-01'))) }}" required></label>
                <label class="adm-field"><span>Hora</span><input class="adm-input" name="time" type="time" value="{{ old('time', '13:00') }}" required></label>
                <label class="adm-field"><span>Personas</span><input class="adm-input" name="party_size" type="number" min="1" max="100" value="{{ old('party_size', 2) }}" required></label>
                <label class="adm-field"><span>Niños</span><input class="adm-input" name="children_count" type="number" min="0" max="100" value="{{ old('children_count', 0) }}" required></label>
                <label class="adm-field"><span>Tronas</span><input class="adm-input" name="high_chair_count" type="number" min="0" max="100" value="{{ old('high_chair_count', 0) }}" required></label>
                <label class="adm-field"><span>Ocasión</span><select class="adm-select" name="occasion"><option value="">Sin etiqueta</option>@foreach($occasionLabels as $occasionValue => $occasionLabel)<option value="{{ $occasionValue }}" @selected(old('occasion') === $occasionValue)>{{ $occasionLabel }}</option>@endforeach</select></label>
                <label class="adm-field adm-field--full"><span>Comentarios</span><textarea class="adm-textarea" name="comments" maxlength="2000">{{ old('comments') }}</textarea></label>
            </div>
            @if($errors->any())
                <p class="adm-create-reservation__error">{{ $errors->first() }}</p>
            @endif
            <div class="adm-reservation-edit-form__actions">
                <button type="button" class="adm-btn" data-variant="ghost" data-create-reservation-close>Cancelar</button>
                <button type="submit" class="adm-btn" data-variant="primary">Guardar reserva</button>
            </div>
        </form>
    </section>
</div>
@endsection
