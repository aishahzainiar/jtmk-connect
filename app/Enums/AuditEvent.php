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
    case StaffProfileUpdated = 'staff_profile_updated';
    case StaffDeleted = 'staff_deleted';
    case StaffLinked = 'staff_linked';
    case EventCreated = 'event_created';
    case EventUpdated = 'event_updated';
    case EventDeleted = 'event_deleted';
    case AnnouncementCreated = 'announcement_created';
    case AnnouncementUpdated = 'announcement_updated';
    case AnnouncementDeleted = 'announcement_deleted';
    case AttendanceCreated = 'attendance_created';
    case AttendanceUpdated = 'attendance_updated';
    case AttendanceVerified = 'attendance_verified';
    case AttendanceDeleted = 'attendance_deleted';
    case AttendanceExported = 'attendance_exported';
    case NoticeCreated = 'notice_created';
    case NoticeUpdated = 'notice_updated';
    case NoticePublished = 'notice_published';
    case NoticeDeleted = 'notice_deleted';
    case InfoCreated = 'info_created';
    case InfoUpdated = 'info_updated';
    case InfoDeleted = 'info_deleted';
    case LinkCreated = 'link_created';
    case LinkUpdated = 'link_updated';
    case LinkDeleted = 'link_deleted';
    case ReportCreated = 'report_created';
    case ReportUpdated = 'report_updated';
    case ReportSigned = 'report_signed';
    case ReportDeleted = 'report_deleted';
    case ReportsDownloaded = 'reports_downloaded';
    case PlanCreated = 'plan_created';
    case PlanUpdated = 'plan_updated';
    case PlanDeleted = 'plan_deleted';
    case PlanDocumentSubmitted = 'plan_document_submitted';
    case PlanDocumentVerified = 'plan_document_verified';
    case PlanDocumentReturned = 'plan_document_returned';
    case PlanExported = 'plan_exported';
    case RoomUpdated = 'room_updated';
    case BookingCreated = 'booking_created';
    case BookingUpdated = 'booking_updated';
    case BookingApproved = 'booking_approved';
    case BookingDeleted = 'booking_deleted';
    case SettingsUpdated = 'settings_updated';
}
