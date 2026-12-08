<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    protected $fillable = [
        'client_id', 'customer_name', 'phone', 'date', 'time', 'party_size',
        'children_count', 'high_chair_count', 'comments', 'occasion', 'status',
        'contact_count', 'seen_at',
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
}
