<?php

namespace App\Enums;

enum CategoryKind: string
{
    case Present = 'present';
    case Leave = 'leave';
    case Movement = 'movement';
}
