import { Form, Head, Link, router } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import Field from '@/components/field';
import GroupFilter from '@/components/group-filter';
import { LoanFields, QuantityField } from '@/components/inventory-loan';
import { ItemPills, Thumb } from '@/components/inventory-parts';
import InventoryReturn from '@/components/inventory-return';
import { Button } from '@/components/ui/button';
import { Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { loanLabel, pieces, usageLines } from '@/lib/inventory';
import { show } from '@/routes/inventories';
import { back, take, undo } from '@/routes/labels';
import type { InventoryHead, InventoryLoan, InventoryRow } from '@/types';

type Out = {
    key: string;
    quantity: number;
    /** The production, or nothing when it is lent. */
    name: string | null;
    loan: InventoryLoan | null;
};

type Choice = { id: number; name: string; waiting: number };

type Done = 'taken' | 'lent' | 'back';

/** What the label on an item opens: take it along, or put it back. */
export default function Scan({
    code,
    inventory,
    item,
    state_note: stateNote,
    productions,
    out,
    done,
}: {
    code: string;
    inventory: InventoryHead;
    item: InventoryRow;
    state_note: string | null;
    productions: Choice[];
    out: Out[];
    done: Done | null;
}) {
    const [isTaking, setIsTaking] = useState(false);
    // Who has it is named at the button when this person may bring it back.
    const others = usageLines(
        { ...item.usage, lent: [] },
        inventory.here?.name,
    );
    const isMine = out.length > 0;

    return (
        <>
            <Head title={item.name} />
            <div className="mx-auto flex w-full max-w-md flex-col gap-5">
                {done ? (
                    <Result
                        code={code}
                        done={done}
                        item={item}
                        inventory={inventory.id}
                    />
                ) : (
                    <>
                        {!isTaking && item.photo && (
                            <Thumb
                                src={item.photo}
                                className="aspect-4/3 w-full"
                            />
                        )}
                        <header className="flex flex-col gap-2">
                            <h1 className="font-serif text-title-mobile font-semibold break-words">
                                {item.name}
                            </h1>
                            <p className="text-muted">
                                {[pieces(item.quantity), item.measures]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                            <ItemPills item={item} />
                            {stateNote && <p>{stateNote}</p>}
                        </header>
                        {isTaking ? (
                            <Take
                                code={code}
                                item={item}
                                productions={productions}
                                here={inventory.here?.name}
                                onCancel={() => setIsTaking(false)}
                            />
                        ) : (
                            <>
                                <Where item={item} />
                                {!isMine && others.length > 0 && (
                                    <ul>
                                        {others.map((line) => (
                                            <li key={line}>{line}</li>
                                        ))}
                                    </ul>
                                )}
                                {out.map((line, index) => (
                                    <Back
                                        key={line.key}
                                        code={code}
                                        item={item}
                                        out={line}
                                        isFirst={index === 0}
                                    />
                                ))}
                                {!item.is_removed && (
                                    <Button
                                        variant={isMine ? 'outline' : 'default'}
                                        className="min-h-14 text-lg"
                                        onClick={() => setIsTaking(true)}
                                    >
                                        {t('label.take')}
                                    </Button>
                                )}
                                <Button variant="ghost" asChild>
                                    <Link
                                        href={show(inventory.id, {
                                            query: { item: item.id },
                                        })}
                                    >
                                        {t('label.show_all')}
                                    </Link>
                                </Button>
                            </>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

function Where({ item: { place, spot } }: { item: InventoryRow }) {
    return (
        <p>
            <span className="font-semibold">
                {place ?? t('inventory.no_place')}
            </span>
            {spot && <span className="block text-muted">{spot}</span>}
        </p>
    );
}

/** One line of what is away. */
function Back({
    code,
    item,
    out,
    isFirst,
}: {
    code: string;
    item: InventoryRow;
    out: Out;
    /** Only one button is green. */
    isFirst: boolean;
}) {
    const url = back.url(code);
    const name = out.loan
        ? loanLabel(out.loan)
        : [out.name, pieces(out.quantity)].filter(Boolean).join(', ');
    const main = (
        <Button
            variant={isFirst ? 'default' : 'outline'}
            className="min-h-14 w-full text-lg"
            aria-describedby={out.key}
        >
            {t('label.back')}
        </Button>
    );

    return (
        <section className="flex flex-col gap-3 rounded-lg border bg-surface p-4">
            <p
                id={out.key}
                className={
                    out.loan?.is_late
                        ? 'font-semibold text-negative-fg'
                        : 'font-semibold'
                }
            >
                {name}
            </p>
            {out.quantity > 1 ? (
                <InventoryReturn
                    name={item.name}
                    quantity={out.quantity}
                    url={url}
                    outKey={out.key}
                    trigger={main}
                />
            ) : (
                <Form
                    action={url}
                    method="put"
                    onError={(errors) => {
                        toast.error(Object.values(errors)[0]);
                    }}
                >
                    <input type="hidden" name="key" value={out.key} />
                    {main}
                </Form>
            )}
            {out.quantity === 1 && (
                <InventoryReturn
                    name={item.name}
                    quantity={1}
                    isBroken
                    url={url}
                    outKey={out.key}
                    trigger={
                        <Button variant="ghost">
                            {t('inventory.is_broken')}
                        </Button>
                    }
                />
            )}
        </section>
    );
}

/** For a production, or lent to somebody. */
function Take({
    code,
    item,
    productions,
    here,
    onCancel,
}: {
    code: string;
    item: InventoryRow;
    productions: Choice[];
    here?: string;
    onCancel: () => void;
}) {
    const [kind, setKind] = useState<'production' | 'loan'>(
        productions.length > 0 ? 'production' : 'loan',
    );
    const [chosen, setChosen] = useState(
        productions.find(({ name }) => name === here) ?? productions[0],
    );

    return (
        <Form {...take.form(code)} className="grid gap-5">
            {({ errors, processing }) => (
                <>
                    <input type="hidden" name="for" value={kind} />
                    {productions.length > 0 && (
                        <div
                            role="group"
                            aria-label={t('inventory.for')}
                            className="grid grid-cols-2 gap-2"
                        >
                            <GroupFilter
                                groups={[
                                    {
                                        key: 'production',
                                        label: t('label.production'),
                                    },
                                    { key: 'loan', label: t('inventory.lend') },
                                ]}
                                chosen={kind}
                                onChoose={(key) => setKind(key as typeof kind)}
                            />
                        </div>
                    )}
                    {kind === 'loan' ? (
                        <LoanFields max={item.quantity} errors={errors} />
                    ) : (
                        <>
                            <Field
                                name="production_id"
                                label={t('label.production')}
                                error={errors.production_id}
                            >
                                <Select
                                    id="production_id"
                                    name="production_id"
                                    value={chosen.id}
                                    onChange={({ target }) =>
                                        setChosen(
                                            productions.find(
                                                ({ id }) =>
                                                    id === Number(target.value),
                                            ) ?? chosen,
                                        )
                                    }
                                >
                                    {productions.map(({ id, name }) => (
                                        <option key={id} value={id}>
                                            {name}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                            {item.quantity > 1 ? (
                                <QuantityField
                                    key={chosen.id}
                                    value={Math.max(
                                        1,
                                        Math.min(chosen.waiting, item.quantity),
                                    )}
                                    max={item.quantity}
                                    error={errors.quantity}
                                />
                            ) : (
                                <input
                                    type="hidden"
                                    name="quantity"
                                    value="1"
                                />
                            )}
                        </>
                    )}
                    <Button disabled={processing} className="min-h-14 text-lg">
                        {t(kind === 'loan' ? 'inventory.lend' : 'label.take')}
                    </Button>
                    <Button type="button" variant="ghost" onClick={onCancel}>
                        {t('common.cancel')}
                    </Button>
                </>
            )}
        </Form>
    );
}

function Result({
    code,
    done,
    item,
    inventory,
}: {
    code: string;
    done: Done;
    item: InventoryRow;
    inventory: number;
}) {
    return (
        <>
            <div
                role="status"
                className="flex flex-col items-center gap-3 pt-6 text-center"
            >
                <CircleCheck
                    aria-hidden="true"
                    className="size-14 text-green-bright"
                />
                <h1 className="font-serif text-title-mobile font-semibold break-words">
                    {t(`label.done.${done}`, { name: item.name })}
                </h1>
            </div>
            {done === 'back' && (
                <div className="flex flex-col gap-1 rounded-lg border bg-surface p-4">
                    <span className="text-muted">{t('label.belongs')}</span>
                    <strong className="text-lg break-words">
                        {item.spot ?? item.place ?? t('inventory.no_place')}
                    </strong>
                    {item.spot && <span>{item.place}</span>}
                </div>
            )}
            <Button variant="outline" onClick={() => router.post(undo(code))}>
                {t('label.undo')}
            </Button>
            <Button variant="ghost" asChild>
                <Link href={show(inventory, { query: { item: item.id } })}>
                    {t('label.show_all')}
                </Link>
            </Button>
        </>
    );
}
