import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Field from '@/components/field';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Select } from '@/components/ui/input';
import { postJson } from '@/editor/request';
import { useWakeLock } from '@/hooks/use-wake-lock';
import { duration } from '@/lib/duration';
import { t } from '@/lib/i18n';
import { longDayLabel } from '@/lib/planning';
import type { ClockState } from '@/lib/scene-clock';
import { back, elapsed, next, pause, resume, start } from '@/lib/scene-clock';
import { show } from '@/routes/productions/planning/events';
import { update } from '@/routes/productions/planning/timings';

type Step = { key: string; label: string; title: string };

const nameOf = ({ label, title }: Step) => `${label} · ${title}`;

/**
 * Clocks a run-through. The clock is of this device; what it notes goes to
 * the server with every scene.
 */
export default function Clock({
    event,
    steps,
}: {
    event: { id: number; date: string };
    steps: Step[];
}) {
    const production = usePage().props.currentProduction;
    const storageKey = `clock:${event.id}`;
    const [state, setState] = useState<ClockState | null>(() => {
        const kept = window.localStorage.getItem(storageKey);

        return kept === null ? null : (JSON.parse(kept) as ClockState);
    });
    const [first, setFirst] = useState(0);
    const [now, setNow] = useState(() => Date.now());
    const [isUnsaved, setIsUnsaved] = useState(false);
    useWakeLock();

    const isRunning = state?.startedAt != null;

    useEffect(() => {
        if (!isRunning) {
            return;
        }

        const timer = window.setInterval(() => setNow(Date.now()), 250);

        return () => window.clearInterval(timer);
    }, [isRunning]);

    if (!production) {
        return null;
    }

    const keys = steps.map(({ key }) => key);
    const place = { production: production.slug, event: event.id };
    const current = state && steps[state.step];
    const upNext = state && steps[state.step + 1];

    const change = (changed: ClockState) => {
        window.localStorage.setItem(storageKey, JSON.stringify(changed));
        setNow(Date.now());
        setState(changed);
    };

    const save = ({ times }: ClockState) =>
        postJson(update.url(place), { timings: times }, { method: 'PUT' }).then(
            () => setIsUnsaved(false),
            () => setIsUnsaved(true),
        );

    const goOn = (from: ClockState) => {
        const changed = next(from, keys, Date.now());
        change(
            changed.step >= steps.length
                ? { ...changed, startedAt: null }
                : changed,
        );
        void save(changed);
    };

    const stop = () => {
        window.localStorage.removeItem(storageKey);
        setState(null);
    };

    return (
        <>
            <Head title={t('clock.title')} />
            <PageHeader
                title={t('clock.title')}
                subtitle={longDayLabel(event.date)}
            >
                <Button variant="outline" asChild>
                    <Link href={show(place)}>{t('clock.to_event')}</Link>
                </Button>
            </PageHeader>
            <div className="mx-auto flex w-full max-w-xl flex-col gap-4">
                {steps.length === 0 && (
                    <p className="text-muted">{t('clock.empty')}</p>
                )}
                {!state && steps.length > 0 && (
                    <>
                        <Field name="first" label={t('clock.from')}>
                            <Select
                                id="first"
                                value={first}
                                onChange={({ target }) =>
                                    setFirst(Number(target.value))
                                }
                            >
                                {steps.map((step, index) => (
                                    <option key={step.key} value={index}>
                                        {nameOf(step)}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Button
                            className="min-h-24 text-2xl"
                            onClick={() => change(start(first, Date.now()))}
                        >
                            {t('clock.start')}
                        </Button>
                    </>
                )}
                {state && current && (
                    <>
                        <section className="flex flex-col items-center gap-2 rounded-lg border bg-surface p-6 text-center">
                            <h2 className="text-lg font-semibold break-words">
                                {nameOf(current)}
                            </h2>
                            <p
                                role="timer"
                                className="font-serif text-6xl font-semibold tabular-nums"
                            >
                                {duration(
                                    Math.floor(elapsed(state, now) / 1000),
                                )}
                            </p>
                            {upNext && (
                                <p className="break-words text-muted">
                                    {t('clock.next_is', {
                                        name: nameOf(upNext),
                                    })}
                                </p>
                            )}
                        </section>
                        <Button
                            className="min-h-24 text-2xl"
                            disabled={!isRunning}
                            onClick={() => goOn(state)}
                        >
                            {t(upNext ? 'clock.next' : 'clock.finish')}
                        </Button>
                        <div className="grid grid-cols-3 gap-2">
                            <Button
                                variant="outline"
                                className="min-h-14"
                                onClick={() =>
                                    change(
                                        (isRunning ? pause : resume)(
                                            state,
                                            Date.now(),
                                        ),
                                    )
                                }
                            >
                                {t(isRunning ? 'clock.pause' : 'clock.resume')}
                            </Button>
                            <Button
                                variant="outline"
                                className="min-h-14"
                                disabled={state.step === 0}
                                onClick={() =>
                                    change(back(state, keys, Date.now()))
                                }
                            >
                                {t('clock.back')}
                            </Button>
                            <Button
                                variant="outline"
                                className="min-h-14"
                                onClick={stop}
                            >
                                {t('clock.stop')}
                            </Button>
                        </div>
                    </>
                )}
                {state && !current && (
                    <>
                        <p className="text-lg font-semibold">
                            {t('clock.done')}
                        </p>
                        <Button
                            variant="outline"
                            className="self-start"
                            onClick={stop}
                        >
                            {t('clock.again')}
                        </Button>
                    </>
                )}
                {state && isUnsaved && (
                    <div
                        role="alert"
                        className="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-negative-bg p-3 text-negative-fg"
                    >
                        {t('clock.not_saved')}
                        <Button
                            variant="outline"
                            onClick={() => void save(state)}
                        >
                            {t('clock.retry')}
                        </Button>
                    </div>
                )}
                {state && Object.keys(state.times).length > 0 && (
                    <ol className="divide-y-1 divide-soft rounded-lg border bg-surface px-4">
                        {steps
                            .filter(({ key }) => key in state.times)
                            .toReversed()
                            .map((step) => (
                                <li
                                    key={step.key}
                                    className="flex justify-between gap-4 py-3"
                                >
                                    <span className="min-w-0 break-words">
                                        {nameOf(step)}
                                    </span>
                                    <strong>
                                        {duration(state.times[step.key]!)}
                                    </strong>
                                </li>
                            ))}
                    </ol>
                )}
            </div>
        </>
    );
}
