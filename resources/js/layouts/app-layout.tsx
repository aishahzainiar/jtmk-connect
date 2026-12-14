import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { LogoMark } from '@/components/app-logo';
import { AppSidebar } from '@/components/app-sidebar';
import { BottomNavigation } from '@/components/bottom-navigation';
import { ConnectionBanner } from '@/components/connection-banner';
import { NotificationBell } from '@/components/notification-bell';
import { LanguageSwitch } from '@/components/language-switch';
import {
    SidebarInset,
    SidebarProvider,
    SidebarTrigger,
} from '@/components/ui/sidebar';
import { UserMenu } from '@/components/user-menu';
import { useOfflineGuard } from '@/hooks/use-online';
import { t } from '@/lib/i18n';

/** Each page sets its heading with `Page.layout = { title }`. */
export default function AppLayout({
    title = '',
    children,
}: {
    title?: string;
    children: ReactNode;
}) {
    const { sidebarOpen } = usePage().props;

    useOfflineGuard();

    return (
        <SidebarProvider defaultOpen={sidebarOpen}>
            <a
                href="#content"
                className="sr-only rounded-md bg-primary px-4 py-3 text-primary-foreground focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50"
            >
                {t('nav.skip')}
            </a>
            <AppSidebar />
            <SidebarInset className="min-w-0 overflow-x-clip">
                <header className="sticky top-0 z-10 border-b bg-card/95 pt-[env(safe-area-inset-top)]">
                    <div className="flex h-16 items-center gap-3 px-4 md:px-6">
                        <LogoMark className="size-8 md:hidden" />
                        <SidebarTrigger className="-ml-2 hidden md:inline-flex md:size-9" />
                        <h1 className="min-w-0 flex-1 truncate text-lg font-semibold tracking-tight text-navy">
                            {title}
                        </h1>
                        <LanguageSwitch className="hidden md:flex" />
                        <NotificationBell />
                        <UserMenu />
                    </div>
                    <ConnectionBanner />
                </header>
                <div
                    id="content"
                    tabIndex={-1}
                    className="mx-auto w-full max-w-7xl flex-1 p-4 pb-[calc(5.5rem+env(safe-area-inset-bottom))] outline-none md:p-6"
                >
                    {children}
                </div>
            </SidebarInset>
            <BottomNavigation />
        </SidebarProvider>
    );
}
