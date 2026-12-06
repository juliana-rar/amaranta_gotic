@extends('layouts.admin')

@section('title', 'Configuración · Amaranta Gótico')

@section('content')
<section class="adm-settings-page">
    <header class="adm-settings-head">
        <span class="adm-eyebrow">Ajustes del restaurante</span>
        <h1>Configuración</h1>
        <p>Gestiona los datos que cambian de vez en cuando desde un solo lugar.</p>
    </header>

    <div class="adm-settings-grid">
        <a href="{{ route('admin.hours') }}" class="adm-settings-card">
            <span class="adm-settings-card__icon"><x-admin.icon name="clock" :size="21" /></span>
            <span class="adm-settings-card__copy"><strong>Horarios</strong><small>Define los días de apertura y los turnos disponibles.</small></span>
            <span class="adm-settings-card__action">Gestionar <x-admin.icon name="chevron-right" :size="15" /></span>
        </a>
        <a href="{{ route('admin.profile') }}" class="adm-settings-card">
            <span class="adm-settings-card__icon"><x-admin.icon name="user" :size="21" /></span>
            <span class="adm-settings-card__copy"><strong>Mi perfil</strong><small>Actualiza tu nombre, correo y contraseña de acceso.</small></span>
            <span class="adm-settings-card__action">Gestionar <x-admin.icon name="chevron-right" :size="15" /></span>
        </a>
        <a href="{{ route('admin.content') }}" class="adm-settings-card">
            <span class="adm-settings-card__icon"><x-admin.icon name="file-text" :size="21" /></span>
            <span class="adm-settings-card__copy"><strong>Contenido web</strong><small>Edita la información y las secciones principales del sitio.</small></span>
            <span class="adm-settings-card__action">Gestionar <x-admin.icon name="chevron-right" :size="15" /></span>
        </a>
        <a href="{{ route('admin.texts') }}" class="adm-settings-card">
            <span class="adm-settings-card__icon"><x-admin.icon name="type" :size="21" /></span>
            <span class="adm-settings-card__copy"><strong>Textos de la web</strong><small>Revisa y modifica etiquetas, mensajes y traducciones.</small></span>
            <span class="adm-settings-card__action">Gestionar <x-admin.icon name="chevron-right" :size="15" /></span>
        </a>
    </div>
</section>
@endsection
