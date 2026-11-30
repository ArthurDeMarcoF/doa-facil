<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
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

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }
}
