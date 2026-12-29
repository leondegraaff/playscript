import type { Language } from '@/lib/i18n';
import type { CurrentProduction, ProductionSummary, User } from '@/types';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            /** What the page is in. */
            locale: Language;
            donationUrl: string;
            manualUrl: string;
            /** What the tool itself is, for whoever it is shared with. */
            website: string;
            auth: { user: User | null };
            productions: ProductionSummary[];
            currentProduction: CurrentProduction | null;
            /** Changes of costume that are too tight; only where the departments are. */
            tightChanges: number | null;
            [key: string]: unknown;
        };
    }
}
