import { Head } from '@inertiajs/react';
import Brand from '@/components/brand';
import FullscreenButton from '@/components/display/fullscreen-button';
import Stage from '@/components/display/stage';
import { useScreenPoll } from '@/hooks/use-screen-poll';
import { t } from '@/lib/i18n';

const POLL_MS = 3000;

/** Until a writer scans the code. The same address then shows the production. */
export default function Waiting({
    code,
    qr,
}: {
    code: string;
    qr: { size: number; path: string };
}) {
    useScreenPoll(POLL_MS);

    return (
        <Stage className="flex items-center justify-between px-[150px]">
            <Head title={t('display.title')} />
            <div>
                <Brand className="mb-[70px] text-[44px]" />
                <h1 className="max-w-[760px] font-serif text-[84px] leading-[1.15] font-semibold">
                    {t('display.scan')}
                </h1>
                <p className="mt-14 text-[104px] leading-none font-semibold tracking-[0.12em]">
                    {code}
                </p>
            </div>
            <svg
                viewBox={`-3 -3 ${qr.size + 6} ${qr.size + 6}`}
                role="img"
                aria-label={t('display.qr')}
                shapeRendering="crispEdges"
                className="size-[760px] rounded-[18px] border-4 bg-print-paper"
            >
                <path d={qr.path} fill="var(--print-ink)" />
            </svg>
            <FullscreenButton />
        </Stage>
    );
}
