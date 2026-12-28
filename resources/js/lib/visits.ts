import { toast } from 'sonner';
import { t } from '@/lib/i18n';

/** A change on the page itself: nothing jumps, and what fails is said. */
export const planVisit = {
    preserveScroll: true,
    preserveState: true,
    onError: (errors: Record<string, string>) => {
        toast.error(
            Object.values(errors)[0] ?? t('common.something_went_wrong'),
        );
    },
};
