<?php

namespace App\Enums;

enum DonationStatus: string
{
    case Pending = 'pending';
    case Received = 'received';
    case Cancelled = 'cancelled';
}
