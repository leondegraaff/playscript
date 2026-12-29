import { Link } from '@inertiajs/react';
import { useState } from 'react';
import Field from '@/components/field';
import InventoryPage from '@/components/inventory-page';
import LabelSheet from '@/components/label-sheet';
import Panel from '@/components/panel';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { formatName, printQuery, usualFormat } from '@/lib/labels';
import { edit } from '@/routes/inventories';
import { pdf, print } from '@/routes/inventories/labels';
import type { InventoryHead, ItemKind, LabelFormat } from '@/types';

type Line = {
    key: string;
    name: string;
    detail: string | null;
    kind: ItemKind | 'spot';
    quantity: number;
};

const MOST = 1000;

// The printer stands beside this device, so the choice stays here.
const remembered = (kind: string) => `label-format-${kind}`;

/** How many of each, and on which labels. */
export default function Labels({
    inventory,
    lines,
    formats,
    has_owner: hasOwner,
}: {
    inventory: InventoryHead;
    lines: Line[];
    formats: LabelFormat[];
    has_owner: boolean;
}) {
    // Of different kinds together the plain label fits all.
    const kind = lines.every((line) => line.kind === lines[0].kind)
        ? (lines[0]?.kind ?? 'other')
        : 'other';
    const [counts, setCounts] = useState<Record<string, number>>(() =>
        Object.fromEntries(lines.map(({ key, quantity }) => [key, quantity])),
    );
    const [key, setKey] = useState(() =>
        usualFormat(
            formats,
            kind,
            window.localStorage.getItem(remembered(kind)),
        ),
    );
    const [start, setStart] = useState(1);
    const format = formats.find((each) => each.key === key) ?? formats[0];
    const total = lines.reduce((sum, line) => sum + (counts[line.key] || 0), 0);
    const query = printQuery(format, counts, start);
    const isPossible = total > 0 && total <= MOST;
    const remember = () =>
        window.localStorage.setItem(remembered(kind), format.key);

    return (
        <InventoryPage
            inventory={inventory}
            title={t('label.print')}
            actions={
                isPossible && (
                    <>
                        <Button variant="outline" asChild>
                            <a
                                href={pdf.url(inventory.id, { query })}
                                onClick={remember}
                            >
                                {t('label.pdf')}
                            </a>
                        </Button>
                        <Button asChild>
                            <a
                                href={print.url(inventory.id, { query })}
                                onClick={remember}
                            >
                                {t('label.print_count', { count: total })}
                            </a>
                        </Button>
                    </>
                )
            }
        >
            <div className="grid items-start gap-4 lg:grid-cols-2">
                <Panel title={t('label.which')}>
                    {lines.length === 0 ? (
                        <p className="text-muted">{t('label.empty')}</p>
                    ) : (
                        <ul className="divide-y-1 divide-soft">
                            {lines.map((line) => (
                                <li
                                    key={line.key}
                                    className="flex items-center justify-between gap-3 py-2"
                                >
                                    <label
                                        htmlFor={line.key}
                                        className="min-w-0 break-words"
                                    >
                                        {line.name}
                                        {line.detail && (
                                            <span className="block text-small text-muted">
                                                {line.detail}
                                            </span>
                                        )}
                                    </label>
                                    <Input
                                        id={line.key}
                                        type="number"
                                        inputMode="numeric"
                                        min={0}
                                        max={MOST}
                                        className="w-24 shrink-0"
                                        value={counts[line.key]}
                                        onChange={({ target }) =>
                                            setCounts((now) => ({
                                                ...now,
                                                [line.key]: Math.max(
                                                    0,
                                                    Math.min(
                                                        MOST,
                                                        Math.floor(
                                                            Number(
                                                                target.value,
                                                            ),
                                                        ),
                                                    ),
                                                ),
                                            }))
                                        }
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                    {total > MOST && (
                        <p role="alert" className="text-negative-fg">
                            {t('label.too_many', { count: MOST })}
                        </p>
                    )}
                </Panel>
                <Panel title={t('label.on')}>
                    <Field name="format" label={t('label.format')}>
                        <Select
                            id="format"
                            value={format.key}
                            onChange={({ target }) => {
                                setKey(target.value);
                                setStart(1);
                            }}
                        >
                            {formats.map((each) => (
                                <option key={each.key} value={each.key}>
                                    {formatName(each)}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    {!format.is_readable && (
                        <p className="text-negative-fg">
                            {t('label.code_small', {
                                size: String(format.code_size).replace(
                                    '.',
                                    ',',
                                ),
                            })}
                        </p>
                    )}
                    {format.style === 'owner' && !hasOwner && (
                        <p className="text-negative-fg">
                            {t('label.owner_missing')}
                        </p>
                    )}
                    {!format.is_roll && format.columns * format.rows > 1 && (
                        <div className="flex flex-col gap-2">
                            <h3 className="font-semibold">
                                {t('label.start')}
                            </h3>
                            <LabelSheet
                                layout={format}
                                start={start}
                                onStart={setStart}
                            />
                        </div>
                    )}
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <a
                                href={print.url(inventory.id, {
                                    query: { format: format.key },
                                })}
                            >
                                {t('label.test')}
                            </a>
                        </Button>
                        {inventory.is_manager && (
                            <Button variant="ghost" asChild>
                                <Link href={edit(inventory.id)}>
                                    {t('label.formats')}
                                </Link>
                            </Button>
                        )}
                    </div>
                </Panel>
            </div>
        </InventoryPage>
    );
}
