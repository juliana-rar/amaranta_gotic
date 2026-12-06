@extends('layouts.admin')

@section('title', 'Panel · Amaranta Gótico')
@section('crumb', 'Resumen')

@section('content')
@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Buenos días' : ($hour < 20 ? 'Buenas tardes' : 'Buenas noches');
    $firstName = explode(' ', trim((string) auth()->user()->name))[0] ?? auth()->user()->username;
    $todayTotal = $todayReservations->sum('party_size');
    $weekTotal = $chart->sum('count');
@endphp

<section class="adm-hero">
    <div class="adm-hero__text">
        <span class="adm-eyebrow">{{ now()->translatedFormat('l, j \d\e F') }}</span>
        <h1>{{ $greeting }}, {{ $firstName }}</h1>
        <p>El estado de las reservas y el servicio de hoy, en un vistazo.</p>
    </div>
    <div class="adm-hero__actions">
        <a href="/" target="_blank" rel="noopener" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="external" :size="16" />
            Ver la web
        </a>
        <a href="/admin/reservas" class="adm-btn" data-variant="primary">
            <x-admin.icon name="calendar" :size="16" />
            Gestionar reservas
        </a>
    </div>
</section>

<div class="adm-stats">
    <article class="adm-stat" data-tone="warning">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="calendar" :size="20" /></span>
            @if($stats['pending'] > 0)
                <span class="adm-badge" data-tone="warning"><span class="adm-badge__dot"></span>Atención</span>
            @else
                <span class="adm-badge" data-tone="success"><span class="adm-badge__dot"></span>Al día</span>
            @endif
        </div>
        <div class="adm-stat__value">{{ $stats['pending'] }}</div>
        <div class="adm-stat__label">Reservas pendientes</div>
        <p class="adm-stat__hint">{{ $stats['pending'] > 0 ? 'Requieren confirmación' : 'No hay nada pendiente' }}</p>
    </article>

    <article class="adm-stat" data-tone="info">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="check-circle" :size="20" /></span>
            <span class="adm-stat__trend"><x-admin.icon name="check" :size="14" /> {{ $stats['confirmed'] }} confirmadas</span>
        </div>
        <div class="adm-stat__value">{{ $stats['upcoming'] }}</div>
        <div class="adm-stat__label">Próximas reservas</div>
        <p class="adm-stat__hint">Pendientes y confirmadas desde hoy</p>
    </article>

    <article class="adm-stat" data-tone="accent">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="clock" :size="20" /></span>
            <span class="adm-stat__trend">{{ $todayTotal }} comensales</span>
        </div>
        <div class="adm-stat__value">{{ $stats['today_reservations'] }}</div>
        <div class="adm-stat__label">Reservas de hoy</div>
        <p class="adm-stat__hint">{{ day_names()[now()->dayOfWeekIso - 1] }} · jornada de hoy</p>
    </article>

    <article class="adm-stat" data-tone="success">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="users" :size="20" /></span>
            <span class="adm-stat__trend">{{ $stats['today_reservations'] }} reservas</span>
        </div>
        <div class="adm-stat__value">{{ $stats['today_guests'] }}</div>
        <div class="adm-stat__label">Comensales hoy</div>
        <p class="adm-stat__hint">Previsión del servicio</p>
    </article>
</div>

<div class="adm-grid adm-grid--dashboard">
    <section class="adm-card adm-card--chart">
        <div class="adm-card__head">
            <div>
                <h2 class="adm-card__title">Reservas de los últimos 7 días</h2>
                <p class="adm-card__subtitle">Solicitudes con estado pendiente o confirmada</p>
            </div>
            <a href="/admin/reservas" class="adm-link">Ver todas <x-admin.icon name="arrow-right" :size="14" /></a>
        </div>
        <div class="adm-card__body">
            <div class="adm-chart">
                @foreach($chart as $point)
                    <div class="adm-chart__col" data-today="{{ $point['isToday'] ? 'true' : 'false' }}" title="{{ $point['full'] }} · {{ $point['count'] }} reservas">
                        <div class="adm-chart__track">
                            <div class="adm-chart__bar" style="--v: {{ max(4, (int) round($point['count'] / $chartMax * 100)) }}%"></div>
                        </div>
                        <span class="adm-chart__value">{{ $point['count'] }}</span>
                        <span class="adm-chart__label">{{ $point['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="adm-chart__foot">
                <span><i class="adm-dot" data-tone="accent"></i>{{ $weekTotal }} reservas en la semana</span>
                <span class="adm-chart__today-key"><i class="adm-dot" data-tone="info"></i>Hoy</span>
            </div>
        </div>
    </section>

    <section class="adm-card adm-card--today">
        <div class="adm-card__head">
            <div>
                <h2 class="adm-card__title">Hoy en el restaurante</h2>
                <p class="adm-card__subtitle">{{ day_names()[now()->dayOfWeekIso - 1] }} · {{ now()->format('d/m/Y') }}</p>
            </div>
            <span class="adm-badge" data-tone="{{ $isOpenNow ? 'success' : 'neutral' }}">
                <span class="adm-badge__dot"></span>{{ $isOpenNow ? 'Abierto ahora' : 'Cerrado ahora' }}
            </span>
        </div>
        <div class="adm-card__body">
            <div class="adm-today__hours">
                <span class="adm-today__clock"><x-admin.icon name="clock" :size="18" /></span>
                <div>
                    <strong>{{ $todayHour ? hours_text($todayHour) : 'Sin horario configurado' }}</strong>
                    <small>Horario de hoy</small>
                </div>
                <a href="/admin/horarios" class="adm-icon-btn adm-icon-btn--sm" title="Editar horarios">
                    <x-admin.icon name="edit" :size="15" />
                </a>
            </div>

            <div class="adm-today__numbers">
                <div><strong>{{ $stats['today_reservations'] }}</strong><span>Reservas</span></div>
                <div><strong>{{ $todayTotal }}</strong><span>Comensales</span></div>
                <div><strong>{{ $stats['pending'] }}</strong><span>Pendientes</span></div>
            </div>

            <div class="adm-today__list">
                @forelse($todayReservations->take(3) as $reservation)
                    <div class="adm-today__row">
                        <span class="adm-today__time">{{ substr((string) $reservation->time, 0, 5) }}</span>
                        <span class="adm-today__name">{{ $reservation->customer_name }}</span>
                        <span class="adm-today__party">{{ $reservation->party_size }} p.</span>
                    </div>
                @empty
                    <div class="adm-today__empty">
                        <x-admin.icon name="calendar" :size="18" />
                        <span>Sin reservas para hoy</span>
                    </div>
                @endforelse
            </div>

            <a href="/admin/reservas" class="adm-btn adm-btn--block" data-variant="ghost">
                Gestionar reservas
                <x-admin.icon name="arrow-right" :size="15" />
            </a>
        </div>
    </section>
</div>

<div class="adm-grid">
    <section class="adm-card">
        <div class="adm-card__head">
            <div>
                <h2 class="adm-card__title">Próximas reservas</h2>
                <p class="adm-card__subtitle">Las siguientes mesas confirmadas o pendientes</p>
            </div>
            <a href="/admin/reservas" class="adm-link">Ver todas <x-admin.icon name="arrow-right" :size="14" /></a>
        </div>
        <div class="adm-table-scroll">
            <table class="adm-table adm-table--roomy">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Cliente</th>
                        <th>Personas</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($upcoming as $reservation)
                        @php($isToday = $reservation->date->toDateString() === now()->toDateString())
                        <tr>
                            <td>
                                <div class="adm-datecell">
                                    <span class="adm-datecell__day">{{ $reservation->date->format('d') }}</span>
                                    <span class="adm-datecell__month">{{ mb_substr(day_names()[$reservation->date->dayOfWeekIso - 1], 0, 3) }}</span>
                                    @if($isToday)<span class="adm-datecell__tag">Hoy</span>@endif
                                </div>
                            </td>
                            <td><span class="adm-timecell">{{ substr((string) $reservation->time, 0, 5) }}</span></td>
                            <td>
                                <div class="adm-person">
                                    <span class="adm-avatar adm-avatar--sm">{{ mb_strtoupper(mb_substr($reservation->customer_name, 0, 1)) }}</span>
                                    <div>
                                        <strong>{{ $reservation->customer_name }}</strong>
                                        <small>{{ $reservation->phone ?: 'Sin teléfono' }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="adm-people">{{ $reservation->party_size }}</span></td>
                            <td><x-admin.status :status="$reservation->status" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty icon="calendar" title="No hay reservas próximas" text="Cuando alguien reserve una mesa aparecerá aquí." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="adm-grid">
    <section class="adm-card">
        <div class="adm-card__head">
            <div>
                <h2 class="adm-card__title">Actividad reciente</h2>
                <p class="adm-card__subtitle">Últimas reservas recibidas</p>
            </div>
            <a href="/admin/reservas" class="adm-link">Ver todo</a>
        </div>
        <div class="adm-card__body adm-card__body--flush">
            <div class="adm-activity adm-activity--split">
                @forelse($recentReservations as $reservation)
                    <div class="adm-activity__item">
                        <span class="adm-avatar adm-avatar--sm">{{ mb_strtoupper(mb_substr($reservation->customer_name, 0, 1)) }}</span>
                        <div class="adm-activity__text">
                            <strong>Nueva reserva de {{ $reservation->customer_name }}</strong>
                            <small>{{ $reservation->date->format('d/m/Y') }} · {{ substr((string) $reservation->time, 0, 5) }} · {{ $reservation->party_size }} personas</small>
                        </div>
                        <span class="adm-activity__time">{{ $reservation->created_at?->diffForHumans(null, true) ?? '—' }}</span>
                    </div>
                @empty
                    <x-admin.empty icon="activity" title="Aún no hay actividad" text="Las reservas recibidas aparecerán en este espacio." />
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection
