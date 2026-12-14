<?php

namespace App\Enums;

/** Each case needs a label in lang/{ms,en}/ui.php under audit.event. */
enum AuditEvent: string
{
    case Login = 'login';
    case PasswordChanged = 'password_changed';
    case PasswordReset = 'password_reset';
    case PasswordResetSent = 'password_reset_sent';
    case TwoFactorEnabled = 'two_factor_enabled';
    case TwoFactorDisabled = 'two_factor_disabled';
    case ProfileUpdated = 'profile_updated';
    case InvitationSent = 'invitation_sent';
    case InvitationResent = 'invitation_resent';
    case InvitationRevoked = 'invitation_revoked';
    case InvitationAccepted = 'invitation_accepted';
    case SuperAdminCreated = 'super_admin_created';
    case UserCreated = 'user_created';
    case UserUpdated = 'user_updated';
    case UserDeleted = 'user_deleted';
    case RoleChanged = 'role_changed';
    case UserActivated = 'user_activated';
    case UserDeactivated = 'user_deactivated';
    case StaffCreated = 'staff_created';
    case StaffUpdated = 'staff_updated';
    case StaffDeleted = 'staff_deleted';
    case StaffLinked = 'staff_linked';
    case SettingsUpdated = 'settings_updated';
}
