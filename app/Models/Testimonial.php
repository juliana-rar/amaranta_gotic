<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'author_name',
        'quote',
        'rating',
        'source',
        'source_url',
        'author_avatar',
        'google_review_name',
        'is_visible',
        'display_order',
        'published_at',
    ];

    protected $casts = [
        'display_order' => 'integer',
        'rating' => 'integer',
        'is_visible' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }
}
