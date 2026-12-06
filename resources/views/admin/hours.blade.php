@extends('layouts.admin')

@section('title', 'Horarios · Amaranta Gótico')
@section('crumb', 'Horarios')

@section('content')
<x-admin.page-head
    eyebrow="Configuración"
    title="Horarios"
    subtitle="Define la apertura semanal y los turnos que se muestran en la web."
>
    <x-slot:actions>
        <a href="/ubicacion" target="_blank" rel="noopener" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="external" :size="16" />
            Ver en la web
        </a>
    </x-slot:actions>
</x-admin.page-head>

<form method="POST" action="/admin/horarios" class="adm-form">
    @csrf

    <div class="adm-card">
        <div class="adm-card__head">
            <div>
                <h2 class="adm-card__title">Horario resumido</h2>
                <p class="adm-card__subtitle">El texto breve que aparece en la información del local.</p>
            </div>
        </div>
        <div class="adm-card__body">
            <div class="adm-form-grid">
                <x-admin.field name="location_hours" label="Texto del horario" :value="$content->location_hours" placeholder="Lun–Dom · 13:00–16:00 y 20:00–23:00" hint="Ejemplo: Lun–Dom · 13:00–16:00 y 20:00–23:00" />
            </div>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card__head">
            <div>
                <h2 class="adm-card__title">Horarios por día</h2>
                <p class="adm-card__subtitle">Activa los días de apertura y define uno o dos turnos.</p>
            </div>
            <span class="adm-badge" data-tone="info"><span class="adm-badge__dot"></span>{{ now()->translatedFormat('l') }}</span>
        </div>
        <div class="adm-card__body">
            <div class="adm-days">
                @foreach(range(0, 6) as $day)
                    @php
                        $hour = $hours->firstWhere('day_order', $day);
                        $isToday = $day === now()->dayOfWeekIso - 1;
                    @endphp
                    <div class="adm-day" data-day data-today="{{ $isToday ? 'true' : 'false' }}">
                        <div class="adm-day__head">
                            <div class="adm-day__title">
                                <strong>{{ day_names()[$day] }}</strong>
                                <span data-day-summary>{{ $hour ? hours_text($hour) : 'Cerrado' }}</span>
                            </div>
                            <label class="adm-switch">
                                <input type="checkbox" name="hours[{{ $day }}][is_open]" value="1"
                                       @checked(optional($hour)->is_open) data-day-open>
                                <span class="adm-switch__track" aria-hidden="true"><span class="adm-switch__knob"></span></span>
                                <span class="adm-switch__label">Abierto</span>
                            </label>
                        </div>

                        <div class="adm-day__body" data-open-fields @if(! optional($hour)->is_open) hidden @endif>
                            <div class="adm-day__times">
                                <label>
                                    <span>Apertura</span>
                                    <input type="time" name="hours[{{ $day }}][shift1_start]" value="{{ optional($hour)->shift1_start }}">
                                </label>
                                <label>
                                    <span>Cierre</span>
                                    <input type="time" name="hours[{{ $day }}][shift1_end]" value="{{ optional($hour)->shift1_end }}">
                                </label>
                            </div>

                            <div class="adm-day__shift">
                                <label class="adm-check">
                                    <input type="checkbox" name="hours[{{ $day }}][has_shift2]" value="1"
                                           @checked(optional($hour)->shift2_start) data-shift2-toggle>
                                    <span class="adm-check__box" aria-hidden="true"><x-admin.icon name="check" :size="13" /></span>
                                    <span class="adm-check__label">Segundo turno</span>
                                </label>

                                <div class="adm-day__times" data-shift2-fields @if(! optional($hour)->shift2_start) hidden @endif>
                                    <label>
                                        <span>Apertura 2</span>
                                        <input type="time" name="hours[{{ $day }}][shift2_start]" value="{{ optional($hour)->shift2_start }}">
                                    </label>
                                    <label>
                                        <span>Cierre 2</span>
                                        <input type="time" name="hours[{{ $day }}][shift2_end]" value="{{ optional($hour)->shift2_end }}">
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="adm-form-actions adm-form-actions--card">
            <button type="submit" class="adm-btn" data-variant="primary">
                <x-admin.icon name="save" :size="16" />
                Guardar horarios
            </button>
            <span class="adm-form-actions__hint">Los cambios se aplican al instante en la web.</span>
        </div>
    </div>
</form>
@endsection
