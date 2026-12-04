import { router } from '@inertiajs/react';
import { locale, t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { update } from '@/routes/locale';

/** Text is loaded with the first page, so changing language reloads it. */
function change(next: 'ms' | 'en') {
    if (next !== locale) {
        router.post(
            update(),
            { locale: next },
            { onSuccess: () => window.location.reload() },
        );
    }
}

export function LanguageSwitch({ className }: { className?: string }) {
    return (
        <div
            role="group"
            aria-label={t('nav.language')}
            className={cn('flex rounded-md border p-0.5 text-xs', className)}
        >
            {(['ms', 'en'] as const).map((code) => (
                <button
                    key={code}
                    type="button"
                    lang={code}
                    aria-pressed={locale === code}
                    aria-label={code === 'ms' ? 'Bahasa Melayu' : 'English'}
                    onClick={() => change(code)}
                    className="min-h-10 min-w-11 rounded-sm px-2 font-medium outline-none focus-visible:ring-2 focus-visible:ring-ring aria-pressed:bg-primary aria-pressed:text-primary-foreground md:min-h-7 md:min-w-9"
                >
                    {code === 'ms' ? 'BM' : 'EN'}
                </button>
            ))}
        </div>
    );
}
