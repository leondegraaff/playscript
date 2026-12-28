import Pill from '@/components/pill';
import { t } from '@/lib/i18n';
import { lookStatus } from '@/lib/work';
import type { LookItem } from '@/types';

const tones = {
    todo: 'quiet',
    doing: 'outline',
    done: 'positive',
    late: 'negative',
} as const;

export default function LookStatus({ items }: { items: LookItem[] }) {
    const status = lookStatus(items);

    return <Pill tone={tones[status]}>{t(`looks.status.${status}`)}</Pill>;
}
