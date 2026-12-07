@extends('layouts.admin')

@section('title', 'Calendario · Amaranta Gótico')
@section('crumb', 'Calendario')

@section('content')
@php($occasionLabels = ['cumpleanos' => 'Cumpleaños', 'aniversario' => 'Aniversario', 'cena_empresa' => 'Cena de empresa', 'celebracion' => 'Celebración', 'comunion' => 'Comunión / bautizo', 'otro' => 'Otro evento'])
@php($calendarUrl = fn (array $overrides = []) => route('admin.calendar', array_filter(array_merge($periodQuery, ['estado' => $selectedStatus, 'ocasion' => $selectedOccasion], $overrides))))
@php($weekdayIndexes = $selectedView === 'dia' ? [$days[0]['date']->dayOfWeekIso - 1] : range(0, 6))

<div class="adm-calendar-layout">
    <aside class="adm-calendar-sidebar" aria-label="Herramientas del calendario">
        <button type="button" class="adm-btn adm-calendar-create" data-variant="primary" data-create-reservation-open aria-label="Crear una nueva reserva" title="Crear una nueva reserva">
            <span class="adm-calendar-create__icon"><x-admin.icon name="plus" :size="18" /></span>
            <span class="adm-calendar-create__copy"><strong>Crear reserva</strong></span>
        </button>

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
                        <a href="{{ route('admin.calendar', array_filter(array_merge($miniQuery, ['estado' => $selectedStatus, 'ocasion' => $selectedOccasion]))) }}" data-outside="{{ $miniDay['in_month'] ? 'false' : 'true' }}" data-today="{{ $miniDay['is_today'] ? 'true' : 'false' }}">{{ $miniDay['date']->format('j') }}</a>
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
    </aside>

    <div class="adm-calendar-main">
<section class="adm-card adm-card--calendar">
    <div class="adm-cal__toolbar">
        <div class="adm-cal__month">
            <span class="adm-eyebrow">{{ $stats['total'] }} reserva{{ $stats['total'] === 1 ? '' : 's' }} {{ $periodPhrase }}</span>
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

    <div class="adm-cal__legend" aria-label="Leyenda de estados">
        <span data-status="pendiente"><i></i>Pendiente</span>
        <span data-status="confirmada"><i></i>Confirmada</span>
        <span data-status="cancelada"><i></i>Cancelada</span>
        <span data-status="completada"><i></i>Completada</span>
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
                            @foreach($day['reservations']->take(4) as $reservation)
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
                                   data-reservation-status="{{ $reservation->status }}"
                                   data-reservation-update-url="{{ route('admin.calendar.reservations.update', $reservation) }}"
                                   data-reservation-delete-url="{{ route('admin.calendar.reservations.destroy', $reservation) }}"
                                   aria-haspopup="dialog"
                                   title="{{ substr((string) $reservation->time, 0, 5) }} · {{ $reservation->customer_name }} · {{ $reservation->party_size }} personas{{ $reservation->occasion ? ' · '.$occasionLabels[$reservation->occasion] : '' }}">
                                    <span class="adm-cal__status-dot" aria-hidden="true"></span>
                                    <span class="adm-cal__chiptime">{{ substr((string) $reservation->time, 0, 5) }}</span>
                                    <span class="adm-cal__party-dot" aria-label="{{ $reservation->party_size }} personas" title="{{ $reservation->party_size }} personas"></span>
                                    <span class="adm-cal__chipname">{{ $reservation->customer_name }}</span>
                                    @if($reservation->occasion)
                                        <span class="adm-cal__occasion" data-occasion="{{ $reservation->occasion }}">{{ $occasionLabels[$reservation->occasion] ?? 'Evento' }}</span>
                                    @endif
                                </a>
                            @endforeach

                            @if($day['reservations']->count() > 4)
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
            <span class="adm-reservation-modal__statusdot" data-reservation-status-dot></span>
            <span class="adm-badge" data-tone="success" data-reservation-badge>
                <span class="adm-badge__dot"></span>
                <span data-reservation-status-label>Confirmada</span>
            </span>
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

<section class="adm-card">
    <div class="adm-card__head">
        <div>
            <h2 class="adm-card__title">Reservas {{ $periodPhrase }}</h2>
            <p class="adm-card__subtitle">{{ $periodTitle }} · listado diario y horario</p>
        </div>
    </div>
    <div class="adm-card__body adm-card__body--flush">
        <div class="adm-agenda">
            @forelse($byDay as $dateKey => $dayReservations)
                @php($dayDate = $dayReservations->first()->date)
                <div class="adm-agenda__day" id="agenda-{{ $dateKey }}">
                    <div class="adm-agenda__dayhead">
                        <strong>{{ day_names()[$dayDate->dayOfWeekIso - 1] }} {{ $dayDate->format('d/m/Y') }}</strong>
                        <span>{{ $dayReservations->count() }} reserva{{ $dayReservations->count() === 1 ? '' : 's' }} · {{ $dayReservations->sum('party_size') }} comensales</span>
                    </div>
                    <div class="adm-agenda__list">
                        @foreach($dayReservations as $reservation)
                            <article class="adm-agenda__item" id="reserva-{{ $reservation->id }}">
                                <span class="adm-agenda__time">{{ substr((string) $reservation->time, 0, 5) }}</span>
                                <span class="adm-avatar adm-avatar--sm">{{ mb_strtoupper(mb_substr($reservation->customer_name, 0, 1)) }}</span>
                                <div class="adm-agenda__who">
                                    <strong>{{ $reservation->customer_name }}</strong>
                                    <small>{{ $reservation->phone ?: 'Sin teléfono' }} · {{ $reservation->party_size }} personas @if($reservation->occasion) · {{ $occasionLabels[$reservation->occasion] ?? 'Evento' }} @endif</small>
                                </div>
                                <x-admin.status :status="$reservation->status" />
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                @unless($selectedView === 'dia')
                    <x-admin.empty icon="calendar" title="No hay reservas en este periodo" text="Prueba otra vista o avanza a otra fecha." />
                @endunless
            @endforelse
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
        <span class="adm-eyebrow">Calendario</span>
        <h2 id="adm-create-reservation-title">Crear reserva</h2>
        <p class="adm-create-reservation__intro">Añade una reserva y, si hace falta, marca la ocasión especial.</p>
        <form method="POST" action="{{ route('admin.calendar.reservations.store') }}" class="adm-create-reservation__form">
            @csrf
            <input type="hidden" name="_create_reservation" value="1">
            <div class="adm-reservation-edit-form__grid">
                <label class="adm-field adm-field--full adm-client-picker"><span>Cliente</span><div class="adm-client-picker__control" data-client-picker><input class="adm-input" name="customer_name" value="{{ old('customer_name') }}" data-client-search role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="adm-calendar-clients" aria-haspopup="listbox" placeholder="Busca un cliente o escribe un nombre nuevo" required maxlength="255" autocomplete="off"><div class="adm-client-picker__menu" id="adm-calendar-clients" data-client-menu role="listbox" aria-label="Clientes" hidden>@foreach($clients as $client)<button type="button" class="adm-client-picker__option" role="option" aria-selected="false" data-client-option data-client-id="{{ $client->id }}" data-client-name="{{ $client->name }}" data-client-phone="{{ $client->phone }}" data-client-email="{{ $client->email }}"><span class="adm-client-picker__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($client->name, 0, 1)) }}</span><span class="adm-client-picker__identity"><strong>{{ $client->name }}</strong><small>{{ $client->phone ?: ($client->email ?: 'Cliente') }}</small></span><span class="adm-client-picker__check" aria-hidden="true"><x-admin.icon name="check" :size="15" /></span></button>@endforeach<p class="adm-client-picker__empty" data-client-empty hidden>No hay clientes con ese nombre. Puedes escribirlo y crear su ficha al guardar.</p></div></div><input type="hidden" name="client_id" value="{{ old('client_id') }}" data-client-id><small data-client-hint>Selecciona un cliente para completar sus datos o escribe un nombre nuevo para crear su ficha junto con la reserva.</small></label>
                <label class="adm-field"><span>Teléfono</span><input class="adm-input" name="phone" value="{{ old('phone') }}" type="tel" maxlength="30" autocomplete="tel" data-client-phone></label>
                <label class="adm-field"><span>Email</span><input class="adm-input" name="email" value="{{ old('email') }}" type="email" maxlength="150" autocomplete="email" data-client-email></label>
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
