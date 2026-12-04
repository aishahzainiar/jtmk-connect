<?php

use App\Models\AuditLog;
use Spatie\Activitylog\Actions\CleanActivityLogAction;
use Spatie\Activitylog\Actions\LogActivityAction;

return [
    // Deliberately not configurable: the audit log cannot be switched off.
    'enabled' => true,

    // Refuses updates and deletes, so the package's clean-up command cannot remove entries either.
    'activity_model' => AuditLog::class,

    'clean_after_days' => 36500,
    'default_log_name' => 'audit',
    'default_auth_driver' => null,
    'include_soft_deleted_subjects' => true,
    'default_except_attributes' => ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'token_hash'],
    'buffer' => ['enabled' => false],

    'actions' => [
        'log_activity' => LogActivityAction::class,
        'clean_log' => CleanActivityLogAction::class,
    ],
];
