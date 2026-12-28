import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import CastPages from '@/components/display/cast-pages';
import IdeasPages from '@/components/display/ideas-pages';
import PlanPages from '@/components/display/plan-pages';
import Stage from '@/components/display/stage';
import PlanDuration from '@/components/plan-duration';
import { useScreenPoll } from '@/hooks/use-screen-poll';
import { useWakeLock } from '@/hooks/use-wake-lock';
import { t } from '@/lib/i18n';
import { update } from '@/routes/display';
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
    onNetworkError: () => false,
    onHttpException: () => false,
} as const;

/** The board and the plan on a large screen. The remote says what is on it. */
export default function Show({
    display,
    content,
}: {
    display: DisplayState;
    content: DisplayContent;
}) {
    useWakeLock();
    const { isLost } = useScreenPoll(STATE_MS, ['display']);
    const { view } = display;
    const isThere = content.view === view;
    const [pages, setPages] = useState(1);
    const page = Math.min(display.page, pages - 1);

    useEffect(() => {
        if (!isThere) {
            router.reload({ ...quietly, only: ['content'] });
        }
    }, [isThere, view]);

    // Again with every answer, until the server knows.
    useEffect(() => {
        if (isThere && display.page_count !== pages) {
            router.patch(
                update(),
                { view: display.view, page_count: pages },
                { ...quietly, only: ['display'], async: true },
            );
        }
    }, [isThere, display, pages]);

    return (
        <Stage className="flex flex-col gap-8 px-14 py-12">
            <Head title={t('display.title')} />
            <Refresh key={view} every={CONTENT_MS[view]} />
            <header className="flex h-[60px] items-baseline gap-7">
                <h1 className="truncate font-serif text-[50px] leading-[1.2] font-semibold">
                    {display.title}
                </h1>
                <p className="shrink-0 text-muted">{t(`display.${view}`)}</p>
                {isThere && content.view === 'plan' && (
                    <PlanDuration
                        duration={content.duration}
                        className="shrink-0"
                    />
                )}
                <p role="status" className="ml-auto shrink-0 text-muted">
                    {isLost
                        ? t('common.no_connection')
                        : isThere &&
                          pages > 1 &&
                          t('display.page', { page: page + 1, count: pages })}
                </p>
            </header>
            {isThere && content.view === 'ideas' && (
                <IdeasPages content={content} page={page} onPages={setPages} />
            )}
            {isThere && content.view === 'plan' && (
                <PlanPages content={content} page={page} onPages={setPages} />
            )}
            {isThere && content.view === 'cast' && (
                <CastPages content={content} page={page} onPages={setPages} />
            )}
        </Stage>
    );
}

function Refresh({ every }: { every: number }) {
    useScreenPoll(every, ['content']);

    return null;
}
