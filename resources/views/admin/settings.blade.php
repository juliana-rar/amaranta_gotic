@extends('layouts.admin')

@section('title', 'Configuración · Amaranta Gótico')

@section('content')
<section class="adm-settings-page">
    <header class="adm-settings-head">
        <span class="adm-eyebrow">Ajustes del restaurante</span>
        <h1>Configuración</h1>
        <p>Gestiona los ajustes del restaurante y el acceso del equipo.</p>
    </header>

    <div class="adm-settings-grid">
        @foreach ([['hours','admin.hours','clock','Horarios','Define los días de apertura y los turnos disponibles.'], ['profile','admin.profile','user','Mi perfil','Actualiza nombre, correo y contraseña.'], ['content','admin.content','file-text','Contenido web','Edita la información y las secciones principales.'], ['texts','admin.texts','type','Textos de la web','Revisa y modifica etiquetas y mensajes.']] as [$permission,$route,$icon,$label,$description])
            @if(auth()->user()->canAccess($permission))
                <a href="{{ route($route) }}" class="adm-settings-card"><span class="adm-settings-card__icon"><x-admin.icon :name="$icon" :size="21" /></span><span class="adm-settings-card__copy"><strong>{{ $label }}</strong><small>{{ $description }}</small></span><span class="adm-settings-card__action">Gestionar <x-admin.icon name="chevron-right" :size="15" /></span></a>
            @endif
        @endforeach

        @if(auth()->user()->canManageUsers())
            <a href="{{ route('admin.users.index') }}" class="adm-settings-card adm-settings-card--wide"><span class="adm-settings-card__icon"><x-admin.icon name="users" :size="21" /></span><span class="adm-settings-card__copy"><strong>Usuarios y roles</strong><small>Personas con acceso, roles disponibles y qué secciones puede gestionar cada una.</small></span><span class="adm-settings-card__action">Gestionar <x-admin.icon name="chevron-right" :size="15" /></span></a>
        @endif
    </div>
</section>
@endsection
