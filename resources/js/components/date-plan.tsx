import { Link, router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import SceneSuggestions from '@/components/scene-suggestions';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import { divideEvening, picksQuery, readinessLabel } from '@/lib/rehearsal';
import { cn } from '@/lib/utils';
import { create } from '@/routes/productions/planning/events';
import type { CandidateDate, Coverage, DatePlan, ScenePick } from '@/types';

const playersLabel = (count: number) =>
    count === 1 ? t('plan.players_one') : t('plan.players_many', { count });

/** For one date: which scenes can be done, and the evening they make. */
export default function DatePlanPanel({
    production,
    date,
    plan,
    onClose,
}: {
    production: string;
    date: CandidateDate & { planned: string[] };
    plan: DatePlan | null;
    onClose: () => void;
}) {
    const [chosen, setChosen] = useState<number[]>([]);
    const { start_time, end_time } = date;
    const query = chosen.map((id) => `${id}.0.0`).join(',');
    const asked = useRef('');

    useEffect(() => {
        const question = `${date.id} ${query}`;

        if (asked.current !== question) {
            asked.current = question;
            router.reload({
                only: ['plan'],
                data: { date: date.id, scenes: query },
            });
        }
    }, [date.id, query]);

    const scenes = plan?.id === date.id ? plan.scenes : [];
    const evening = divideEvening(
        start_time,
        end_time,
        chosen.flatMap((id) => scenes.find((scene) => scene.id === id) ?? []),
    );
    const picks: ScenePick[] = evening.map(({ scene, start_time }) => ({
        scene_id: scene.id,
        scene_part_id: null,
        generation_id: null,
        start_time,
    }));
    const add = (id: number) => setChosen((ids) => [...ids, id]);

    return (
        <section
            aria-label={t('plan.date')}
            className="grid content-start gap-4 rounded-lg border bg-surface p-4"
        >
            <div className="flex items-start justify-between gap-2">
                <h2>
                    <span className="block text-caption font-semibold tracking-wide text-muted uppercase">
                        {t('plan.date')}
                    </span>
                    <span className="block text-lg font-bold">
                        {`${dayLabel(date.date)}, ${start_time}`}
                    </span>
                </h2>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={t('plan.close')}
                    onClick={onClose}
                >
                    <X aria-hidden="true" />
                </Button>
            </div>
            {date.planned.length > 0 && (
                <p>{t('plan.planned', { events: date.planned.join(', ') })}</p>
            )}
            <div className="grid gap-2">
                <h3 className="font-bold">{t('plan.scenes')}</h3>
                <ul className="grid max-h-96 gap-2 overflow-y-auto p-0.5">
                    {scenes.map((scene) => {
                        const isChosen = chosen.includes(scene.id);

                        return (
                            <li key={scene.id}>
                                <button
                                    type="button"
                                    aria-pressed={isChosen}
                                    className={cn(
                                        'w-full rounded-md border px-3 py-2 text-left hover:bg-ground',
                                        isChosen &&
                                            'border-green-bright ring-1 ring-green-bright',
                                    )}
                                    onClick={() =>
                                        isChosen
                                            ? setChosen(
                                                  chosen.filter(
                                                      (id) => id !== scene.id,
                                                  ),
                                              )
                                            : add(scene.id)
                                    }
                                >
                                    <span className="block font-semibold">
                                        {`${t('event.scene_label', { number: scene.number })} · ${readinessLabel(scene)}`}
                                    </span>
                                    <span className="block text-small text-muted">
                                        {playersLabel(scene.total)}
                                    </span>
                                </button>
                            </li>
                        );
                    })}
                </ul>
            </div>
            {evening.length > 0 && (
                <div className="grid gap-2">
                    <h3 className="font-bold">{t('plan.evening')}</h3>
                    <ol className="grid gap-2">
                        {evening.map(({ scene, start_time }) => (
                            <li key={scene.id} className="flex gap-4">
                                <span className="font-bold">{start_time}</span>
                                <span>
                                    {`${t('event.scene_label', { number: scene.number })} · ${scene.players.join(', ')}`}
                                </span>
                            </li>
                        ))}
                    </ol>
                </div>
            )}
            {chosen.length > 0 && (
                <SceneSuggestions
                    suggestions={(plan?.suggestions ?? []).filter(
                        ({ scene_id }) => !chosen.includes(scene_id),
                    )}
                    onAdd={add}
                />
            )}
            <Button asChild>
                <Link
                    href={create(production, {
                        query: {
                            date: date.date,
                            start_time,
                            end_time,
                            ...(picks.length > 0 && {
                                scenes: picksQuery(picks),
                            }),
                        },
                    })}
                >
                    {t('plan.new_event')}
                </Link>
            </Button>
        </section>
    );
}

/** What is left to plan, and the scenes that are hard to plan. */
export function CoverageSummary({ coverage }: { coverage: Coverage }) {
    return (
        <section className="grid gap-4 rounded-lg border bg-surface p-4 md:grid-cols-2 md:p-5">
            <div>
                <h2 className="font-bold">{t('plan.unplanned')}</h2>
                <p className="text-muted">
                    {coverage.unplanned.length === 0
                        ? t('plan.all_planned')
                        : t('event.scene_label', {
                              number: coverage.unplanned.join(', '),
                          })}
                </p>
            </div>
            {coverage.mixed.length > 0 && (
                <div>
                    <h2 className="font-bold">{t('plan.mixed')}</h2>
                    <ul className="text-muted">
                        {coverage.mixed.map((row) => (
                            <li key={row.scene}>
                                {t('plan.mixed_scene', {
                                    scene: row.scene,
                                    generations: row.generations,
                                    players: playersLabel(row.players),
                                    date: row.date
                                        ? dayLabel(row.date)
                                        : t('plan.no_date'),
                                })}
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </section>
    );
}
