import { Head } from '@inertiajs/react';
import { LogoMark } from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { home } from '@/routes';

export default function ErrorPage({ status }: { status: number }) {
    const message = t(`errors.${status}`);

    return (
        <main className="flex min-h-svh flex-col items-center justify-center gap-4 p-6 text-center">
            <Head title={message} />
            <LogoMark className="size-12" />
            <p className="text-muted-foreground tabular-nums">{status}</p>
            <h1 className="max-w-md text-xl font-semibold text-balance text-navy">
                {message}
            </h1>
            <Button asChild>
                {/* A full page load also recovers from an expired session. */}
                <a href={home.url()}>{t('errors.home')}</a>
            </Button>
        </main>
    );
}
