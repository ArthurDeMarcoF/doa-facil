<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    public const MAX_GALLERY_IMAGES = 8;

    protected $fillable = [
        'institution_id',
        'title',
        'description',
        'needs',
        'image',
        'start_date',
        'end_date',
        'status',
    ];

    protected $attributes = ['status' => CampaignStatus::Open->value];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'status' => CampaignStatus::class,
        ];
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        $today = today()->toImmutable();
        $tomorrow = $today->addDay()->toDateString();

        return $query->where('status', CampaignStatus::Open->value)
            ->where('start_date', '<', $tomorrow)
            ->where(fn (Builder $dates) => $dates->whereNull('end_date')->orWhere('end_date', '>=', $today->toDateString()))
            ->whereHas('institution', fn (Builder $institution) => $institution->where('active', true));
    }

    public function isPubliclyVisible(): bool
    {
        return static::query()->publiclyVisible()->whereKey($this->getKey())->exists();
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(CampaignImage::class)->orderBy('position');
    }
}
