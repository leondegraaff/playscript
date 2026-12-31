import { Lock } from 'lucide-react';
import { t } from '@/lib/i18n';

/** On everything that the players do not know of. */
export default function HiddenPill() {
    return (
        <span className="inline-flex items-center gap-1.5 rounded-sm border border-dashed px-2 py-0.5 font-sans text-caption font-normal text-muted">
            <Lock className="size-3.5 shrink-0" aria-hidden="true" />
            {t('dossier.hidden')}
        </span>
    );
}
