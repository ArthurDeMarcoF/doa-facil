<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institution extends Model
{
    protected $fillable = [
        'name',
        'description',
        'document',
        'phone',
        'email',
        'city',
        'state',
        'address',
        'active',
    ];

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function canPublishCampaigns(): bool
    {
        return $this->active;
    }

    public function representatives(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }
}
