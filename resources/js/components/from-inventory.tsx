import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { ItemPills, Thumb } from '@/components/inventory-parts';
import Pill from '@/components/pill';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { getJson } from '@/editor/request';
import { t } from '@/lib/i18n';
import { pieces, usageLines, whereLabel } from '@/lib/inventory';
import { store as adopt } from '@/routes/productions/inventory/adopt';
import { search as searchRoute } from '@/routes/productions/inventory';
import { destroy, store } from '@/routes/productions/inventory/uses';
import type { InventoryPiece, InventoryRow } from '@/types';

type Subject = {
    type: 'prop' | 'set_element' | 'look_item';
    id: number;
    name: string;
};

const TYPING_MS = 300;

const visit = {
    preserveScroll: true,
    preserveState: true,
    onError: (errors: Record<string, string>) => {
        toast.error(Object.values(errors)[0]);
    },
};

/** What a prop, a piece of the set or something of a look takes from there. */
export default function FromInventory({
    subject,
    pieces: items,
    canEdit,
}: {
    subject: Subject;
    pieces: InventoryPiece[];
    canEdit: boolean;
}) {
    const production = usePage().props.currentProduction;
    const canChoose = canEdit && production?.can.use_inventory === true;

    if (!production || (items.length === 0 && !canChoose)) {
        return null;
    }

    return (
        <section aria-labelledby="inventory" className="flex flex-col gap-2">
            <h3 id="inventory" className="font-semibold">
                {t('inventory.title')}
            </h3>
            {items.length > 0 && (
                <ul className="flex flex-col divide-y-1 divide-soft">
                    {items.map((item) => (
                        <li key={item.id} className="flex gap-3 py-2">
                            <Thumb src={item.photo} className="size-14" />
                            <div className="flex min-w-0 flex-1 flex-col items-start">
                                {item.url ? (
                                    <TextLink
                                        href={item.url}
                                        className="min-h-0 break-words"
                                    >
                                        {item.name}
                                    </TextLink>
                                ) : (
                                    <span className="font-semibold break-words">
                                        {item.name}
                                    </span>
                                )}
                                <span className="text-small text-muted">
                                    {[pieces(item.quantity), item.place]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </span>
                                {item.is_collected && (
                                    <Pill tone="quiet">
                                        {t(
                                            item.is_returned
                                                ? 'inventory.is_back'
                                                : 'inventory.is_collected',
                                        )}
                                    </Pill>
                                )}
                            </div>
                            {canChoose && !item.is_returned && (
                                <Button
                                    variant="ghost"
                                    aria-label={`${t('inventory.not_needed')}: ${item.name}`}
                                    onClick={() =>
                                        router.delete(
                                            destroy({
                                                production: production.slug,
                                                inventoryUse: item.id,
                                            }),
                                            visit,
                                        )
                                    }
                                >
                                    {t('inventory.not_needed')}
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
            {canChoose && (
                <div className="flex flex-wrap gap-2">
                    <SearchDialog
                        production={production.slug}
                        subject={subject}
                    />
                    {items.length === 0 && (
                        <Button
                            variant="ghost"
                            onClick={() =>
                                router.post(
                                    adopt(production.slug),
                                    {
                                        things: [
                                            `${subject.type}:${subject.id}`,
                                        ],
                                    },
                                    visit,
                                )
                            }
                        >
                            {t('inventory.adopt')}
                        </Button>
                    )}
                </div>
            )}
        </section>
    );
}

/** Stands in for something without a photo of its own. */
export function BorrowedPhoto({ pieces: items }: { pieces: InventoryPiece[] }) {
    const item = items.find(({ photo }) => photo);

    return (
        item?.photo && (
            <img
                src={item.photo}
                alt={t('photo.of', { name: item.name })}
                loading="lazy"
                className="aspect-4/3 w-48 rounded-md border object-cover"
            />
        )
    );
}

function SearchDialog({
    production,
    subject,
}: {
    production: string;
    subject: Subject;
}) {
    const [isOpen, setIsOpen] = useState(false);

    return (
        <Dialog open={isOpen} onOpenChange={setIsOpen}>
            <DialogTrigger asChild>
                <Button variant="outline">{t('inventory.find')}</Button>
            </DialogTrigger>
            <DialogContent
                aria-describedby={undefined}
                className="content-start sm:max-w-2xl"
            >
                <DialogTitle className="pr-10 break-words">
                    {t('inventory.find_for', { name: subject.name })}
                </DialogTitle>
                <Results
                    production={production}
                    subject={subject}
                    onDone={() => setIsOpen(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

function Results({
    production,
    subject,
    onDone,
}: {
    production: string;
    subject: Subject;
    onDone: () => void;
}) {
    const [query, setQuery] = useState(subject.name);
    const [found, setFound] = useState<InventoryRow[] | null>(null);
    const [isBusy, setIsBusy] = useState(false);

    useEffect(() => {
        // An answer to what was typed before comes too late.
        let isCurrent = true;
        const timer = window.setTimeout(() => {
            getJson<{ items: InventoryRow[] }>(
                searchRoute.url(production, { query: { q: query } }),
            ).then(
                ({ items }) => isCurrent && setFound(items),
                () =>
                    isCurrent && toast.error(t('common.something_went_wrong')),
            );
        }, TYPING_MS);

        return () => {
            isCurrent = false;
            window.clearTimeout(timer);
        };
    }, [production, query]);

    const choose = (item: InventoryRow, quantity: number) =>
        router.post(
            store(production),
            {
                item_id: item.id,
                quantity,
                subject_type: subject.type,
                subject_id: subject.id,
            },
            {
                ...visit,
                onStart: () => setIsBusy(true),
                onFinish: () => setIsBusy(false),
                onSuccess: onDone,
            },
        );

    return (
        <>
            <Input
                type="search"
                aria-label={t('inventory.search')}
                value={query}
                onChange={({ target }) => setQuery(target.value)}
            />
            {found?.length === 0 && (
                <p role="status" className="text-muted">
                    {t('work.nothing_found')}
                </p>
            )}
            <ul className="flex flex-col divide-y-1 divide-soft">
                {found?.map((item) => (
                    <Result
                        key={item.id}
                        item={item}
                        isBusy={isBusy}
                        onChoose={(quantity) => choose(item, quantity)}
                    />
                ))}
            </ul>
        </>
    );
}

function Result({
    item,
    isBusy,
    onChoose,
}: {
    item: InventoryRow;
    isBusy: boolean;
    onChoose: (quantity: number) => void;
}) {
    const production = usePage().props.currentProduction;
    const [quantity, setQuantity] = useState(1);

    return (
        <li className="flex flex-wrap items-center gap-3 py-3">
            <Thumb src={item.photo} className="size-18" />
            <div className="flex min-w-48 flex-1 flex-col gap-1">
                <span className="font-semibold break-words">{item.name}</span>
                <span className="text-small break-words text-muted">
                    {[item.measures, whereLabel(item)]
                        .filter(Boolean)
                        .join(' · ')}
                </span>
                {item.contact && (
                    <span className="text-small break-words">
                        {t('inventory.call_first', { name: item.contact })}
                    </span>
                )}
                {usageLines(item.usage, production?.name).map((line) => (
                    <span
                        key={line}
                        className="text-small break-words text-muted"
                    >
                        {line}
                    </span>
                ))}
                <ItemPills item={item} />
            </div>
            <div className="flex items-center gap-2 max-sm:w-full max-sm:justify-end">
                {item.quantity > 1 && (
                    <Input
                        type="number"
                        min={1}
                        max={item.quantity}
                        value={quantity}
                        aria-label={`${t('inventory.quantity')}: ${item.name}`}
                        onChange={({ target }) =>
                            setQuantity(Number(target.value))
                        }
                        className="w-20"
                    />
                )}
                <Button
                    variant="outline"
                    disabled={isBusy}
                    aria-label={`${t('inventory.use')}: ${item.name}`}
                    onClick={() => onChoose(quantity)}
                >
                    {t('inventory.use')}
                </Button>
            </div>
        </li>
    );
}
