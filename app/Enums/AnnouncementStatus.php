<?php

namespace App\Enums;

enum AnnouncementStatus: string
{
    case Draft = 'draft';
    case Prepared = 'prepared';
    case HandedOff = 'handed_off';
    case Confirmed = 'confirmed';
}
