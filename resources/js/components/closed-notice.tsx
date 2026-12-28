import { usePage } from '@inertiajs/react';
import { formatDay } from '@/lib/dates';
import { t } from '@/lib/i18n';

export default function ClosedNotice() {
    const day = usePage().props.currentProduction?.closed_on;

    return (
        day && (
            <p className="rounded-lg border bg-surface px-4 py-3">
                {t('production.closed', { day: formatDay(`${day}T12:00`) })}
            </p>
        )
    );
}
