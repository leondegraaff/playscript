import { MessageSquare } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { Column } from '@/lib/display';
import { fillColumns, inPages } from '@/lib/display';
import { t } from '@/lib/i18n';
import { shortUrl } from '@/lib/ideas';
import { cn } from '@/lib/utils';
import { photo } from '@/routes/display';
import type { DisplayIdea, DisplayIdeas } from '@/types';

const COLUMNS = 4;
/** What a column has for its cards, below its name. */
const ROOM = 790;
const GAP = 16;
const FRESH_MS = 5000;

/** The board, with each pile as long as it needs to be. */
export default function IdeasPages({
    content: { stacks, ideas },
    page,
    onPages,
}: {
    content: DisplayIdeas;
    page: number;
    onPages: (count: number) => void;
}) {
    const { heights, measure } = useHeights(ideas);
    const fresh = useFresh(ideas);
    const pages = useMemo(() => {
        const piles = [{ id: null, name: t('ideas.fresh') }, ...stacks].map(
            ({ id, name }) => ({
                key: String(id),
                name,
                items: ideas.filter(({ stack_id }) => stack_id === id),
            }),
        );

        return inPages(
            fillColumns(piles, ({ id }) => heights?.get(id) ?? 0, ROOM, GAP),
            COLUMNS,
        );
    }, [stacks, ideas, heights]);
    const count = pages.length;

    useEffect(() => {
        if (heights) {
            onPages(count);
        }
    }, [heights, count, onPages]);

    return (
        <>
            {/* As wide as a card in a column, to see how high it becomes. */}
            <ul
                ref={measure}
                aria-hidden="true"
                className="invisible absolute top-0 left-0 w-[394px]"
            >
                {ideas.map((idea) => (
                    <li key={idea.id} data-id={idea.id}>
                        <IdeaCard idea={idea} isSketch />
                    </li>
                ))}
            </ul>
            {heights && (
                <div className="grid grid-cols-4 items-start gap-6">
                    {pages[Math.min(page, count - 1)].map((column) => (
                        <Pile key={column.key} column={column} fresh={fresh} />
                    ))}
                </div>
            )}
        </>
    );
}

function Pile({
    column: { name, count, isContinued, items },
    fresh,
}: {
    column: Column<DisplayIdea>;
    fresh: number[];
}) {
    return (
        <section className="min-w-0 rounded-[12px] bg-soft p-5">
            <h2 className="mb-4 flex h-11 items-center gap-4 px-1 text-[32px] font-semibold">
                <span className="min-w-0 flex-1 truncate">
                    {isContinued ? t('display.continued', { name }) : name}
                </span>
                <span className="font-normal">{count}</span>
            </h2>
            <ul className="flex flex-col gap-4">
                {items.map((idea) => (
                    <li key={idea.id}>
                        <IdeaCard
                            idea={idea}
                            isFresh={fresh.includes(idea.id)}
                        />
                    </li>
                ))}
            </ul>
        </section>
    );
}

function IdeaCard({
    idea,
    isFresh = false,
    isSketch = false,
}: {
    idea: DisplayIdea;
    isFresh?: boolean;
    /** Only its size counts. */
    isSketch?: boolean;
}) {
    return (
        <article
            className={cn(
                'rounded-[12px] border-3 bg-surface px-6 py-[22px]',
                isFresh && 'outline-7 outline-green-bright',
            )}
        >
            {idea.photo && (
                <div className="mb-4 aspect-4/3 overflow-hidden rounded-[8px] bg-soft">
                    {!isSketch && (
                        <img
                            src={`${photo.url(idea.id)}?${idea.photo}`}
                            alt=""
                            className="size-full object-cover"
                        />
                    )}
                </div>
            )}
            {idea.text && (
                <p className="line-clamp-8 break-words whitespace-pre-line">
                    {idea.text}
                </p>
            )}
            {idea.url && (
                <p className="line-clamp-2 break-all">{shortUrl(idea.url)}</p>
            )}
            <p className="mt-3 flex h-8 items-center justify-between gap-4 text-[24px] text-muted">
                <span className="min-w-0 truncate">{idea.author}</span>
                {idea.replies.length > 0 && (
                    <span className="flex shrink-0 items-center gap-2">
                        <MessageSquare className="size-6" aria-hidden="true" />
                        <span className="sr-only">
                            {t('display.replies', {
                                count: idea.replies.length,
                            })}
                        </span>
                        <span aria-hidden="true">{idea.replies.length}</span>
                    </span>
                )}
            </p>
        </article>
    );
}

/** How high each card is, also after the fonts came in. */
function useHeights(ideas: DisplayIdea[]) {
    const measure = useRef<HTMLUListElement>(null);
    const [heights, setHeights] = useState<Map<number, number> | null>(null);

    useEffect(() => {
        const list = measure.current!;
        const observer = new ResizeObserver(() =>
            setHeights(
                new Map(
                    Array.from(list.querySelectorAll('li'), (item) => [
                        Number(item.dataset.id),
                        // Not made smaller, as the sheet around it is.
                        item.offsetHeight,
                    ]),
                ),
            ),
        );
        // Also without cards the size of the list itself is told once.
        observer.observe(list);
        list.querySelectorAll('li').forEach((item) => observer.observe(item));

        return () => observer.disconnect();
    }, [ideas]);

    return { heights, measure };
}

/** The ideas that came in while the screen was on. */
function useFresh(ideas: DisplayIdea[]): number[] {
    const [known, setKnown] = useState(() => ideas.map(({ id }) => id));
    const fresh = ideas.map(({ id }) => id).filter((id) => !known.includes(id));
    const key = fresh.join();

    useEffect(() => {
        if (key === '') {
            return;
        }

        const timer = setTimeout(
            () => setKnown((now) => [...now, ...key.split(',').map(Number)]),
            FRESH_MS,
        );

        return () => clearTimeout(timer);
    }, [key]);

    return fresh;
}
