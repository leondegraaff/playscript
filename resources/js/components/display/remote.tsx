import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import IdeaEntry from '@/components/idea-entry';
import { Button } from '@/components/ui/button';
import { useIdeaQueue } from '@/hooks/use-idea-queue';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { planVisit } from '@/lib/visits';
import { destroy, update } from '@/routes/productions/displays';
import type { DisplayView, LinkedDisplay } from '@/types';

const views: DisplayView[] = ['ideas', 'plan', 'cast'];

/** What is on one large screen, from the phone. */
export default function Remote({
    production,
    display,
    canAdd,
}: {
    production: string;
    display: LinkedDisplay;
    canAdd: boolean;
}) {
    const { view, page, page_count: pages } = display;
    const [text, setText] = useState('');
    const { add } = useIdeaQueue(production, (refused) =>
        setText((now) => [refused, now].filter(Boolean).join('\n')),
    );
    const change = (data: { view?: DisplayView; page?: number }) =>
        router.patch(update({ production, display: display.id }), data, {
            ...planVisit,
            only: ['displays'],
        });

    return (
        <section
            aria-label={t('display.title')}
            className="flex max-w-xl flex-col gap-4"
        >
            <div
                role="group"
                aria-label={t('display.view')}
                className="grid grid-cols-3 overflow-hidden rounded-md border bg-surface"
            >
                {views.map((each) => (
                    <button
                        key={each}
                        type="button"
                        aria-pressed={view === each}
                        onClick={() => change({ view: each })}
                        className={cn(
                            'min-h-11 px-1 -outline-offset-4',
                            view === each
                                ? 'bg-slate font-semibold text-on-slate'
                                : 'hover:bg-soft',
                        )}
                    >
                        {t(`display.${each}`)}
                    </button>
                ))}
            </div>
            {pages > 1 && (
                <div className="flex items-center justify-between gap-3">
                    <Turn
                        label={t('display.previous')}
                        isEnd={page === 0}
                        onTurn={() => change({ page: page - 1 })}
                    >
                        <ChevronLeft aria-hidden="true" />
                    </Turn>
                    <p role="status">
                        {t('display.page', { page: page + 1, count: pages })}
                    </p>
                    <Turn
                        label={t('display.next')}
                        isEnd={page >= pages - 1}
                        onTurn={() => change({ page: page + 1 })}
                    >
                        <ChevronRight aria-hidden="true" />
                    </Turn>
                </div>
            )}
            {view === 'ideas' && canAdd && (
                <IdeaEntry text={text} onChange={setText} onAdd={add} />
            )}
            <div className="flex items-center justify-between gap-3 border-t-1 border-soft pt-4">
                <p className="min-w-0 text-small text-muted">
                    <span className="font-semibold text-ink">
                        {display.code}
                    </span>{' '}
                    {t('display.linked', {
                        name: display.linked_by,
                        time: display.linked_at,
                    })}
                </p>
                <Button
                    variant="outline"
                    onClick={() =>
                        router.delete(
                            destroy({ production, display: display.id }),
                            planVisit,
                        )
                    }
                >
                    {t('display.stop')}
                </Button>
            </div>
        </section>
    );
}

/** Keeps the focus at the last page, where a disabled button would lose it. */
function Turn({
    label,
    isEnd,
    onTurn,
    children,
}: {
    label: string;
    isEnd: boolean;
    onTurn: () => void;
    children: ReactNode;
}) {
    return (
        <Button
            variant="outline"
            size="icon"
            aria-label={label}
            aria-disabled={isEnd}
            className={cn('w-14', isEnd && 'opacity-50 hover:bg-surface')}
            onClick={() => !isEnd && onTurn()}
        >
            {children}
        </Button>
    );
}
