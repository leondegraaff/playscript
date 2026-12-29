import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import InventoryPage from '@/components/inventory-page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { t } from '@/lib/i18n';
import { store } from '@/routes/productions/inventory/adopt';
import type { Acquire, InventoryHead } from '@/types';

type Thing = {
    key: string;
    type: 'prop' | 'set_element' | 'look_item';
    title: string;
    acquire: Acquire | null;
};

const types = ['prop', 'set_element', 'look_item'] as const;

/** Everything of the production that the group does not have yet. */
export default function AdoptThings({
    inventory,
    things,
}: {
    inventory: InventoryHead;
    things: Thing[];
}) {
    const [chosen, setChosen] = useState<string[]>([]);
    const [isBusy, setIsBusy] = useState(false);
    const production = inventory.here?.slug;

    if (!production) {
        return null;
    }

    return (
        <InventoryPage inventory={inventory} title={t('inventory.adopt')}>
            <h2 className="text-lg font-bold">{t('inventory.adopt')}</h2>
            {things.length === 0 ? (
                <p className="text-muted">{t('inventory.adopt_empty')}</p>
            ) : (
                <div className="flex w-full max-w-2xl flex-col gap-4">
                    {types
                        .map((type) => ({
                            type,
                            rows: things.filter((thing) => thing.type === type),
                        }))
                        .filter(({ rows }) => rows.length > 0)
                        .map(({ type, rows }) => (
                            <fieldset
                                key={type}
                                className="rounded-lg border bg-surface p-4"
                            >
                                <legend className="sr-only">
                                    {t(`inventory.things.${type}`)}
                                </legend>
                                <p aria-hidden="true" className="font-semibold">
                                    {t(`inventory.things.${type}`)}
                                </p>
                                {rows.map(({ key, title, acquire }) => (
                                    <label
                                        key={key}
                                        className="flex min-h-11 items-center gap-3"
                                    >
                                        <Checkbox
                                            checked={chosen.includes(key)}
                                            onCheckedChange={(checked) =>
                                                setChosen((now) =>
                                                    checked === true
                                                        ? [...now, key]
                                                        : now.filter(
                                                              (each) =>
                                                                  each !== key,
                                                          ),
                                                )
                                            }
                                        />
                                        <span className="min-w-0 break-words">
                                            {title}
                                            {acquire && (
                                                <span className="text-muted">
                                                    {' · '}
                                                    {acquire === 'bring'
                                                        ? t(
                                                              'inventory.brings_own',
                                                          )
                                                        : t(
                                                              `acquire.${acquire}`,
                                                          )}
                                                </span>
                                            )}
                                        </span>
                                    </label>
                                ))}
                            </fieldset>
                        ))}
                    <Button
                        className="self-start"
                        disabled={chosen.length === 0 || isBusy}
                        onClick={() =>
                            router.post(
                                store(production),
                                { things: chosen },
                                {
                                    preserveScroll: true,
                                    onStart: () => setIsBusy(true),
                                    onFinish: () => setIsBusy(false),
                                    onSuccess: () => setChosen([]),
                                    onError: (errors) =>
                                        toast.error(Object.values(errors)[0]),
                                },
                            )
                        }
                    >
                        {chosen.length === 0
                            ? t('inventory.adopt')
                            : t('inventory.adopt_count', {
                                  count: chosen.length,
                              })}
                    </Button>
                </div>
            )}
        </InventoryPage>
    );
}
