<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password'];

    protected $attributes = [
        'role' => UserRole::Donor->value,
        'active' => true,
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'active' => 'boolean',
        ];
    }

    public function hasRole(UserRole $role): bool
    {
        return $this->active && $this->role === $role;
    }

    public function representsInstitution(int $institutionId): bool
    {
        return $this->hasRole(UserRole::Institution)
            && ($this->relationLoaded('institutions')
                ? $this->institutions->contains($institutionId)
                : $this->institutions()->whereKey($institutionId)->exists());
    }

    public function institutions(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class)->withTimestamps();
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function receivedDonations(): HasMany
    {
        return $this->hasMany(Donation::class, 'received_by');
    }
}
