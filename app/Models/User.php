<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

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

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->avatar) {
                return null;
            }

            $version = $this->updated_at?->timestamp.'-'.substr(hash('sha256', $this->avatar), 0, 12);

            return route('users.avatar', ['user' => $this, 'v' => $version]);
        });
    }

    protected function initials(): Attribute
    {
        return Attribute::get(fn (): string => Str::of($this->name ?? '')
            ->squish()
            ->explode(' ')
            ->take(2)
            ->map(fn (string $part): string => Str::substr(Str::upper($part), 0, 1))
            ->implode(''));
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
