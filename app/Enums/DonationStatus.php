<?php

namespace App\Enums;

enum DonationStatus: string
{
    case Pending = 'pending';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Received => 'Recebida',
            self::Cancelled => 'Cancelada',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Received => 'success',
            self::Cancelled => 'danger',
        };
    }
}
