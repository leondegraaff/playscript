import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import IdeaEntry from '@/components/idea-entry';
import { Button } from '@/components/ui/button';
import { useIdeaQueue } from '@/hooks/use-idea-queue';
import { t } from '@/lib/i18n';
import { shortUrl } from '@/lib/ideas';
import { cn } from '@/lib/utils';
import { planVisit } from '@/lib/visits';
import { destroy, update } from '@/routes/productions/displays';
import type {
    DisplayIdeas,
    DisplayView,
    IdeaScene,
    LinkedDisplay,
} from '@/types';

type Choice = {
    view?: DisplayView;
    page?: number;
    focus_id?: number | null;
    is_dark?: boolean;
    is_hidden?: boolean;
};

const views: DisplayView[] = ['ideas', 'plan', 'cast'];

/** What is on one large screen, from the phone. */
export default function Remote({
    production,
    display,
    canAdd,
    board,
    scenes,
}: {
    production: string;
    display: LinkedDisplay;
    canAdd: boolean;
    board: DisplayIdeas;
    scenes: IdeaScene[];
}) {
    const { view, page, page_count: pages, focus_id: focusId } = display;
    const [text, setText] = useState('');
    const { add } = useIdeaQueue(production, (refused) =>
        setText((now) => [refused, now].filter(Boolean).join('\n')),
    );
    const change = (data: Choice) =>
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
            {focusId !== null && (
                <Button
                    variant="outline"
                    onClick={() => change({ focus_id: null })}
                >
                    {t('display.back')}
                </Button>
            )}
            <div className="grid grid-cols-2 gap-3">
                <Toggle
                    isOn={display.is_dark}
                    onChange={(isDark) => change({ is_dark: isDark })}
                >
                    {t('display.dark')}
                </Toggle>
                <Toggle
                    isOn={display.is_hidden}
                    onChange={(isHidden) => change({ is_hidden: isHidden })}
                >
                    {t('display.hide')}
                </Toggle>
            </div>
            {view === 'ideas' && canAdd && (
                <IdeaEntry text={text} onChange={setText} onAdd={add} />
            )}
            {pickable(view, board, scenes).map(({ name, items }) => (
                <section key={name} className="flex flex-col gap-2">
                    <h2 className="text-small font-semibold">{name}</h2>
                    {items.map(({ id, label }) => (
                        <button
                            key={id}
                            type="button"
                            aria-pressed={focusId === id}
                            onClick={() =>
                                change({ focus_id: focusId === id ? null : id })
                            }
                            className={cn(
                                'min-h-11 rounded-lg border px-3 py-2 text-left md:rounded-md',
                                focusId === id
                                    ? 'bg-slate font-semibold text-on-slate'
                                    : 'bg-surface hover:bg-soft',
                            )}
                        >
                            <span className="line-clamp-2 [overflow-wrap:anywhere]">
                                {label}
                            </span>
                        </button>
                    ))}
                </section>
            ))}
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

/** What can be in the spotlight, as it is on the screen. */
function pickable(
    view: DisplayView,
    { stacks, ideas }: DisplayIdeas,
    scenes: IdeaScene[],
): { name: string; items: { id: number; label: string }[] }[] {
    const piles = {
        ideas: [{ id: null, name: t('ideas.fresh') }, ...stacks].map(
            (stack) => ({
                name: stack.name,
                items: ideas
                    .filter(({ stack_id }) => stack_id === stack.id)
                    .map(({ id, text, url }) => ({
                        id,
                        label: text ?? (url ? shortUrl(url) : t('ideas.photo')),
                    })),
            }),
        ),
        plan: [
            {
                name: t('display.scenes'),
                items: scenes.map(({ id, number, title }) => ({
                    id,
                    label: [number, title].filter(Boolean).join(' '),
                })),
            },
        ],
        cast: [],
    };

    return piles[view].filter(({ items }) => items.length > 0);
}

function Toggle({
    isOn,
    onChange,
    children,
}: {
    isOn: boolean;
    onChange: (isOn: boolean) => void;
    children: ReactNode;
}) {
    return (
        <Button
            variant={isOn ? 'chosen' : 'outline'}
            aria-pressed={isOn}
            onClick={() => onChange(!isOn)}
        >
            {children}
        </Button>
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
