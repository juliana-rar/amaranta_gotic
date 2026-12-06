@extends('layouts.admin')

@section('title', 'Calendario · Amaranta Gótico')
@section('crumb', 'Calendario')

@section('content')
@php($occasionLabels = ['cumpleanos' => 'Cumpleaños', 'aniversario' => 'Aniversario', 'cena_empresa' => 'Cena de empresa', 'celebracion' => 'Celebración', 'comunion' => 'Comunión / bautizo', 'otro' => 'Otro evento'])

<div class="adm-calendar-layout">
    <aside class="adm-calendar-sidebar" aria-label="Herramientas del calendario">
        <button type="button" class="adm-btn adm-calendar-create" data-variant="primary" data-create-reservation-open>
            <x-admin.icon name="plus" :size="18" />
            Crear reserva
        </button>

        <section class="adm-calendar-side-card adm-calendar-mini" aria-label="Mini calendario">
            <div class="adm-calendar-mini__head">
                <strong>{{ ucfirst($monthStart->translatedFormat('F Y')) }}</strong>
                <div>
                    <a href="{{ route('admin.calendar', array_filter(['mes' => $prevMonth, 'estado' => $selectedStatus, 'ocasion' => $selectedOccasion])) }}" aria-label="Mes anterior"><x-admin.icon name="chevron-left" :size="14" /></a>
                    <a href="{{ route('admin.calendar', array_filter(['mes' => $nextMonth, 'estado' => $selectedStatus, 'ocasion' => $selectedOccasion])) }}" aria-label="Mes siguiente"><x-admin.icon name="chevron-right" :size="14" /></a>
                </div>
            </div>
            <div class="adm-calendar-mini__grid adm-calendar-mini__weekdays">
                @foreach(['L', 'M', 'X', 'J', 'V', 'S', 'D'] as $dayName)
                    <span>{{ $dayName }}</span>
                @endforeach
            </div>
            <div class="adm-calendar-mini__grid">
                @foreach($days as $miniDay)
                    @php($miniDateKey = $miniDay['date']->toDateString())
                    @if($miniDay['in_month'])
                        <a href="#cal-day-{{ $miniDateKey }}" data-today="{{ $miniDay['is_today'] ? 'true' : 'false' }}">{{ $miniDay['date']->format('j') }}</a>
                    @else
                        <a href="{{ route('admin.calendar', array_filter(['mes' => $miniDay['date']->format('Y-m'), 'estado' => $selectedStatus, 'ocasion' => $selectedOccasion])) }}" data-outside="true">{{ $miniDay['date']->format('j') }}</a>
                    @endif
                @endforeach
            </div>
        </section>

        <section class="adm-calendar-side-card">
            <h2>Estados</h2>
            <nav class="adm-calendar-side-links" aria-label="Filtrar calendario por estado">
                <a href="{{ route('admin.calendar', array_filter(['mes' => $monthStart->format('Y-m'), 'ocasion' => $selectedOccasion])) }}" data-active="{{ $selectedStatus === '' ? 'true' : 'false' }}"><i data-status="todos"></i>Todos <span>{{ $allMonthCount }}</span></a>
                <a href="{{ route('admin.calendar', array_filter(['mes' => $monthStart->format('Y-m'), 'estado' => 'pendiente', 'ocasion' => $selectedOccasion])) }}" data-active="{{ $selectedStatus === 'pendiente' ? 'true' : 'false' }}"><i data-status="pendiente"></i>Pendientes <span>{{ $monthStatusCounts->get('pendiente', 0) }}</span></a>
                <a href="{{ route('admin.calendar', array_filter(['mes' => $monthStart->format('Y-m'), 'estado' => 'confirmada', 'ocasion' => $selectedOccasion])) }}" data-active="{{ $selectedStatus === 'confirmada' ? 'true' : 'false' }}"><i data-status="confirmada"></i>Confirmadas <span>{{ $monthStatusCounts->get('confirmada', 0) }}</span></a>
                <a href="{{ route('admin.calendar', array_filter(['mes' => $monthStart->format('Y-m'), 'estado' => 'cancelada', 'ocasion' => $selectedOccasion])) }}" data-active="{{ $selectedStatus === 'cancelada' ? 'true' : 'false' }}"><i data-status="cancelada"></i>Canceladas <span>{{ $monthStatusCounts->get('cancelada', 0) }}</span></a>
                <a href="{{ route('admin.calendar', array_filter(['mes' => $monthStart->format('Y-m'), 'estado' => 'completada', 'ocasion' => $selectedOccasion])) }}" data-active="{{ $selectedStatus === 'completada' ? 'true' : 'false' }}"><i data-status="completada"></i>Completadas <span>{{ $monthStatusCounts->get('completada', 0) }}</span></a>
            </nav>
        </section>

        <section class="adm-calendar-side-card">
            <h2>Etiquetas de eventos</h2>
            <div class="adm-calendar-side-tags">
                <a href="{{ route('admin.calendar', array_filter(['mes' => $monthStart->format('Y-m'), 'estado' => $selectedStatus])) }}" data-occasion="todos" data-active="{{ $selectedOccasion === '' ? 'true' : 'false' }}">Todas las ocasiones <span>{{ $allMonthCount }}</span></a>
                @foreach($occasionLabels as $occasionValue => $occasionLabel)
                    <a href="{{ route('admin.calendar', array_filter(['mes' => $monthStart->format('Y-m'), 'estado' => $selectedStatus, 'ocasion' => $occasionValue])) }}" data-occasion="{{ $occasionValue }}" data-active="{{ $selectedOccasion === $occasionValue ? 'true' : 'false' }}"><x-admin.icon name="{{ $occasionValue === 'aniversario' ? 'star' : ($occasionValue === 'celebracion' ? 'sparkles' : 'tag') }}" :size="14" />{{ $occasionLabel }}<span>{{ $monthOccasionCounts->get($occasionValue, 0) }}</span></a>
                @endforeach
            </div>
        </section>
    </aside>

    <div class="adm-calendar-main">
<section class="adm-card adm-card--calendar">
    <div class="adm-cal__toolbar">
        <div class="adm-cal__month">
            <span class="adm-eyebrow">{{ $stats['total'] }} reserva{{ $stats['total'] === 1 ? '' : 's' }} en el mes</span>
            <h2>{{ ucfirst($monthStart->translatedFormat('F Y')) }}</h2>
        </div>
        <div class="adm-cal__nav">
            <a href="{{ route('admin.calendar', array_filter(['mes' => $prevMonth, 'estado' => $selectedStatus, 'ocasion' => $selectedOccasion])) }}" class="adm-icon-btn" title="Mes anterior" aria-label="Mes anterior">
                <x-admin.icon name="chevron-left" :size="18" />
            </a>
            <a href="{{ route('admin.calendar', array_filter(['mes' => $currentMonth, 'estado' => $selectedStatus, 'ocasion' => $selectedOccasion])) }}" class="adm-btn {{ $isCurrentMonth ? 'is-current' : '' }}" data-variant="ghost">
                Hoy
            </a>
            <a href="{{ route('admin.calendar', array_filter(['mes' => $nextMonth, 'estado' => $selectedStatus, 'ocasion' => $selectedOccasion])) }}" class="adm-icon-btn" title="Mes siguiente" aria-label="Mes siguiente">
                <x-admin.icon name="chevron-right" :size="18" />
            </a>
            <form method="GET" action="{{ route('admin.calendar') }}" class="adm-cal__filter-form">
                <input type="hidden" name="mes" value="{{ $monthStart->format('Y-m') }}">
                <input type="hidden" name="ocasion" value="{{ $selectedOccasion }}">
                <label class="adm-cal__filter" data-status="{{ $selectedStatus }}">
                    <span class="adm-cal__filter-dot" aria-hidden="true"></span>
                    <select class="adm-select adm-select--sm" name="estado" aria-label="Filtrar reservas por estado" data-calendar-filter>
                        <option value="" @selected($selectedStatus === '')>Todos los estados</option>
                        <option value="pendiente" @selected($selectedStatus === 'pendiente')>Pendientes</option>
                        <option value="confirmada" @selected($selectedStatus === 'confirmada')>Confirmadas</option>
                        <option value="cancelada" @selected($selectedStatus === 'cancelada')>Canceladas</option>
                        <option value="completada" @selected($selectedStatus === 'completada')>Completadas</option>
                    </select>
                </label>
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
        <div class="adm-cal__inner">
            <div class="adm-cal__weekdays" aria-hidden="true">
                @foreach(day_names() as $dayName)
                    <span>{{ mb_substr($dayName, 0, 3) }}</span>
                @endforeach
            </div>

            <div class="adm-cal__grid">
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
                <button type="button" class="adm-btn" data-variant="ghost" data-reservation-edit-cancel>Cancelar</button>
                <button type="submit" class="adm-btn" data-variant="primary">Guardar cambios</button>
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
        <div class="adm-reservation-modal__footer">
            <x-admin.icon name="calendar" :size="15" />
            <span>Reserva de Amaranta Gótico</span>
        </div>
    </section>
</div>

<section class="adm-card">
    <div class="adm-card__head">
        <div>
            <h2 class="adm-card__title">Reservas del mes</h2>
            <p class="adm-card__subtitle">Todas las reservas de {{ mb_strtolower($monthStart->translatedFormat('F Y')) }}, día a día</p>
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
                <x-admin.empty icon="calendar" title="No hay reservas este mes" text="Cambia de mes o revisa el listado completo de reservas." />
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
                <label class="adm-field"><span>Nombre</span><input class="adm-input" name="customer_name" value="{{ old('customer_name') }}" required maxlength="255" autocomplete="name"></label>
                <label class="adm-field"><span>Teléfono</span><input class="adm-input" name="phone" value="{{ old('phone') }}" type="tel" maxlength="30" autocomplete="tel"></label>
                <label class="adm-field"><span>Fecha</span><input class="adm-input" name="date" type="date" value="{{ old('date', $isCurrentMonth ? now()->toDateString() : $monthStart->format('Y-m-01')) }}" required></label>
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
