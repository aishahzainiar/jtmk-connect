<?php

namespace App\Enums;

enum PlanDocumentStatus: string
{
    case Submitted = 'submitted';
    case Verified = 'verified';
    /** Sent back with a reason. A new file must be uploaded. */
    case Returned = 'returned';
}
