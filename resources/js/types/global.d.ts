import type { Auth } from '@/types/auth';
import type { NotificationSummary } from '@/types/models';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            locale: 'ms' | 'en';
            auth: Auth;
            /** Null for visitors. Pages with the menu always have it. */
            notifications: NotificationSummary;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
