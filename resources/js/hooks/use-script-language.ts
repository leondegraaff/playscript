import { usePage } from '@inertiajs/react';
import type { Language } from '@/lib/i18n';

/** What the voices speak. */
export const useScriptLanguage = (): Language =>
    usePage().props.currentProduction?.language ?? 'nl';
