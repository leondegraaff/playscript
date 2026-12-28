import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import GroupFilter from '@/components/group-filter';
import { Button } from '@/components/ui/button';
import { useWakeLock } from '@/hooks/use-wake-lock';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index } from '@/routes/productions/cues';
import type { CueKind, CueRow } from '@/types';

type FollowedCue = CueRow & { note: string | null };

const steps: Record<string, number> = {
    ArrowDown: 1,
    ArrowRight: 1,
    PageDown: 1,
    ArrowUp: -1,
    ArrowLeft: -1,
    PageUp: -1,
};

/**
 * The cue list during a performance: dark and large. It asks the server
 * nothing any more, and the place in it is of this device only.
 */
export default function Follow({ cues }: { cues: FollowedCue[] }) {
    const production = usePage().props.currentProduction;
    const key = `cue:${production?.slug}`;
    const [kind, setKind] = useState<CueKind | 'all'>('all');
    const [currentId, setCurrentId] = useState(
        () => Number(window.localStorage.getItem(key)) || null,
    );
    const row = useRef<HTMLButtonElement>(null);

    const shown = cues.filter((cue) => kind === 'all' || cue.kind === kind);
    // With only light, a sound cue stands for the next one of light.
    const from = Math.max(
        0,
        cues.findIndex(({ id }) => id === currentId),
    );
    const current =
        cues.slice(from).find((cue) => shown.includes(cue)) ?? shown.at(-1);
    const position = current ? shown.indexOf(current) : -1;

    const choose = (cue?: FollowedCue) => {
        if (cue) {
            window.localStorage.setItem(key, String(cue.id));
            setCurrentId(cue.id);
        }
    };

    useEffect(() => {
        row.current?.scrollIntoView({ block: 'center' });
    }, [current?.id, kind]);

    useEffect(() => {
        const press = (event: KeyboardEvent) => {
            const step = steps[event.key];

            if (step && !event.metaKey && !event.ctrlKey && !event.altKey) {
                event.preventDefault();
                choose(shown[position + step]);
            }
        };
        window.addEventListener('keydown', press);

        return () => window.removeEventListener('keydown', press);
    });

    useWakeLock();

    if (!production) {
        return null;
    }

    return (
        <div
            data-theme="dark"
            className="flex h-dvh flex-col bg-ground text-ink"
        >
            <Head title={t('cues.follow')} />
            <header className="flex flex-wrap items-center justify-between gap-2 border-b p-3 md:px-6">
                <div className="flex flex-wrap gap-2">
                    <GroupFilter
                        groups={[
                            { key: 'all', label: t('cues.all') },
                            { key: 'light', label: t('cues.light') },
                            { key: 'sound', label: t('cues.sound') },
                        ]}
                        chosen={kind}
                        onChoose={(key) => setKind(key as CueKind | 'all')}
                    />
                </div>
                <Button variant="outline" asChild>
                    <Link href={index(production.slug)}>{t('cues.stop')}</Link>
                </Button>
            </header>
            <main className="min-h-0 flex-1 overflow-y-auto px-3 py-[30vh] md:px-6">
                <h1 className="sr-only">{t('cues.follow')}</h1>
                {shown.length === 0 && (
                    <p className="text-muted">{t('cues.empty')}</p>
                )}
                <ol className="mx-auto grid max-w-5xl gap-2">
                    {shown.map((cue, index) => (
                        <li key={cue.id}>
                            {cue.scene?.id !== shown[index - 1]?.scene?.id &&
                                cue.scene && (
                                    <h2 className="pt-4 pb-2 text-muted">
                                        {t('editor.scene', cue.scene)}
                                    </h2>
                                )}
                            <button
                                type="button"
                                ref={cue === current ? row : undefined}
                                aria-current={
                                    cue === current ? 'step' : undefined
                                }
                                onClick={() => choose(cue)}
                                className={cn(
                                    'grid w-full grid-cols-[5rem_minmax(0,1fr)] items-baseline gap-x-3 rounded-lg px-4 py-3 text-left text-xl md:grid-cols-[7rem_minmax(0,1fr)]',
                                    cue === current
                                        ? 'bg-slate py-5 text-2xl text-on-slate md:text-4xl'
                                        : index < position && 'text-muted',
                                )}
                            >
                                <strong>{cue.label}</strong>
                                <strong className="break-words">
                                    {cue.text}
                                </strong>
                                {cue.moment && (
                                    <span className="col-start-2 text-lg break-words md:text-xl">
                                        {cue.moment}
                                    </span>
                                )}
                                {cue.note && cue === current && (
                                    <span className="col-start-2 text-lg break-words whitespace-pre-wrap">
                                        {cue.note}
                                    </span>
                                )}
                            </button>
                        </li>
                    ))}
                </ol>
            </main>
            {shown.length > 0 && (
                <footer className="grid grid-cols-[1fr_auto_2fr] items-center gap-3 border-t p-3 md:px-6">
                    <Button
                        variant="outline"
                        className="min-h-16 text-lg"
                        disabled={position <= 0}
                        onClick={() => choose(shown[position - 1])}
                    >
                        {t('cues.previous')}
                    </Button>
                    <span role="status" className="text-lg">
                        {t('checks.of', {
                            done: position + 1,
                            total: shown.length,
                        })}
                    </span>
                    <Button
                        variant="chosen"
                        className="min-h-16 text-lg"
                        disabled={position === shown.length - 1}
                        onClick={() => choose(shown[position + 1])}
                    >
                        {t('cues.next')}
                    </Button>
                </footer>
            )}
        </div>
    );
}
