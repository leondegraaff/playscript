import Pill from '@/components/pill';
import { t } from '@/lib/i18n';
import { statusLabel } from '@/lib/work';
import type { Work, WorkKind } from '@/types';

const tones = { todo: 'quiet', doing: 'outline', done: 'positive' } as const;

/** Too late and no longer in the script come before the status itself. */
export default function WorkStatus({
    kind,
    work,
}: {
    kind: WorkKind;
    work: Pick<Work, 'status' | 'group' | 'is_late' | 'is_orphaned'>;
}) {
    if (work.is_orphaned) {
        return <Pill tone="negative">{t('work_status.orphaned')}</Pill>;
    }

    return work.is_late ? (
        <Pill tone="negative">{t('work_status.late')}</Pill>
    ) : (
        <Pill tone={tones[work.group]}>{statusLabel(kind, work.status)}</Pill>
    );
}
