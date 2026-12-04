<?php

namespace App\Enums;

enum EmploymentStatus: string
{
    case Active = 'active';
    case StudyLeave = 'study_leave';
    case Transferred = 'transferred';
    case Retired = 'retired';
}
