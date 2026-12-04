<?php

namespace App\Enums;

enum RecordStatus: string
{
    case Confirmed = 'confirmed';
    case Pending = 'pending';
    case Cancelled = 'cancelled';
}
