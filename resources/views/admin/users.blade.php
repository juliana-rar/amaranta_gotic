@extends('layouts.admin')

@section('title', 'Usuarios y roles · Amaranta Gótico')

@section('content')
<header class="adm-settings-head adm-settings-head--users">
    <div>
        <div class="adm-users-head__back">
            <a href="{{ route('admin.settings') }}" class="adm-link"><x-admin.icon name="chevron-left" :size="14" /> Configuración</a>
        </div>
        <span class="adm-eyebrow">Equipo</span>
        <h1>Usuarios y roles</h1>
        <p>Personas con acceso al panel, roles disponibles y cada sección que puede gestionar el equipo.</p>
    </div>
    <div class="adm-settings-head__actions">
        <a href="#crear-rol" class="adm-btn" data-variant="secondary">
            <x-admin.icon name="shield" :size="16" />
            Crear rol
        </a>
        <a href="#crear-usuario" class="adm-btn" data-variant="primary">
            <x-admin.icon name="plus" :size="16" />
            Crear usuario
        </a>
    </div>
</header>

<div class="adm-stats">
    <article class="adm-stat" data-tone="accent">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="users" :size="20" /></span>
        </div>
        <div class="adm-stat__value">{{ $stats['users'] }}</div>
        <div class="adm-stat__label">Personas con acceso</div>
        <p class="adm-stat__hint">Cuentas que pueden entrar al panel</p>
    </article>

    <article class="adm-stat" data-tone="info">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="shield" :size="20" /></span>
        </div>
        <div class="adm-stat__value">{{ $stats['roles'] }}</div>
        <div class="adm-stat__label">Roles disponibles</div>
        <p class="adm-stat__hint">{{ $stats['roles'] === 1 ? 'Un rol definido' : 'Permisos agrupados por rol' }}</p>
    </article>

    <article class="adm-stat" data-tone="success">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="grid" :size="20" /></span>
        </div>
        <div class="adm-stat__value">{{ $stats['sections'] }}</div>
        <div class="adm-stat__label">Secciones del panel</div>
        <p class="adm-stat__hint">Módulos que se pueden autorizar</p>
    </article>

    <article class="adm-stat" data-tone="warning">
        <div class="adm-stat__top">
            <span class="adm-stat__icon"><x-admin.icon name="lock" :size="20" /></span>
        </div>
        <div class="adm-stat__value">{{ $stats['systemRoles'] }}</div>
        <div class="adm-stat__label">Roles del sistema</div>
        <p class="adm-stat__hint">Protegidos: no se pueden editar</p>
    </article>
</div>

<div class="adm-users-stack">
    {{-- Personas con acceso --}}
    <section class="adm-card" data-table-block>
        <div class="adm-card__head">
            <div>
                <h2 class="adm-card__title">Personas con acceso</h2>
                <p class="adm-card__subtitle">Edita el nombre, el usuario, el correo, el rol o cambia la contraseña de cada cuenta.</p>
            </div>
            <span class="adm-count"><strong data-table-count>{{ $users->count() }}</strong> {{ $users->count() === 1 ? 'persona' : 'personas' }}</span>
        </div>

        <div class="adm-toolbar">
            <label class="adm-search">
                <x-admin.icon name="search" :size="16" />
                <input type="search" placeholder="Buscar por nombre, usuario o correo…" data-table-search autocomplete="off">
            </label>
        </div>

        <div class="adm-table-scroll">
            <table class="adm-table adm-table--users" data-table>
                <thead>
                    <tr>
                        <th data-sort="text">Persona <x-admin.icon name="sort" :size="12" /></th>
                        <th data-sort="text">Usuario <x-admin.icon name="sort" :size="12" /></th>
                        <th colspan="3">Editar acceso, rol y contraseña</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $managedUser)
                        @php
                            $initials = collect(preg_split('/\s+/', trim((string) $managedUser->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => mb_substr($part, 0, 1))
                                ->implode('');
                        @endphp
                        <tr data-row
                            data-search="{{ $managedUser->name }} {{ $managedUser->username }} {{ $managedUser->email }} {{ $managedUser->adminRole?->name ?? '' }}">
                            <td>
                                <div class="adm-person">
                                    <span class="adm-avatar adm-avatar--sm">{{ mb_strtoupper($initials ?: mb_substr($managedUser->name, 0, 1)) }}</span>
                                    <div>
                                        <strong>{{ $managedUser->name }}</strong>
                                        <span class="adm-table__sub">{{ $managedUser->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                {{ $managedUser->username }}
                                <span class="adm-table__sub">{{ $managedUser->adminRole?->name ?? 'Sin rol' }}</span>
                            </td>
                            <td colspan="3">
                                <div class="access-user-edit">
                                    <form method="POST" action="{{ route('admin.users.update', $managedUser) }}">
                                        @csrf @method('PATCH')
                                        <input name="name" aria-label="Nombre" value="{{ $managedUser->name }}" required>
                                        <input name="username" aria-label="Usuario" value="{{ $managedUser->username }}" required>
                                        <input name="email" type="email" aria-label="Correo" value="{{ $managedUser->email }}" required>
                                        <select name="admin_role_id" aria-label="Rol">
                                            @foreach($roles->reject(fn ($role) => ! auth()->user()->isAdmin() && in_array('users', $role->permissions, true)) as $role)
                                                <option value="{{ $role->id }}" @selected($managedUser->admin_role_id === $role->id)>{{ $role->name }}</option>
                                            @endforeach
                                        </select>
                                        <input name="password" type="password" placeholder="Nueva contraseña" autocomplete="new-password">
                                        <input name="password_confirmation" type="password" placeholder="Repetir contraseña" autocomplete="new-password">
                                        <button type="submit" class="adm-btn" data-variant="secondary">Guardar</button>
                                    </form>

                                    @if(! $managedUser->is(auth()->user()) && (! $managedUser->isAdmin() || auth()->user()->isAdmin()))
                                        <form method="POST" action="{{ route('admin.users.destroy', $managedUser) }}" data-confirm="Eliminar este usuario y revocar su acceso?">
                                            @csrf @method('DELETE')
                                            <button class="adm-btn" data-variant="danger">Eliminar</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div data-table-empty hidden>
            <x-admin.empty icon="search" title="Nadie coincide con la búsqueda" text="Prueba con otro nombre, usuario o correo." />
        </div>
    </section>

    {{-- Roles disponibles --}}
    <section class="adm-card">
        <div class="adm-card__head">
            <div>
                <h2 class="adm-card__title">Roles disponibles</h2>
                <p class="adm-card__subtitle">Cada rol agrupa las secciones del panel que esa persona puede abrir.</p>
            </div>
        </div>
        <div class="adm-card__body">
            <div class="access-role-list">
                @foreach($roles as $role)
                    <div class="access-role">
                        <div class="access-role__top">
                            <div class="access-role__detail">
                                <strong>
                                    {{ $role->name }}
                                    @if($role->is_system)<span class="access-role__badge">Rol del sistema</span>@endif
                                </strong>
                                <span>
                                    {{ $role->users_count }} {{ $role->users_count === 1 ? 'persona' : 'personas' }}
                                    · {{ count($role->permissions) }} de {{ count($permissions) }} secciones
                                </span>
                                <div class="access-role__perms">
                                    @foreach($role->permissions as $permission)
                                        <span class="adm-badge">{{ $permissions[$permission] ?? $permission }}</span>
                                    @endforeach
                                </div>
                            </div>

                            @if(! $role->is_system)
                                <div class="access-role__actions">
                                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" data-confirm="Eliminar este rol?">
                                        @csrf @method('DELETE')
                                        <button class="adm-btn" data-variant="danger">Eliminar</button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        @if(! $role->is_system)
                            <details class="access-role__edit">
                                <summary>Editar permisos</summary>
                                <form method="POST" action="{{ route('admin.roles.update', $role) }}">
                                    @csrf @method('PATCH')
                                    <label>Nombre del rol<input name="name" required value="{{ $role->name }}"></label>
                                    <fieldset>
                                        <legend>Secciones permitidas</legend>
                                        <div class="access-permissions">
                                            @foreach($permissions as $key => $label)
                                                @if(auth()->user()->isAdmin() || $key !== 'users')
                                                    <label><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $role->permissions, true))> {{ $label }}</label>
                                                @endif
                                            @endforeach
                                        </div>
                                    </fieldset>
                                    <button class="adm-btn" data-variant="secondary">Guardar rol</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Matriz de permisos --}}
    <section class="adm-card">
        <div class="adm-card__head">
            <div>
                <h2 class="adm-card__title">Matriz de permisos</h2>
                <p class="adm-card__subtitle">Una lectura rápida de qué sección abre cada rol.</p>
            </div>
        </div>
        <div class="adm-card__body adm-card__body--flush">
            <div class="adm-table-scroll">
                <table class="adm-table adm-table--matrix">
                    <thead>
                        <tr>
                            <th>Sección</th>
                            @foreach($roles as $role)
                                <th>{{ $role->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($permissions as $key => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                @foreach($roles as $role)
                                    <td>
                                        @if(in_array($key, $role->permissions, true))
                                            <span class="adm-matrix__yes" title="Permitido"><x-admin.icon name="check" :size="14" /></span>
                                        @else
                                            <span class="adm-matrix__no" title="No permitido">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Altas --}}
    <div class="access-grid">
        <form method="POST" action="{{ route('admin.users.store') }}" class="access-card" id="crear-usuario">
            @csrf
            <h3>Crear usuario</h3>
            <label>Nombre<input name="name" required maxlength="120" value="{{ old('name') }}"></label>
            <div class="access-card__row">
                <label>Usuario<input name="username" required value="{{ old('username') }}"></label>
                <label>Correo<input type="email" name="email" required value="{{ old('email') }}"></label>
            </div>
            <div class="access-card__row">
                <label>Contraseña<input type="password" name="password" required minlength="8"></label>
                <label>Repetir contraseña<input type="password" name="password_confirmation" required minlength="8"></label>
            </div>
            <label>
                Rol
                <select name="admin_role_id" required>
                    @foreach($roles->reject(fn ($role) => ! auth()->user()->isAdmin() && in_array('users', $role->permissions, true)) as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="adm-btn" type="submit" data-variant="primary">Crear usuario</button>
        </form>

        <form method="POST" action="{{ route('admin.roles.store') }}" class="access-card" id="crear-rol">
            @csrf
            <h3>Crear rol</h3>
            <label>Nombre del rol<input name="name" required maxlength="80" placeholder="Ej. Recepción"></label>
            <fieldset>
                <legend>Secciones permitidas</legend>
                <div class="access-permissions">
                    @foreach($permissions as $key => $label)
                        <label><input type="checkbox" name="permissions[]" value="{{ $key }}" {{ $key === 'users' && ! auth()->user()->isAdmin() ? 'disabled' : '' }}> {{ $label }}</label>
                    @endforeach
                </div>
            </fieldset>
            <button class="adm-btn" type="submit" data-variant="primary">Crear rol</button>
        </form>
    </div>
</div>
@endsection
