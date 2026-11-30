<?php

namespace App\Enums;

enum CampaignStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
}
