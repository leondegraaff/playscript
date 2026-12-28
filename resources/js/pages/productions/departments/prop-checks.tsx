import { router, usePage } from '@inertiajs/react';
import { toast } from 'sonner';
import CheckMark from '@/components/check-mark';
import DepartmentsPage from '@/components/departments-page';
import ProgressBar from '@/components/progress-bar';
import ShowDaySelect from '@/components/show-day-select';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index, update } from '@/routes/productions/prop-checks';
import type { CheckRound, SceneRef, ShowDay } from '@/types';

type Row = {
    id: number;
    name: string;
    location: string | null;
    is_checked: boolean;
};

const rounds: CheckRound[] = ['preset', 'during', 'strike'];

const ofLabel = (rows: Row[]) =>
    t('checks.of', {
        done: rows.filter(({ is_checked }) => is_checked).length,
        total: rows.length,
    });

export default function PropChecks({
    days,
    event,
    round,
    scenes,
}: {
    days: ShowDay[];
    event: number | null;
    round: CheckRound;
    scenes: { scene: SceneRef; props: Row[] }[];
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const canCheck = can.manage.includes('props');
    const all = scenes.flatMap(({ props }) => props);

    const go = (query: { event: number | null; round: CheckRound }) =>
        router.get(
            index.url(slug, {
                query: { event: query.event ?? undefined, round: query.round },
            }),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );

    const toggle = (scene: SceneRef, { id, is_checked }: Row) =>
        router.put(
            update(slug),
            {
                event_id: event,
                scene_id: scene.id,
                prop_id: id,
                round,
                is_checked: !is_checked,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => {
                    toast.error(
                        Object.values(errors)[0] ??
                            t('common.something_went_wrong'),
                    );
                },
            },
        );

    return (
        <DepartmentsPage title={t('checks.title')}>
            {event === null ? (
                <p className="text-muted">{t('checks.no_days')}</p>
            ) : (
                <div className="flex w-full max-w-2xl flex-col gap-4">
                    <ShowDaySelect
                        days={days}
                        value={event}
                        onChange={(id) => go({ event: id, round })}
                    />
                    <div className="flex overflow-hidden rounded-md border bg-surface">
                        {rounds.map((each) => (
                            <button
                                key={each}
                                type="button"
                                aria-pressed={each === round}
                                onClick={() => go({ event, round: each })}
                                className={cn(
                                    'min-h-11 flex-1 px-2 -outline-offset-2',
                                    each === round
                                        ? 'bg-slate font-semibold text-on-slate'
                                        : 'hover:bg-soft',
                                )}
                            >
                                {t(`checks.${each}`)}
                            </button>
                        ))}
                    </div>
                    {scenes.length === 0 && (
                        <p className="text-muted">{t('checks.empty')}</p>
                    )}
                    {scenes.map(({ scene, props }) => (
                        <section
                            key={scene.id}
                            className="rounded-lg border bg-surface px-4 pt-3 pb-1"
                        >
                            <div className="flex justify-between gap-3 pb-2">
                                <h2 className="font-semibold">
                                    {t('editor.scene', {
                                        number: scene.number,
                                        title: scene.title,
                                    })}
                                </h2>
                                <span className="shrink-0 text-small text-muted">
                                    {ofLabel(props)}
                                </span>
                            </div>
                            <ul className="divide-y-1 divide-soft border-t-1 border-soft">
                                {props.map((row) => (
                                    <li key={row.id}>
                                        <button
                                            type="button"
                                            role="checkbox"
                                            aria-checked={row.is_checked}
                                            disabled={!canCheck}
                                            onClick={() => toggle(scene, row)}
                                            className="flex min-h-13 w-full items-center gap-3 py-1.5 text-left"
                                        >
                                            <CheckMark
                                                isChecked={row.is_checked}
                                            />
                                            <span
                                                className={cn(
                                                    'min-w-0 flex-1 break-words',
                                                    row.is_checked &&
                                                        'text-muted line-through',
                                                )}
                                            >
                                                {row.name}
                                            </span>
                                            {row.location && (
                                                <span className="shrink-0 text-small text-muted">
                                                    {row.location}
                                                </span>
                                            )}
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    ))}
                    {all.length > 0 && (
                        <div className="flex items-center gap-3">
                            <ProgressBar
                                value={
                                    all.filter(({ is_checked }) => is_checked)
                                        .length
                                }
                                total={all.length}
                            />
                            <span role="status">{ofLabel(all)}</span>
                        </div>
                    )}
                </div>
            )}
        </DepartmentsPage>
    );
}
