<?php

namespace App\Enums;

enum BookingStatus: string
{
    /** Applied for. It holds the slot until someone approves or refuses it. */
    case Pending = 'pending';

    case Approved = 'approved';
}
