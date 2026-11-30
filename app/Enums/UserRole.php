<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Institution = 'institution';
    case Donor = 'donor';
}
