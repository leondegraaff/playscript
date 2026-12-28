import Pill from '@/components/pill';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import type { Work } from '@/types';

/** The deadline, that stands out when it has passed. */
export default function WorkDue({
    work,
}: {
    work: Pick<Work, 'due_date' | 'is_late'>;
}) {
    if (work.due_date === null) {
        return null;
    }

    return work.is_late ? (
        <Pill tone="negative">
            <span className="sr-only">{t('work_status.late')} </span>
            {dayLabel(work.due_date)}
        </Pill>
    ) : (
        <span className="text-small text-muted">{dayLabel(work.due_date)}</span>
    );
}
