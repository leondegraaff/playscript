import { Head, router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import CastPages from '@/components/display/cast-pages';
import FullscreenButton from '@/components/display/fullscreen-button';
import IdeasPages from '@/components/display/ideas-pages';
import PlanPages from '@/components/display/plan-pages';
import { IdeaSpotlight, SceneSpotlight } from '@/components/display/spotlight';
import Stage from '@/components/display/stage';
import PlanDuration from '@/components/plan-duration';
import { useScreenPoll } from '@/hooks/use-screen-poll';
import { useWakeLock } from '@/hooks/use-wake-lock';
import { isReady } from '@/lib/display';
import { t } from '@/lib/i18n';
import { choose, update } from '@/routes/display';
import type { DisplayContent, DisplayState, DisplayView } from '@/types';

/** What the remote chose. */
const STATE_MS = 2000;
/** What is on the pages. The plan is more work for the server. */
const CONTENT_MS: Record<DisplayView, number> = {
    ideas: 5000,
    plan: 10_000,
    cast: 10_000,
};

const quietly = {
    showProgress: false,
    async: true,
    only: ['display'],
    onNetworkError: () => false,
    onHttpException: () => false,
};

const steps: Record<string, number> = {
    ArrowDown: 1,
    ArrowRight: 1,
    PageDown: 1,
    ArrowUp: -1,
    ArrowLeft: -1,
    PageUp: -1,
};
const viewKeys: Record<string, DisplayView> = {
    1: 'ideas',
    2: 'plan',
    3: 'cast',
};

/** The board and the plan on a large screen. The remote says what is on it. */
export default function Show({
    display,
    content,
}: {
    display: DisplayState;
    /** Null when the screen is hidden. */
    content: DisplayContent | null;
}) {
    useWakeLock();
    const { isLost } = useScreenPoll(STATE_MS, ['display']);
    const { view, focus_id: focusId, is_hidden: isHidden } = display;
    const shown = isReady(display, content) ? content : null;
    const isMissing = !isHidden && shown === null;
    // Of what is on it now: a number for something else counts for nothing.
    const subject = `${view}-${focusId}`;
    const [measured, setMeasured] = useState({ subject, count: 1 });
    const isMeasured = measured.subject === subject;
    const count = isMeasured ? measured.count : display.page_count;
    const page = Math.min(display.page, count - 1);
    const onPages = useCallback(
        (pages: number) => setMeasured({ subject, count: pages }),
        [subject],
    );
    useKeys(display, count);

    useEffect(() => {
        if (isMissing) {
            router.reload({ ...quietly, only: ['content'] });
        }
    }, [isMissing, subject]);

    // Again with every answer, until the server knows.
    useEffect(() => {
        if (shown && isMeasured && display.page_count !== count) {
            router.patch(
                update(),
                {
                    view: display.view,
                    focus_id: display.focus_id,
                    page_count: count,
                },
                quietly,
            );
        }
    }, [shown, isMeasured, display, count]);

    if (isHidden) {
        return (
            <div className="fixed inset-0 cursor-none bg-[var(--print-ink)]">
                <Head title={t('display.title')} />
            </div>
        );
    }

    return (
        <Stage
            isDark={display.is_dark}
            className="flex flex-col gap-8 px-14 py-12"
        >
            <Head title={t('display.title')} />
            <Refresh key={view} every={CONTENT_MS[view]} />
            <header className="flex h-[60px] shrink-0 items-baseline gap-7">
                <h1 className="truncate font-serif text-[50px] leading-[1.2] font-semibold">
                    {display.title}
                </h1>
                <p className="shrink-0 text-muted">{t(`display.${view}`)}</p>
                {shown?.view === 'plan' && focusId === null && (
                    <PlanDuration
                        duration={shown.duration}
                        className="shrink-0"
                    />
                )}
                <p
                    role="status"
                    className="ml-auto shrink-0 whitespace-pre text-muted"
                >
                    {[
                        isLost
                            ? t('common.no_connection')
                            : count > 1 &&
                              t('display.page', { page: page + 1, count }),
                        display.code,
                    ]
                        .filter(Boolean)
                        .join('   ')}
                </p>
            </header>
            {shown && (
                <Pages
                    content={shown}
                    focusId={focusId}
                    page={display.page}
                    onPages={onPages}
                />
            )}
            <FullscreenButton />
        </Stage>
    );
}

function Pages({
    content,
    focusId,
    ...pages
}: {
    content: DisplayContent;
    focusId: number | null;
    page: number;
    onPages: (count: number) => void;
}) {
    if (content.view === 'ideas') {
        const idea = content.ideas.find(({ id }) => id === focusId);

        return idea ? (
            <IdeaSpotlight key={idea.id} idea={idea} {...pages} />
        ) : (
            <IdeasPages content={content} {...pages} />
        );
    }

    if (content.view === 'cast') {
        return <CastPages content={content} {...pages} />;
    }

    const scene = content.rows.find(
        (row) => row.scene && row.scene.id === focusId,
    )?.scene;

    return scene ? (
        <SceneSpotlight
            key={scene.id}
            scene={scene}
            characters={content.characters}
            {...pages}
        />
    ) : (
        <PlanPages content={content} {...pages} />
    );
}

function Refresh({ every }: { every: number }) {
    useScreenPoll(every, ['content']);

    return null;
}

/** For a laptop without a phone around. */
function useKeys(display: DisplayState, count: number) {
    // Someone can turn faster than the server answers.
    const target = useRef(display.page);

    useEffect(() => {
        target.current = display.page;
    }, [display]);

    useEffect(() => {
        const press = (event: KeyboardEvent) => {
            if (event.ctrlKey || event.altKey || event.metaKey) {
                return;
            }

            const step = steps[event.key];
            const view = viewKeys[event.key];

            if (step !== undefined) {
                event.preventDefault();
                const page = Math.min(
                    Math.max(0, target.current + step),
                    count - 1,
                );

                if (page !== target.current) {
                    target.current = page;
                    router.put(choose(), { page }, quietly);
                }
            } else if (view !== undefined) {
                router.put(choose(), { view }, quietly);
            }
        };
        window.addEventListener('keydown', press);

        return () => window.removeEventListener('keydown', press);
    }, [count]);
}
