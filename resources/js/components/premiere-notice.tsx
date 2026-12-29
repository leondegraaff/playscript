import { router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import { premiere } from '@/routes/productions/tasks';
import type { PremiereChange } from '@/types';

/** '14 deadlines en 4 periodes' */
function whatMoves({ deadlines, periods }: PremiereChange): string {
    return [
        deadlines > 0 &&
            t(deadlines === 1 ? 'tasks.deadline_one' : 'tasks.deadline_many', {
                count: deadlines,
            }),
        periods > 0 &&
            t(periods === 1 ? 'tasks.period_one' : 'tasks.period_many', {
                count: periods,
            }),
    ]
        .filter(Boolean)
        .join(` ${t('tasks.and')} `);
}

/** Whether the deadlines go along. Nothing moves by itself. */
export default function PremiereNotice({
    production,
    change,
}: {
    production: string;
    change: PremiereChange;
}) {
    const answer = (moves: boolean) =>
        router.put(
            premiere(production),
            { from: change.from, to: change.to, moves },
            { preserveScroll: true, preserveState: true },
        );

    return (
        <section
            aria-label={t('tasks.premiere')}
            className="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-surface px-4 py-3"
        >
            <p>
                {t('tasks.premiere.moved', {
                    day: dayLabel(change.to),
                    old: dayLabel(change.from),
                })}{' '}
                {t('tasks.premiere.ask', { what: whatMoves(change) })}
            </p>
            <div className="flex flex-wrap gap-2">
                <Button variant="outline" onClick={() => answer(false)}>
                    {t('tasks.premiere.leave')}
                </Button>
                <Button variant="outline" onClick={() => answer(true)}>
                    {t('tasks.premiere.move')}
                </Button>
            </div>
        </section>
    );
}
