import { Head } from '@inertiajs/react';
import Stage from '@/components/display/stage';
import { useScreenPoll } from '@/hooks/use-screen-poll';
import { useWakeLock } from '@/hooks/use-wake-lock';
import { t } from '@/lib/i18n';
import type { DisplayState } from '@/types';

const POLL_MS = 2000;

/** The board and the plan on a large screen. The remote says what is on it. */
export default function Show({ display }: { display: DisplayState }) {
    useWakeLock();
    const { isLost } = useScreenPoll(POLL_MS, ['display']);

    return (
        <Stage className="flex flex-col gap-8 px-14 py-12">
            <Head title={t('display.title')} />
            <header className="flex items-baseline gap-7">
                <h1 className="truncate font-serif text-[50px] leading-[1.2] font-semibold">
                    {display.title}
                </h1>
                {isLost && (
                    <p role="status" className="ml-auto shrink-0 text-muted">
                        {t('common.no_connection')}
                    </p>
                )}
            </header>
        </Stage>
    );
}
