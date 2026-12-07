<?php

namespace App\Support;

class AdminPermissionCatalog
{
    public static function options(): array
    {
        return [
            'dashboard' => 'Panel',
            'calendar' => 'Calendario y reservas',
            'clients' => 'Clientes',
            'dishes' => 'Carta',
            'gallery' => 'Galería',
            'testimonials' => 'Opiniones',
            'hours' => 'Horarios',
            'profile' => 'Mi perfil',
            'content' => 'Contenido web',
            'texts' => 'Textos de la web',
            'users' => 'Usuarios y roles',
        ];
    }
}
