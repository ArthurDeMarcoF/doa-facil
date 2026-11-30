<?php

namespace App\Models;

use App\Enums\DonationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Donation extends Model
{
    protected $fillable = [
        'campaign_id',
        'user_id',
        'description',
        'quantity',
        'unit',
        'status',
        'received_at',
        'received_by',
    ];

    protected $attributes = ['status' => DonationStatus::Pending->value];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'status' => DonationStatus::class,
            'received_at' => 'immutable_datetime',
        ];
    }

    public function formattedQuantity(): string
    {
        $formatted = number_format((float) $this->quantity, 3, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
