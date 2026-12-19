<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Canal por el que llegó una reserva (web, teléfono, Google Maps, Groupon…).
 *
 * Un origen desactivado deja de ofrecerse en los formularios, pero las
 * reservas históricas siguen mostrándolo hasta que se reasignen.
 */
class ReservationOrigin extends Model
{
    protected $fillable = [
        'name', 'slug', 'color', 'is_active',
    ];

    protected $attributes = [
        'color' => '#64748b',
        'is_active' => true,
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'origin_id');
    }
}
