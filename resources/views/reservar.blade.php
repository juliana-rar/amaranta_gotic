@extends('layouts.public')

@section('title', 'Reservar mesa · Amaranta Gótico')
@section('page', 'reservar')

@section('content')
<section data-reserve>
    <div class="container">
        <div data-head>
            <span class="resv-kicker">UNA EXPERIENCIA EN EL GÓTICO</span>
            <h1>{{ t('reservar.title') }}</h1>
            <p>{{ t('reservar.intro') }}</p>
        </div>

        <div class="resv" data-wizard="{{ $step }}" @if(! $submitted) data-period="{{ $data['period'] }}" @endif>
            @if($submitted)
                <div data-success>
                    <div>✓</div>
                    <h2>Solicitud recibida</h2>
                    <p>{{ str_replace(
                        ['{name}', '{date}', '{time}'],
                        [$reservation->customer_name, $reservation->date->format('d/m/Y'), substr((string) $reservation->time, 0, 5)],
                        t('reservar.success')
                    ) }}</p>
                    <p class="resv-success__mail">Te hemos enviado un correo de confirmación a <strong>{{ $reservation->client?->email ?? $data['email'] ?? '' }}</strong>. Si no lo encuentras, revisa la carpeta de spam.</p>
                    <a class="btn" href="/reservar?restart=1">Hacer otra reserva</a>
                </div>
            @else
                <form method="POST" action="/reservar">
                    @csrf
                    <input type="hidden" name="step" value="{{ $step }}">

                    @foreach(['customer_name', 'phone', 'email', 'party_size', 'children_count', 'high_chair_count', 'date', 'period', 'time', 'comments'] as $field)
                        <input type="hidden" name="{{ $field }}" value="{{ old($field, $data[$field]) }}">
                    @endforeach

                    <div data-steps>
                        @foreach(range(1, 4) as $n)
                            <button type="submit" name="go" value="{{ $n }}" data-step="{{ $n }}" aria-current="{{ $n === $step ? 'step' : 'false' }}" @if($n > $maxStep) disabled @endif>
                                <span>{{ $n }}</span>
                                <span>{{ t("reservar.step{$n}") }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div data-panels>
                        <div data-panel class="{{ $step === 1 ? 'is-active' : '' }}">
                            <div data-panel-head>
                                <span class="resv-panel__eyebrow">Paso 01 · Tus datos</span>
                                <h2>¿Quién viene?</h2>
                                <p class="resv-panel__lead">Solo necesitamos tus datos de contacto para localizarte y confirmarte la mesa.</p>
                            </div>
                            <div data-field>
                                <label for="customer_name">Nombre y apellidos</label>
                                <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name', $data['customer_name']) }}" placeholder="Tu nombre" autocomplete="name">
                            </div>
                            <div class="resv-contact-grid">
                                <div data-field>
                                    <label for="phone">Teléfono</label>
                                    <input id="phone" type="tel" name="phone" value="{{ old('phone', $data['phone']) }}" placeholder="600 000 000" autocomplete="tel">
                                </div>
                                <div data-field>
                                    <label for="email">Correo electrónico</label>
                                    <input id="email" type="email" name="email" value="{{ old('email', $data['email']) }}" placeholder="tu@email.com" autocomplete="email" required>
                                </div>
                            </div>
                            <div data-field-group>
                                <div data-field>
                                    <label for="party_size">Comensales</label>
                                    <div class="resv-quantity" data-quantity-stepper>
                                        <input id="party_size" type="number" min="1" max="20" step="1" name="party_size" value="{{ old('party_size', $data['party_size']) }}">
                                        <span class="resv-quantity__controls"><button type="button" data-quantity-step="1" aria-label="Añadir un comensal">+</button><button type="button" data-quantity-step="-1" aria-label="Quitar un comensal">−</button></span>
                                    </div>
                                </div>
                                <div data-field>
                                    <label for="children_count">Niños</label>
                                    <div class="resv-quantity" data-quantity-stepper>
                                        <input id="children_count" type="number" min="0" max="20" step="1" name="children_count" value="{{ old('children_count', $data['children_count']) }}">
                                        <span class="resv-quantity__controls"><button type="button" data-quantity-step="1" aria-label="Añadir un niño">+</button><button type="button" data-quantity-step="-1" aria-label="Quitar un niño">−</button></span>
                                    </div>
                                </div>
                                <div data-field>
                                    <label for="high_chair_count">Sillas altas</label>
                                    <div class="resv-quantity" data-quantity-stepper>
                                        <input id="high_chair_count" type="number" min="0" max="20" step="1" name="high_chair_count" value="{{ old('high_chair_count', $data['high_chair_count']) }}">
                                        <span class="resv-quantity__controls"><button type="button" data-quantity-step="1" aria-label="Añadir una silla alta">+</button><button type="button" data-quantity-step="-1" aria-label="Quitar una silla alta">−</button></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div data-panel class="{{ $step === 2 ? 'is-active' : '' }}">
                            <div data-panel-head>
                                <span class="resv-panel__eyebrow">Paso 02 · La fecha</span>
                                <h2>¿Qué día?</h2>
                                <p class="resv-panel__lead">Elige el día de tu visita: las fechas anteriores a hoy no están disponibles.</p>
                            </div>
                            <div data-field>
                                <label for="date">Elige la fecha de tu visita</label>
                                <input class="resv-calendar__native" id="date" type="date" name="date" value="{{ old('date', $data['date']) }}" min="{{ now()->toDateString() }}" aria-hidden="true" tabindex="-1">
                                <div class="resv-calendar" data-calendar-picker data-date-input="date" data-min-date="{{ now()->toDateString() }}">
                                    <div class="resv-calendar__top">
                                        <div><small>FECHA SELECCIONADA</small><strong data-calendar-selected>Selecciona un día</strong></div>
                                        <div class="resv-calendar__controls"><button type="button" data-calendar-prev aria-label="Mes anterior">‹</button><strong data-calendar-month></strong><button type="button" data-calendar-next aria-label="Mes siguiente">›</button></div>
                                    </div>
                                    <div class="resv-calendar__weekdays" aria-hidden="true"><span>Lun</span><span>Mar</span><span>Mié</span><span>Jue</span><span>Vie</span><span>Sáb</span><span>Dom</span></div>
                                    <div class="resv-calendar__days" data-calendar-days role="grid" aria-label="Calendario de reservas"></div>
                                    <p class="resv-calendar__hint">Las fechas anteriores a hoy no están disponibles.</p>
                                </div>
                            </div>
                        </div>

                        <div data-panel class="{{ $step === 3 ? 'is-active' : '' }}">
                            <div data-panel-head>
                                <span class="resv-panel__eyebrow">Paso 03 · La hora</span>
                                <h2>¿A qué hora?</h2>
                                <p class="resv-panel__lead">Selecciona la franja y la hora que mejor te vengan.</p>
                            </div>
                            <div data-picker>
                                <label>
                                    <input type="radio" name="period" value="lunch" @if(old('period', $data['period']) === 'lunch') checked @endif>
                                    <span>☀️ Comida</span>
                                    <small>13:00 – 16:00</small>
                                </label>
                                <label>
                                    <input type="radio" name="period" value="dinner" @if(old('period', $data['period']) === 'dinner') checked @endif>
                                    <span>🌙 Cena</span>
                                    <small>20:00 – 23:00</small>
                                </label>
                            </div>
                            @foreach(['lunch' => 'Comida', 'dinner' => 'Cena'] as $key => $label)
                                <div data-slots="{{ $key }}">
                                    <h3>{{ $label }}</h3>
                                    <div>
                                        @foreach(reservation_slots($key) as $slot)
                                            <label>
                                                <input type="radio" name="time" value="{{ $slot }}" @if(old('time', $data['time']) === $slot) checked @endif>
                                                <span>{{ $slot }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div data-panel class="{{ $step === 4 ? 'is-active' : '' }}">
                            <div data-panel-head>
                                <span class="resv-panel__eyebrow">Paso 04 · Revisión</span>
                                <h2>Confirma tu reserva</h2>
                                <p class="resv-panel__lead">Comprueba que todo esté bien antes de enviar la solicitud.</p>
                            </div>
                            <div data-summary>
                                <div><span>Nombre</span><strong>{{ $data['customer_name'] }}</strong></div>
                                <div><span>Teléfono</span><strong>{{ $data['phone'] ?: '—' }}</strong></div>
                                <div><span>Email</span><strong>{{ $data['email'] }}</strong></div>
                                <div><span>Comensales</span><strong>{{ $data['party_size'] }}</strong></div>
                                <div><span>Fecha</span><strong>{{ \Illuminate\Support\Carbon::parse($data['date'])->format('d/m/Y') }}</strong></div>
                                <div><span>Hora</span><strong>{{ $data['time'] }} · {{ $data['period'] === 'dinner' ? 'cena' : 'comida' }}</strong></div>
                            </div>
                            <div data-field>
                                <label for="comments">Algo que debamos saber</label>
                                <textarea id="comments" name="comments" rows="2" placeholder="Celebración, alergias, silla alta…">{{ old('comments', $data['comments']) }}</textarea>
                            </div>
                        </div>
                    </div>

                    @if($errors->any())
                        <div class="error">{{ $errors->first() }}</div>
                    @endif

                    <div data-nav>
                        @if($step > 1)
                            <button type="submit" class="btn" data-variant="outline" name="go" value="{{ $step - 1 }}">← Atrás</button>
                        @endif
                        <span class="resv-nav__count" aria-hidden="true">Paso {{ $step }} de 4</span>
                        @if($step < 4)
                            <button type="submit" class="btn" name="go" value="{{ $step + 1 }}">Siguiente →</button>
                        @else
                            <button type="submit" class="btn" name="submit" value="1">Solicitar reserva</button>
                        @endif
                    </div>
                </form>
            @endif
        </div>
    </div>
</section>
@endsection
