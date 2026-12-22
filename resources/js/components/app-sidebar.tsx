import { Link, usePage } from '@inertiajs/react';
import { LogoMark } from '@/components/app-logo';
import { LanguageSwitch } from '@/components/language-switch';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { installItem, navigationFor, type NavItem } from '@/lib/navigation';
import { dashboard } from '@/routes';

function NavLink({ item }: { item: NavItem }) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { setOpenMobile } = useSidebar();
    const active = isCurrentOrParentUrl(item.href);
    const {
        waiting,
        waiting_attendance,
        waiting_reports,
        waiting_plans,
        waiting_bookings,
        plan_tasks,
    } = usePage().props.notifications;
    // What this user still has to do there.
    const count =
        {
            notices: waiting,
            attendance: waiting_attendance,
            attendance_reports: waiting_reports,
            action_plans: waiting_plans + plan_tasks,
            bookings: waiting_bookings,
        }[item.key] ?? 0;

    return (
        <SidebarMenuItem>
            <SidebarMenuButton
                asChild
                isActive={active}
                tooltip={{ children: item.title }}
                className="h-11 data-[active=true]:bg-sidebar-primary/15 data-[active=true]:text-sidebar-primary data-[active=true]:shadow-[inset_3px_0_0_var(--sidebar-primary)] md:h-9"
            >
                <Link
                    href={item.href}
                    aria-current={active ? 'page' : undefined}
                    onClick={() => setOpenMobile(false)}
                >
                    <item.icon />
                    <span>{item.title}</span>
                </Link>
            </SidebarMenuButton>
            {count > 0 && (
                <SidebarMenuBadge className="top-3 bg-sidebar-ring font-bold text-sidebar peer-hover/menu-button:text-sidebar peer-data-[active=true]/menu-button:text-sidebar peer-data-[size=default]/menu-button:top-3 md:peer-data-[size=default]/menu-button:top-2">
                    {count}
                    <span className="sr-only">{t('notices.waiting')}</span>
                </SidebarMenuBadge>
            )}
        </SidebarMenuItem>
    );
}

export function AppSidebar() {
    const { auth, name } = usePage().props;

    return (
        <Sidebar collapsible="icon">
            <SidebarHeader className="pt-[max(0.5rem,env(safe-area-inset-top))]">
                <Link
                    href={dashboard()}
                    className="flex items-center gap-3 rounded-md p-1 outline-none group-data-[collapsible=icon]:p-0 focus-visible:ring-2 focus-visible:ring-sidebar-ring"
                >
                    <LogoMark className="group-data-[collapsible=icon]:size-8" />
                    <span className="grid group-data-[collapsible=icon]:hidden">
                        <span className="font-display text-lg leading-tight font-bold text-white">
                            {name}
                        </span>
                        <span className="text-xs">
                            Politeknik Sultan Idris Shah
                        </span>
                    </span>
                </Link>
            </SidebarHeader>

            <SidebarContent>
                <nav aria-label={t('nav.menu')}>
                    {navigationFor(auth.user.permissions).map((group) => (
                        <SidebarGroup key={group.title}>
                            <SidebarGroupLabel className="text-sidebar-foreground/80">
                                {group.title}
                            </SidebarGroupLabel>
                            <SidebarMenu>
                                {group.items.map((item) => (
                                    <NavLink key={item.key} item={item} />
                                ))}
                            </SidebarMenu>
                        </SidebarGroup>
                    ))}
                </nav>
            </SidebarContent>

            <SidebarFooter className="pb-[max(0.5rem,env(safe-area-inset-bottom))]">
                <SidebarMenu>
                    <NavLink item={installItem} />
                </SidebarMenu>
                <LanguageSwitch className="w-fit border-sidebar-border text-white md:hidden" />
            </SidebarFooter>
        </Sidebar>
    );
}
