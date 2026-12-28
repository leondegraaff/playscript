import Pill from '@/components/pill';
import { duration } from '@/lib/duration';
import { t } from '@/lib/i18n';
import type { CostumeChange } from '@/types';

/** What a player has to know of a change that must be quick. */
export default function QuickChange({ change }: { change: CostumeChange }) {
    return (
        <section className="flex flex-col gap-2 rounded-lg border-2 border-green-bright bg-surface p-4">
            <div className="flex items-center justify-between gap-2">
                <h2 className="font-semibold">{t('changes.quick')}</h2>
                <Pill tone="negative">{duration(change.seconds)}</Pill>
            </div>
            <p className="break-words">
                {[
                    t('changes.from_to', {
                        from: change.from.name,
                        to: change.to.name,
                    }),
                    change.when,
                ].join(' · ')}
            </p>
            {change.what && <p className="break-words">{change.what}</p>}
            {change.help && (
                <p className="break-words text-muted">
                    {t('changes.help')}: {change.help}
                </p>
            )}
        </section>
    );
}
