<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'admin_role_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function adminRole(): BelongsTo
    {
        return $this->belongsTo(AdminRole::class, 'admin_role_id');
    }

    public function isAdmin(): bool
    {
        return $this->adminRole?->slug === 'admin';
    }

    public function canAccess(string $permission): bool
    {
        return $this->isAdmin() || in_array($permission, $this->adminRole?->permissions ?? [], true);
    }

    public function canManageUsers(): bool
    {
        return $this->canAccess('users');
    }

    public function firstAccessibleAdminRoute(): ?string
    {
        foreach ([
            'dashboard' => 'admin.dashboard', 'calendar' => 'admin.calendar', 'clients' => 'admin.clients',
            'dishes' => 'admin.dishes', 'gallery' => 'admin.gallery', 'testimonials' => 'admin.testimonials',
            'hours' => 'admin.hours', 'profile' => 'admin.profile', 'content' => 'admin.content',
            'texts' => 'admin.texts', 'users' => 'admin.users.index',
        ] as $permission => $route) {
            if ($this->canAccess($permission)) return $route;
        }

        return null;
    }
}
