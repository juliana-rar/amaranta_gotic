<?php

namespace Database\Seeders;

use App\Models\ReservationOrigin;
use Illuminate\Database\Seeder;

class ReservationOriginSeeder extends Seeder
{
    /**
     * Canales por defecto de las reservas. Idempotente: se puede ejecutar
     * tantas veces como haga falta sin duplicar ni pisar cambios del panel.
     */
    public function run(): void
    {
        $origins = [
            ['name' => 'Web', 'slug' => 'web', 'color' => '#7aa7d8'],
            ['name' => 'Teléfono', 'slug' => 'telefono', 'color' => '#d99a55'],
            ['name' => 'Google Maps', 'slug' => 'google-maps', 'color' => '#5fae83'],
            ['name' => 'Groupon', 'slug' => 'groupon', 'color' => '#d97791'],
            ['name' => 'Otro', 'slug' => 'otro', 'color' => '#8b8fa3'],
        ];

        foreach ($origins as $origin) {
            ReservationOrigin::firstOrCreate(['slug' => $origin['slug']], $origin + ['is_active' => true]);
        }
    }
}
