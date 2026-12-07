@extends('layouts.admin')

@section('title', 'Configuración · Amaranta Gótico')

@section('content')
<section class="adm-settings-page">
    <header class="adm-settings-head">
        <span class="adm-eyebrow">Ajustes del restaurante</span>
        <h1>Configuración</h1>
        <p>Gestiona los accesos del equipo y los ajustes del restaurante.</p>
    </header>

    <div class="adm-settings-grid">
        @foreach ([['hours','admin.hours','clock','Horarios','Define los días de apertura y los turnos disponibles.'], ['profile','admin.profile','user','Mi perfil','Actualiza nombre, correo y contraseña.'], ['content','admin.content','file-text','Contenido web','Edita la información y las secciones principales.'], ['texts','admin.texts','type','Textos de la web','Revisa y modifica etiquetas y mensajes.']] as [$permission,$route,$icon,$label,$description])
            @if(auth()->user()->canAccess($permission))
                <a href="{{ route($route) }}" class="adm-settings-card"><span class="adm-settings-card__icon"><x-admin.icon :name="$icon" :size="21" /></span><span class="adm-settings-card__copy"><strong>{{ $label }}</strong><small>{{ $description }}</small></span><span class="adm-settings-card__action">Gestionar <x-admin.icon name="chevron-right" :size="15" /></span></a>
            @endif
        @endforeach
    </div>

    @if(auth()->user()->canManageUsers())
        <div class="access-panel">
            <div class="access-panel__heading"><div><span class="adm-eyebrow">Equipo</span><h2>Usuarios y roles</h2><p>Crea accesos y decide qué secciones puede gestionar cada persona.</p></div></div>

            <div class="access-grid">
                <form method="POST" action="{{ route('admin.users.store') }}" class="access-card">@csrf
                    <h3>Crear usuario</h3>
                    <label>Nombre<input name="name" required maxlength="120" value="{{ old('name') }}"></label>
                    <div class="access-card__row"><label>Usuario<input name="username" required value="{{ old('username') }}"></label><label>Correo<input type="email" name="email" required value="{{ old('email') }}"></label></div>
                    <div class="access-card__row"><label>Contraseña<input type="password" name="password" required minlength="8"></label><label>Repetir contraseña<input type="password" name="password_confirmation" required minlength="8"></label></div>
                    <label>Rol<select name="admin_role_id" required>@foreach($roles->reject(fn($r) => !auth()->user()->isAdmin() && in_array('users',$r->permissions,true)) as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach</select></label>
                    <button class="adm-btn" type="submit" data-variant="primary">Crear usuario</button>
                </form>

                <form method="POST" action="{{ route('admin.roles.store') }}" class="access-card">@csrf
                    <h3>Crear rol</h3><label>Nombre del rol<input name="name" required maxlength="80" placeholder="Ej. Recepción"></label>
                    <fieldset><legend>Secciones permitidas</legend><div class="access-permissions">@foreach($permissions as $key => $label)<label><input type="checkbox" name="permissions[]" value="{{ $key }}" {{ $key === 'users' && !auth()->user()->isAdmin() ? 'disabled' : '' }}> {{ $label }}</label>@endforeach</div></fieldset>
                    <button class="adm-btn" type="submit" data-variant="primary">Crear rol</button>
                </form>
            </div>

            <div class="access-card access-card--wide"><h3>Personas con acceso</h3><div class="adm-table-scroll"><table class="adm-table"><thead><tr><th>Persona</th><th>Usuario</th><th>Rol y permisos</th><th>Contraseña nueva</th><th></th></tr></thead><tbody>
                @foreach($users as $managedUser)<tr><td>{{ $managedUser->name }}<span class="adm-table__sub">{{ $managedUser->email }}</span></td><td>{{ $managedUser->username }}</td><td colspan="3"><div class="access-user-edit"><form method="POST" action="{{ route('admin.users.update',$managedUser) }}">@csrf @method('PATCH')<input name="name" aria-label="Nombre" value="{{ $managedUser->name }}" required><input name="username" aria-label="Usuario" value="{{ $managedUser->username }}" required><input name="email" aria-label="Correo" value="{{ $managedUser->email }}" required><select name="admin_role_id" aria-label="Rol">@foreach($roles->reject(fn($r) => !auth()->user()->isAdmin() && in_array('users',$r->permissions,true)) as $role)<option value="{{ $role->id }}" @selected($managedUser->admin_role_id === $role->id)>{{ $role->name }}</option>@endforeach</select><input name="password" type="password" placeholder="Nueva contraseña" autocomplete="new-password"><input name="password_confirmation" type="password" placeholder="Repetir contraseña" autocomplete="new-password"><button type="submit" class="adm-btn" data-variant="secondary">Guardar</button></form>
                    @if(!$managedUser->is(auth()->user()) && (!$managedUser->isAdmin() || auth()->user()->isAdmin()))<form method="POST" action="{{ route('admin.users.destroy',$managedUser) }}" data-confirm="Eliminar este usuario y revocar su acceso?">@csrf @method('DELETE')<button class="adm-btn" data-variant="danger">Eliminar</button></form>@endif
                </div></td></tr>@endforeach
            </tbody></table></div></div>

            <div class="access-card access-card--wide"><h3>Roles disponibles</h3><div class="access-role-list">
                @foreach($roles as $role)<div class="access-role"><div class="access-role__detail"><strong>{{ $role->name }}</strong><span>{{ $role->users_count }} usuario{{ $role->users_count === 1 ? '' : 's' }} · {{ collect($role->permissions)->map(fn($p) => $permissions[$p] ?? $p)->join(', ') }}</span></div>
                    @if(!$role->is_system)<details class="access-role__edit"><summary>Editar permisos</summary><form method="POST" action="{{ route('admin.roles.update',$role) }}">@csrf @method('PATCH')<label>Nombre<input name="name" required value="{{ $role->name }}"></label><div class="access-permissions">@foreach($permissions as $key => $label)@if(auth()->user()->isAdmin() || $key !== 'users')<label><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key,$role->permissions,true))> {{ $label }}</label>@endif @endforeach</div><button class="adm-btn" data-variant="secondary">Guardar rol</button></form></details><form method="POST" action="{{ route('admin.roles.destroy',$role) }}" data-confirm="Eliminar este rol?">@csrf @method('DELETE')<button class="adm-btn" data-variant="danger">Eliminar</button></form>@else<span class="access-role__badge">Rol del sistema</span>@endif
                </div>@endforeach
            </div></div>
        </div>
    @endif
</section>
<style>
.access-panel{margin-top:30px}.access-panel__heading{margin-bottom:18px}.access-panel__heading h2{margin:5px 0;font-size:23px}.access-panel__heading p{margin:0;color:var(--adm-muted);font-size:13px}.access-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-bottom:16px}.access-card{padding:20px;border:1px solid var(--adm-line);border-radius:16px;background:var(--adm-surface,rgba(255,255,255,.025));min-width:0}.access-card h3{margin:0 0 16px;font-size:15px}.access-card label{display:flex;flex-direction:column;gap:6px;margin-bottom:12px;font-size:12px;color:var(--adm-muted)}.access-card input:not([type=checkbox]),.access-card select{min-width:0;width:100%;padding:10px 11px;border:1px solid var(--adm-line);border-radius:9px;background:var(--adm-bg);color:var(--adm-text);font:inherit}.access-card__row{display:grid;grid-template-columns:1fr 1fr;gap:10px}.access-card fieldset{border:1px solid var(--adm-line);border-radius:10px;padding:12px;margin:4px 0 16px}.access-card legend{padding:0 5px;color:var(--adm-muted);font-size:12px}.access-permissions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.access-permissions label{display:flex;flex-direction:row;align-items:center;margin:0;color:var(--adm-text);font-size:12px}.access-card--wide{margin-bottom:16px}.access-user-edit{display:flex;align-items:center;gap:8px}.access-user-edit>form:first-child{display:grid;grid-template-columns:repeat(7,minmax(90px,1fr));gap:7px;flex:1}.access-user-edit input,.access-user-edit select{width:100%;min-width:0;padding:8px;border:1px solid var(--adm-line);border-radius:8px;background:var(--adm-bg);color:var(--adm-text)}.access-role-list{display:grid;gap:9px}.access-role{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:13px;border:1px solid var(--adm-line);border-radius:10px}.access-role strong,.access-role span{display:block}.access-role__detail span{margin-top:4px;color:var(--adm-muted);font-size:12px}.access-role__badge{font-size:11px!important;color:var(--adm-muted)}.access-role__edit{margin-left:auto}.access-role__edit summary{cursor:pointer;color:var(--adm-accent);font-size:12px}.access-role__edit form{min-width:300px;padding:14px;position:absolute;z-index:3;border:1px solid var(--adm-line);border-radius:12px;background:var(--adm-bg);box-shadow:0 12px 30px #0003}.access-role__edit input:not([type=checkbox]){width:100%;margin:8px 0;padding:9px;border:1px solid var(--adm-line);border-radius:8px;background:var(--adm-bg);color:var(--adm-text)}
@media(max-width:850px){.access-grid{grid-template-columns:1fr}.access-user-edit{align-items:stretch;flex-direction:column}.access-user-edit>form:first-child{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:560px){.access-card__row{grid-template-columns:1fr}.access-user-edit>form:first-child{grid-template-columns:1fr}.access-permissions{grid-template-columns:1fr}}
</style>
@endsection
