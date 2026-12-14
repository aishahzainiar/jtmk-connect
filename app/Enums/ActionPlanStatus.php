<?php

namespace App\Enums;

enum ActionPlanStatus: string
{
    case Planned = 'planned';
    case Done = 'done';
    case Postponed = 'postponed';
    case Cancelled = 'cancelled';
}
