@extends('layouts.admin')

@section('title', 'Mi perfil · Amaranta Gótico')
@section('crumb', 'Mi perfil')

@section('content')
@php
    $initials = collect(explode(' ', trim((string) $user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->implode('');
    $initials = $initials !== '' ? mb_strtoupper($initials) : 'AG';
@endphp

<x-admin.page-head
    eyebrow="Cuenta"
    title="Mi perfil"
    subtitle="Gestiona tus datos de acceso y la seguridad de tu cuenta."
/>

<div class="adm-profile-layout">
    <aside class="adm-card adm-profile-card">
        <div class="adm-card__body">
            <span class="adm-profile-avatar">{{ $initials }}</span>
            <h2 class="adm-profile-name">{{ $user->name }}</h2>
            <span class="adm-profile-username">{{ '@'.$user->username }}</span>

            <div class="adm-profile-meta">
                <div>
                    <x-admin.icon name="mail" :size="16" />
                    <span>{{ $user->email }}</span>
                </div>
                <div>
                    <x-admin.icon name="shield" :size="16" />
                    <span>Administrador</span>
                </div>
                <div>
                    <x-admin.icon name="calendar" :size="16" />
                    <span>Desde {{ $user->created_at?->translatedFormat('F Y') ?? '—' }}</span>
                </div>
            </div>

            <div class="adm-profile-links">
                <a href="/admin/contenido" class="adm-menu-item">
                    <x-admin.icon name="settings" :size="17" />
                    <span>Configuración del sitio</span>
                    <x-admin.icon name="chevron-right" :size="15" />
                </a>
                <a href="/admin/horarios" class="adm-menu-item">
                    <x-admin.icon name="clock" :size="17" />
                    <span>Horarios del local</span>
                    <x-admin.icon name="chevron-right" :size="15" />
                </a>
                <a href="/" target="_blank" rel="noopener" class="adm-menu-item">
                    <x-admin.icon name="external" :size="17" />
                    <span>Ver la web pública</span>
                    <x-admin.icon name="arrow-up-right" :size="15" />
                </a>
            </div>
        </div>
    </aside>

    <div class="adm-profile-main">
        <form method="POST" action="/admin/perfil" class="adm-card">
            @csrf
            <div class="adm-card__head">
                <div>
                    <h2 class="adm-card__title">Datos de la cuenta</h2>
                    <p class="adm-card__subtitle">Este usuario es el que utilizas para entrar al panel.</p>
                </div>
            </div>
            <div class="adm-card__body">
                <div class="adm-form-grid">
                    <x-admin.field name="name" label="Nombre" :value="$user->name" required />
                    <x-admin.field name="username" label="Usuario" :value="$user->username" required hint="Se usa para iniciar sesión." />
                </div>
                <x-admin.field name="email" label="Email" type="email" :value="$user->email" required />

                <div class="adm-divider">
                    <span>Cambiar contraseña</span>
                </div>
                <p class="adm-form-note">Completa estos campos solo si quieres establecer una nueva contraseña.</p>

                <x-admin.field name="current_password" label="Contraseña actual" type="password" autocomplete="current-password" />
                <div class="adm-form-grid">
                    <x-admin.field name="password" label="Nueva contraseña" type="password" autocomplete="new-password" hint="Mínimo 6 caracteres." />
                    <x-admin.field name="password_confirmation" label="Confirmar contraseña" type="password" autocomplete="new-password" />
                </div>
            </div>
            <div class="adm-form-actions adm-form-actions--card">
                <button type="submit" class="adm-btn" data-variant="primary">
                    <x-admin.icon name="save" :size="16" />
                    Guardar cambios
                </button>
                <span class="adm-form-actions__hint">Los cambios de acceso se aplican de inmediato.</span>
            </div>
        </form>

        <div class="adm-tip">
            <x-admin.icon name="lock" :size="17" />
            <p>Usa una contraseña larga y única. Si compartes el panel con más personas, crea un usuario distinto para cada una.</p>
        </div>
    </div>
</div>
@endsection
