import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { LogoMark } from '@/components/app-logo';
import { ConnectionBanner } from '@/components/connection-banner';
import { LanguageSwitch } from '@/components/language-switch';
import { useOfflineGuard } from '@/hooks/use-online';
import { t } from '@/lib/i18n';

export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: ReactNode;
}) {
    const { name } = usePage().props;

    useOfflineGuard();

    return (
        <div className="grid min-h-svh grid-rows-[auto_1fr] bg-card lg:grid-cols-[5fr_7fr] lg:grid-rows-1">
            <div className="flex flex-col justify-between gap-6 bg-navy px-6 pt-[max(1.5rem,env(safe-area-inset-top))] pb-6 text-white lg:p-12">
                <div className="flex items-center gap-3">
                    <LogoMark className="size-11" />
                    <div>
                        <p className="text-lg font-semibold tracking-tight">
                            {name}
                        </p>
                        <p className="text-sm text-sidebar-foreground">
                            JTMK, Politeknik Sultan Idris Shah
                        </p>
                    </div>
                </div>
                <p className="hidden max-w-[16ch] text-4xl leading-tight font-semibold tracking-tight text-balance lg:block">
                    {t('tagline')}
                </p>
            </div>
            <div className="flex flex-col">
                <ConnectionBanner />
                <div className="flex justify-end p-4">
                    <LanguageSwitch />
                </div>
                <main className="mx-auto flex w-full max-w-sm flex-1 flex-col gap-8 px-6 pt-4 pb-12 lg:justify-center lg:pt-0 lg:pb-24">
                    <div className="space-y-2">
                        <h1 className="text-2xl font-semibold tracking-tight text-navy">
                            {title}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    {children}
                </main>
            </div>
        </div>
    );
}
