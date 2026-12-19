<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    protected $fillable = [
        'client_id', 'customer_name', 'phone', 'date', 'time', 'party_size',
        'children_count', 'high_chair_count', 'comments', 'occasion', 'status',
        'contact_count', 'seen_at', 'origin_id',
    ];

    protected $casts = [
        'date' => 'date',
        'party_size' => 'integer',
        'children_count' => 'integer',
        'high_chair_count' => 'integer',
        'contact_count' => 'integer',
        'seen_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Canal por el que llegó la reserva (web, teléfono, Maps, Groupon…). */
    public function origin(): BelongsTo
    {
        return $this->belongsTo(ReservationOrigin::class, 'origin_id');
    }
}
