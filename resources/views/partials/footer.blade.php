@php
    $site = site_content();

    // Agrupamos días consecutivos con el mismo horario para que el horario
    // entero quepa en una sola línea (p. ej. "Lunes – Domingo ··· 11:00–16:00, 18:45–23:00").
    $schedule = [];
    foreach (business_hours() as $hour) {
        $text = hours_text($hour);
        $day = day_names()[$hour->day_order];
        $last = array_key_last($schedule);

        if ($last !== null && $schedule[$last]['text'] === $text) {
            $schedule[$last]['days'][] = $day;
        } else {
            $schedule[] = ['days' => [$day], 'text' => $text];
        }
    }

    $scheduleLabel = static function (array $days): string {
        return count($days) === 1 ? $days[0] : $days[0].' – '.end($days);
    };
@endphp
<footer class="site-footer">
    <div class="site-footer__ornament" aria-hidden="true"><i></i><span></span><i></i></div>

    <div class="container site-footer__grid">
        <div class="site-footer__col">
            <strong class="site-footer__brand">Amaranta Gótico</strong>
            <p class="site-footer__lead">{{ t('footer.description') }}</p>
            <div class="site-footer__social">
                <a href="https://www.instagram.com/amarantagotico/" target="_blank" rel="noopener" aria-label="Instagram">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="1.1" fill="currentColor" stroke="none"/></svg>
                </a>
                <a href="tel:{{ str_replace(' ', '', $site->contact_phone) }}" aria-label="Teléfono">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.2 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                </a>
                <a href="mailto:{{ $site->contact_email }}" aria-label="Email">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="4.5" width="19" height="15" rx="2.5"/><path d="m3 6.5 8.1 5.6a1.6 1.6 0 0 0 1.8 0L21 6.5"/></svg>
                </a>
            </div>
        </div>

        <div class="site-footer__col">
            <h3>{{ t('footer.hours.title') }}</h3>
            <ul class="site-footer__hours">
                @foreach($schedule as $slot)
                    <li>
                        <span class="site-footer__label">{{ $scheduleLabel($slot['days']) }}</span>
                        <span class="site-footer__leader" aria-hidden="true"></span>
                        <span class="site-footer__time">{{ $slot['text'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="site-footer__col">
            <h3>{{ t('footer.location.title') }}</h3>
            <address class="site-footer__address">
                @foreach(address_lines($site->location_address) as $line)
                    <p>{{ $line }}</p>
                @endforeach
            </address>
            <p><a href="tel:{{ str_replace(' ', '', $site->contact_phone) }}">{{ $site->contact_phone }}</a></p>
            <p><a href="mailto:{{ $site->contact_email }}">{{ $site->contact_email }}</a></p>
        </div>
    </div>

    <div class="container site-footer__bottom">
        <span>© {{ now()->year }} {{ t('footer.copyright') }}</span>
        <a class="site-footer__cta" href="/reservar">{{ t('footer.cta') }}</a>
    </div>
</footer>
