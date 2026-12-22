import type { InertiaLinkProps } from '@inertiajs/react';
import {
    BarChart3,
    Building2,
    CalendarClock,
    CalendarDays,
    ClipboardCheck,
    Download,
    FileCheck2,
    FolderOpen,
    GraduationCap,
    LayoutDashboard,
    Library,
    ListChecks,
    Megaphone,
    Pin,
    ScrollText,
    Settings,
    ShieldCheck,
    Users,
    type LucideIcon,
} from 'lucide-react';
import { t } from '@/lib/i18n';
import { dashboard, facilities, install } from '@/routes';
import actionPlans from '@/routes/action-plans';
import announcements from '@/routes/announcements';
import attendance from '@/routes/attendance';
import attendanceReports from '@/routes/attendance-reports';
import audit from '@/routes/audit';
import bookings from '@/routes/bookings';
import calendar from '@/routes/calendar';
import info from '@/routes/info';
import links from '@/routes/links';
import notices from '@/routes/notices';
import reports from '@/routes/reports';
import staff from '@/routes/staff';
import system from '@/routes/system';
import users from '@/routes/users';

export type NavItem = {
    key: string;
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon: LucideIcon;
    /** The route enforces the same permission on the server. */
    permission?: string;
};

const item = (
    key: string,
    href: NavItem['href'],
    icon: LucideIcon,
    permission?: string,
): NavItem => ({ key, title: t(`nav.${key}`), href, icon, permission });

const groups: { title: string; items: NavItem[] }[] = [
    {
        title: t('nav.main'),
        items: [
            item('dashboard', dashboard(), LayoutDashboard, 'dashboard.view'),
            item(
                'attendance',
                attendance.index(),
                ClipboardCheck,
                'attendance.view',
            ),
            item('calendar', calendar.index(), CalendarDays, 'calendar.view'),
            item('staff', staff.index(), Users, 'staff.view'),
            item('experts', staff.experts(), GraduationCap, 'staff.view'),
            item('facilities', facilities(), Building2, 'dashboard.view'),
        ],
    },
    {
        title: t('nav.communication'),
        items: [
            item(
                'announcements',
                announcements.index(),
                Megaphone,
                'announcements.view',
            ),
            item('notices', notices.index(), Pin, 'notices.view'),
            item('information', info.index(), Library, 'info.view'),
            item('links', links.index(), FolderOpen, 'info.view'),
            item(
                'attendance_reports',
                attendanceReports.index(),
                FileCheck2,
                'attendance.view',
            ),
            item(
                'action_plans',
                actionPlans.index(),
                ListChecks,
                'action-plans.view',
            ),
            item('bookings', bookings.index(), CalendarClock, 'dashboard.view'),
        ],
    },
    {
        title: t('nav.administration'),
        items: [
            item('reports', reports.index(), BarChart3, 'reports.view'),
            item('users', users.index(), ShieldCheck, 'users.view'),
            item('system', system.index(), Settings, 'settings.manage'),
            item('audit', audit.index(), ScrollText, 'audit.view'),
        ],
    },
];

export const installItem = item('install', install(), Download);

export function navigationFor(permissions: string[]) {
    return groups
        .map((group) => ({
            ...group,
            items: group.items.filter(
                ({ permission }) =>
                    permission === undefined ||
                    permissions.includes(permission),
            ),
        }))
        .filter((group) => group.items.length > 0);
}

/** Four shortcuts for phones. The rest are reached through "Lagi". */
export function bottomNavigationFor(permissions: string[]): NavItem[] {
    const keys = [
        'dashboard',
        'attendance',
        permissions.includes('announcements.view')
            ? 'announcements'
            : 'notices',
        'information',
    ];

    return navigationFor(permissions)
        .flatMap((group) => group.items)
        .filter(({ key }) => keys.includes(key))
        .sort((a, b) => keys.indexOf(a.key) - keys.indexOf(b.key))
        .map((entry) => ({ ...entry, title: t(`nav.short.${entry.key}`) }));
}
