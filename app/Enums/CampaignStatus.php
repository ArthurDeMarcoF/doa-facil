<?php

namespace App\Enums;

enum CampaignStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberta',
            self::Closed => 'Encerrada',
            self::Cancelled => 'Cancelada',
        };
    }
}
