import { Head } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { Section } from '@/components/section';
import { Button } from '@/components/ui/button';
import { useInstallPrompt } from '@/hooks/use-install-prompt';
import { t } from '@/lib/i18n';

const steps = (platform: 'iphone' | 'android') =>
    [1, 2, 3, 4].map((number) => t(`install.${platform}_${number}`));

export default function Install() {
    const { installed, install } = useInstallPrompt();

    return (
        <div className="max-w-3xl space-y-8">
            <Head title={t('nav.install')} />
            <div className="space-y-4">
                <p className="max-w-prose">{t('install.description')}</p>
                {installed && (
                    <p className="flex items-center gap-2 font-medium text-primary">
                        <CircleCheck className="size-5" aria-hidden="true" />
                        {t('install.installed')}
                    </p>
                )}
                {install && (
                    <Button size="lg" onClick={install}>
                        {t('install.button')}
                    </Button>
                )}
                <p className="max-w-prose text-sm text-muted-foreground">
                    {t('install.privacy')}
                </p>
            </div>
            <div className="grid gap-8 sm:grid-cols-2">
                {(['android', 'iphone'] as const).map((platform) => (
                    <Section key={platform} title={t(`install.${platform}`)}>
                        <ol className="list-decimal space-y-2 pl-5 text-sm marker:text-muted-foreground">
                            {steps(platform).map((step) => (
                                <li key={step}>{step}</li>
                            ))}
                        </ol>
                    </Section>
                ))}
            </div>
        </div>
    );
}

Install.layout = { title: t('nav.install') };
