import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { useSidebar } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { bottomNavigationFor } from '@/lib/navigation';
import { cn } from '@/lib/utils';

const itemClass =
    'flex min-h-14 flex-1 flex-col items-center justify-center gap-1 text-xs font-medium text-muted-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset';

export function BottomNavigation() {
    const { auth } = usePage().props;
    const { setOpenMobile } = useSidebar();
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <nav
            aria-label={t('nav.main')}
            className="fixed inset-x-0 bottom-0 z-20 flex border-t bg-card pb-[env(safe-area-inset-bottom)] md:hidden"
        >
            {bottomNavigationFor(auth.user.permissions).map((item) => {
                const active = isCurrentOrParentUrl(item.href);

                return (
                    <Link
                        key={item.key}
                        href={item.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(itemClass, active && 'text-primary')}
                    >
                        <item.icon className="size-5" aria-hidden="true" />
                        {item.title}
                    </Link>
                );
            })}
            <button
                type="button"
                className={itemClass}
                aria-haspopup="dialog"
                onClick={() => setOpenMobile(true)}
            >
                <Menu className="size-5" aria-hidden="true" />
                {t('nav.short.more')}
            </button>
        </nav>
    );
}
