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
