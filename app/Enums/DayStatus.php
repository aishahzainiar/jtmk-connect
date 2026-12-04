<?php

namespace App\Enums;

/**
 * The single status a staff member holds on one date.
 */
enum DayStatus: string
{
    case Present = 'present';
    case Leave = 'leave';
    case Movement = 'movement';
    case Pending = 'pending';
}
