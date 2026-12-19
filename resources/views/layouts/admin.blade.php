@php
    $adminUser = auth()->user();
    $adminInitials = collect(explode(' ', trim((string) $adminUser->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->implode('');
    $adminInitials = $adminInitials !== '' ? mb_strtoupper($adminInitials) : 'AG';
    $pendingBadge = $adminPendingReservations ?? 0;
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel · Amaranta Gótico')</title>
    <script>
        try {
            if (localStorage.getItem('amaranta.admin.theme') === 'light') {
                document.documentElement.dataset.adminTheme = 'light';
            }
        } catch (error) {}
    </script>
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/admin.css?v={{ filemtime(public_path('css/admin.css')) }}">
    {{-- Turbo Drive: navegación sin recarga completa dentro del panel. Debe ir
         en <head> para que no se re-evalúe en cada cambio de página. --}}
    <script src="/vendor/turbo.min.js?v={{ filemtime(public_path('vendor/turbo.min.js')) }}" defer></script>
</head>
<body data-page="admin" data-admin-app>
{{-- Estado del sidebar antes del primer pintado: evita un parpadeo al
     reemplazar el <body> en cada navegación Turbo. --}}
<script>try{if(localStorage.getItem('amaranta.admin.sidebar')==='1'&&window.innerWidth>1000)document.body.dataset.sidebar='collapsed';}catch(e){}</script>
<a class="adm-skip" href="#adm-main">Saltar al contenido</a>

<div class="adm-shell" data-admin-shell>
    <aside class="adm-sidebar" data-sidebar aria-label="Menú de administración">
        <div class="adm-sidebar__top">
            <a class="adm-brand" href="/admin" aria-label="Ir al panel">
                <span class="adm-brand__mark"><img src="/images/amaranta-logo.png" alt="Amaranta Gótico"></span>
            </a>
            <button type="button" class="adm-icon-btn adm-sidebar__collapse" data-sidebar-collapse
                    aria-label="Contraer menú" title="Contraer menú">
                <x-admin.icon name="panel-left" :size="18" />
            </button>
        </div>

        <nav class="adm-nav" aria-label="Secciones del panel">
            @if($adminUser->canAccess('dashboard'))<div class="adm-nav__group">
                <span class="adm-nav__label">Principal</span>
                <a href="/admin" class="adm-nav__item" data-active="{{ request()->routeIs('admin.dashboard') ? 'true' : 'false' }}" title="Panel">
                    <span class="adm-nav__icon"><x-admin.icon name="dashboard" :size="19" /></span>
                    <span class="adm-nav__text">Panel</span>
                </a>
            </div>@endif

            @if(collect(['calendar','clients','dishes','gallery','testimonials'])->contains(fn($permission) => $adminUser->canAccess($permission)))
            <div class="adm-nav__group">
                <span class="adm-nav__label">Gestión</span>
                @if($adminUser->canAccess('calendar'))
                <a href="/admin/calendario" class="adm-nav__item" data-active="{{ request()->routeIs('admin.calendar*') ? 'true' : 'false' }}" title="Calendario y reservas">
                    <span class="adm-nav__icon"><x-admin.icon name="calendar" :size="19" /></span>
                    <span class="adm-nav__text">Calendario</span>
                    @if($pendingBadge > 0)
                        <span class="adm-nav__badge" data-tone="warning">{{ $pendingBadge }}</span>
                    @endif
                </a>
                @endif
                @if($adminUser->canAccess('clients'))
                <a href="/admin/clientes" class="adm-nav__item" data-active="{{ request()->routeIs('admin.clients*') ? 'true' : 'false' }}" title="Clientes">
                    <span class="adm-nav__icon"><x-admin.icon name="users" :size="19" /></span>
                    <span class="adm-nav__text">Clientes</span>
                </a>
                @endif
                @if($adminUser->canAccess('dishes'))
                <a href="/admin/platos" class="adm-nav__item" data-active="{{ request()->routeIs('admin.dishes*') ? 'true' : 'false' }}" title="Carta">
                    <span class="adm-nav__icon"><x-admin.icon name="book-open" :size="19" /></span>
                    <span class="adm-nav__text">Carta</span>
                </a>
                @endif
                @if($adminUser->canAccess('gallery'))
                <a href="/admin/galeria" class="adm-nav__item" data-active="{{ request()->routeIs('admin.gallery*') ? 'true' : 'false' }}" title="Galería">
                    <span class="adm-nav__icon"><x-admin.icon name="image" :size="19" /></span>
                    <span class="adm-nav__text">Galería</span>
                </a>
                @endif
                @if($adminUser->canAccess('testimonials'))
                <a href="/admin/testimonios" class="adm-nav__item" data-active="{{ request()->routeIs('admin.testimonials*') ? 'true' : 'false' }}" title="Opiniones">
                    <span class="adm-nav__icon"><x-admin.icon name="message" :size="19" /></span>
                    <span class="adm-nav__text">Opiniones</span>
                </a>
                @endif
            </div>
            @endif

            @if(collect(['users','hours','profile','content','texts'])->contains(fn($permission) => $adminUser->canAccess($permission)))
            <div class="adm-nav__group">
                <span class="adm-nav__label">Sistema</span>
                <a href="/admin/configuracion" class="adm-nav__item" data-active="{{ request()->routeIs('admin.settings', 'admin.users*', 'admin.hours*', 'admin.profile*', 'admin.content*', 'admin.texts*') ? 'true' : 'false' }}" title="Configuración">
                    <span class="adm-nav__icon"><x-admin.icon name="settings" :size="19" /></span>
                    <span class="adm-nav__text">Configuración</span>
                </a>
            </div>
            @endif
        </nav>

        <div class="adm-sidebar__utilities" aria-label="Herramientas">
            <span class="adm-sidebar__utility-label">Preferencias y cuenta</span>
            <button type="button" class="adm-nav__item adm-theme-toggle" data-theme-toggle
                    aria-label="Cambiar a modo claro" title="Cambiar a modo claro">
                <span class="adm-nav__icon">
                    <span data-theme-icon="sun"><x-admin.icon name="sun" :size="18" /></span>
                    <span data-theme-icon="moon"><x-admin.icon name="moon" :size="18" /></span>
                </span>
                <span class="adm-nav__text">Tema claro/oscuro</span>
            </button>

            @if($adminUser->canAccess('calendar'))<div class="adm-pop" data-pop>
                <button type="button" class="adm-nav__item adm-bell" data-pop-trigger="notifications"
                        aria-label="Notificaciones" aria-expanded="false" title="Notificaciones">
                    <span class="adm-nav__icon"><x-admin.icon name="bell" :size="18" />
                        @if($pendingBadge > 0)<span class="adm-bell__dot"></span>@endif
                    </span>
                    <span class="adm-nav__text">Notificaciones</span>
                    @if($pendingBadge > 0)<span class="adm-nav__badge" data-tone="warning">{{ $pendingBadge }}</span>@endif
                </button>
                <div class="adm-pop__panel" data-pop-panel="notifications" hidden>
                    <div class="adm-pop__head"><div><strong>Notificaciones</strong><small>{{ $pendingBadge }} reserva{{ $pendingBadge === 1 ? '' : 's' }} pendiente{{ $pendingBadge === 1 ? '' : 's' }}</small></div><a href="/admin/calendario" class="adm-link">Ver calendario</a></div>
                    <div class="adm-pop__body">
                        @forelse($adminNotifications ?? [] as $notification)
                            <a href="{{ route('admin.calendar', ['mes' => $notification->date->format('Y-m')]) }}#agenda-{{ $notification->date->toDateString() }}" class="adm-notif">
                                <span class="adm-notif__icon"><x-admin.icon name="calendar" :size="16" /></span>
                                <span class="adm-notif__text"><strong>{{ $notification->customer_name }}</strong><small>{{ $notification->date->format('d/m') }} · {{ substr((string) $notification->time, 0, 5) }} · {{ $notification->party_size }} pers.</small></span>
                                <x-admin.status :status="$notification->status" />
                            </a>
                        @empty
                            <div class="adm-pop__empty"><x-admin.icon name="check-circle" :size="20" /><span>No hay reservas pendientes.</span></div>
                        @endforelse
                    </div>
                </div>
            </div>@endif

            <div class="adm-pop" data-pop>
                <button type="button" class="adm-nav__item adm-sidebar__account-button" data-pop-trigger="user" aria-label="Cuenta de usuario" aria-expanded="false" title="Cuenta de usuario">
                    <span class="adm-nav__icon"><span class="adm-avatar">{{ $adminInitials }}</span></span>
                    <span class="adm-nav__text adm-sidebar__account-meta"><strong>{{ $adminUser->name }}</strong><small>{{ $adminUser->adminRole?->name ?? 'Personal' }}</small></span><x-admin.icon name="chevron-down" :size="15" />
                </button>
                <div class="adm-pop__panel adm-pop__panel--user" data-pop-panel="user" hidden>
                    <div class="adm-pop__account"><span class="adm-avatar adm-avatar--lg">{{ $adminInitials }}</span><div><strong>{{ $adminUser->name }}</strong><small>{{ $adminUser->email }}</small></div></div>
                    @if($adminUser->canAccess('profile'))<a href="/admin/perfil" class="adm-menu-item"><x-admin.icon name="user" :size="17" /><span>Mi perfil</span></a>@endif
                    @if(collect(['users','hours','profile','content','texts'])->contains(fn($permission) => $adminUser->canAccess($permission)))<a href="/admin/configuracion" class="adm-menu-item"><x-admin.icon name="settings" :size="17" /><span>Configuración</span></a>@endif
                    <form method="POST" action="/logout" class="adm-menu-form" data-turbo="false">@csrf<button type="submit" class="adm-menu-item adm-menu-item--danger"><x-admin.icon name="logout" :size="17" /><span>Cerrar sesión</span></button></form>
                </div>
            </div>
        </div>
    </aside>

    <div class="adm-backdrop" data-sidebar-backdrop hidden></div>

    <button type="button" class="adm-mobile-menu" data-sidebar-open aria-label="Abrir menú" title="Abrir menú"><x-admin.icon name="menu" :size="20" /></button>
    <div class="adm-main">
        <main class="adm-content" id="adm-main">
            @yield('content')
        </main>

        <footer class="adm-footer">
            <span>© {{ date('Y') }} Amaranta Gótico</span>
            <span class="adm-footer__dot"></span>
            <span>Panel de administración</span>
        </footer>
    </div>
</div>

<div class="adm-modal" data-confirm-modal hidden>
    <div class="adm-modal__backdrop" data-confirm-cancel></div>
    <div class="adm-modal__dialog" role="alertdialog" aria-modal="true" aria-labelledby="adm-confirm-title">
        <span class="adm-modal__icon"><x-admin.icon name="alert" :size="24" /></span>
        <h2 id="adm-confirm-title" data-confirm-title>Confirmar acción</h2>
        <p data-confirm-text>Esta acción no se puede deshacer.</p>
        <div class="adm-modal__actions">
            <button type="button" class="adm-btn" data-variant="ghost" data-confirm-cancel>Cancelar</button>
            <button type="button" class="adm-btn" data-variant="danger" data-confirm-accept>Eliminar</button>
        </div>
    </div>
</div>

<div class="adm-toasts" data-toasts aria-live="polite" aria-atomic="true">
    @if(session('saved'))
        <div class="adm-toast" data-toast data-variant="success">
            <span class="adm-toast__icon"><x-admin.icon name="check-circle" :size="19" /></span>
            <div class="adm-toast__text">
                <strong>Cambios guardados</strong>
                <p>{{ session('saved') }}</p>
            </div>
            <button type="button" class="adm-toast__close" data-toast-close aria-label="Cerrar aviso">
                <x-admin.icon name="x" :size="15" />
            </button>
            <span class="adm-toast__bar"></span>
        </div>
    @endif
    @if($errors->any())
        <div class="adm-toast" data-toast data-variant="danger">
            <span class="adm-toast__icon"><x-admin.icon name="alert" :size="19" /></span>
            <div class="adm-toast__text">
                <strong>Revisa el formulario</strong>
                <p>{{ $errors->first() }}</p>
            </div>
            <button type="button" class="adm-toast__close" data-toast-close aria-label="Cerrar aviso">
                <x-admin.icon name="x" :size="15" />
            </button>
            <span class="adm-toast__bar"></span>
        </div>
    @endif
</div>

<script src="/js/admin.js?v={{ filemtime(public_path('js/admin.js')) }}" defer></script>
</body>
</html>
