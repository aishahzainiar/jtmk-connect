import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

const tabs = [
    { title: t('account.profile'), href: edit() },
    { title: t('account.security'), href: editSecurity() },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <div className="max-w-2xl space-y-8">
            <nav
                className="flex gap-6 border-b"
                aria-label={t('account.settings')}
            >
                {tabs.map((tab) => (
                    <Link
                        key={tab.title}
                        href={tab.href}
                        aria-current={
                            isCurrentUrl(tab.href) ? 'page' : undefined
                        }
                        className="-mb-px flex min-h-11 items-center border-b-2 border-transparent text-sm font-medium text-muted-foreground aria-[current]:border-primary aria-[current]:text-foreground"
                    >
                        {tab.title}
                    </Link>
                ))}
            </nav>
            <section className="space-y-12">{children}</section>
        </div>
    );
}
