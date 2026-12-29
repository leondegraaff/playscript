import Pill from '@/components/pill';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import type { Work } from '@/types';

/** The deadline, that stands out when it has passed. */
export default function WorkDue({
    work,
}: {
    work: Pick<Work, 'deadline' | 'is_late'>;
}) {
    if (work.deadline === null) {
        return null;
    }

    return work.is_late ? (
        <Pill tone="negative">
            <span className="sr-only">{t('work_status.late')} </span>
            {dayLabel(work.deadline)}
        </Pill>
    ) : (
        <span className="text-small text-muted">{dayLabel(work.deadline)}</span>
    );
}
