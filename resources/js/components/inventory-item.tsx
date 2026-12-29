import { Link, router } from '@inertiajs/react';
import { ArrowLeft, Star, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import { Call, ItemPills, PlaceContact } from '@/components/inventory-parts';
import InventoryLend from '@/components/inventory-loan';
import InventoryReturn from '@/components/inventory-return';
import InventoryTake from '@/components/inventory-take';
import { photoWithThumb } from '@/components/photo';
import PhotoChooser from '@/components/photo-chooser';
import Pill from '@/components/pill';
import { Button } from '@/components/ui/button';
import { Fact, Facts } from '@/components/work-detail';
import { t } from '@/lib/i18n';
import { loanLabel, usageLine, usageLines } from '@/lib/inventory';
import { dayLabel } from '@/lib/planning';
import { index as labels } from '@/routes/inventories/labels';
import * as loanRoutes from '@/routes/inventories/loans';
import { destroy, edit, remove } from '@/routes/inventories/items';
import * as photoRoutes from '@/routes/inventories/photos';
import { returned } from '@/routes/inventories/uses';
import { destroy as release } from '@/routes/productions/inventory/uses';
import type { InventoryDetail, InventoryHead } from '@/types';

const MAX_PHOTOS = 6;

const visit = {
    preserveScroll: true,
    preserveState: true,
    onError: (errors: Record<string, string>) => {
        toast.error(Object.values(errors)[0]);
    },
};

/** One item with everything about it, beside the list. */
export default function InventoryItem({
    inventory,
    item,
    onClose,
}: {
    inventory: InventoryHead;
    item: InventoryDetail;
    onClose: () => void;
}) {
    const { here } = inventory;
    const place = { inventory: inventory.id, item: item.id };
    const others = item.usage.others;
    // Whatever has a row with a button is not named twice.
    const isListed = (name?: string) =>
        item.uses.some(({ production }) => production === name);
    const away = usageLines(
        {
            ...item.usage,
            others: others.filter(({ name }) => !isListed(name)),
            lent: [],
        },
        isListed(here?.name) ? undefined : here?.name,
    );

    return (
        <section
            aria-labelledby="item"
            className="flex min-w-0 flex-col gap-5 rounded-lg border bg-surface p-4 md:p-5 lg:sticky lg:top-6"
        >
            <Button
                variant="ghost"
                className="self-start lg:hidden"
                onClick={onClose}
            >
                <ArrowLeft aria-hidden="true" />
                {t('common.back')}
            </Button>
            <Photos inventory={inventory.id} item={item} />
            <header className="flex flex-wrap items-start justify-between gap-3">
                <div className="flex min-w-0 flex-1 flex-col gap-2">
                    <h2 id="item" className="text-lg font-semibold break-words">
                        {item.name}
                    </h2>
                    <ItemPills item={item} />
                </div>
                <Button variant="outline" asChild>
                    <Link href={edit(place)}>{t('common.edit')}</Link>
                </Button>
            </header>
            <Facts>
                <Fact label={t('inventory.kind')}>
                    {t(`inventory.kind.${item.kind}`)}
                </Fact>
                {item.measures && (
                    <Fact
                        label={t(
                            item.kind === 'clothing'
                                ? 'inventory.size'
                                : 'inventory.measures',
                        )}
                    >
                        {item.kind === 'clothing' ? item.size : item.measures}
                    </Fact>
                )}
                <Fact label={t('inventory.quantity')}>{item.quantity}</Fact>
                {item.transport && (
                    <Fact label={t('inventory.carry')}>{item.transport}</Fact>
                )}
                {item.state_note && (
                    <Fact label={t('inventory.state')}>{item.state_note}</Fact>
                )}
                {item.keywords.length > 0 && (
                    <Fact label={t('inventory.keywords')}>
                        <span className="flex flex-wrap gap-1">
                            {item.keywords.map((word) => (
                                <Pill key={word} tone="outline">
                                    {word}
                                </Pill>
                            ))}
                        </span>
                    </Fact>
                )}
            </Facts>
            {item.note && (
                <p className="break-words whitespace-pre-wrap">{item.note}</p>
            )}
            <div className="flex flex-col gap-1">
                <h3 className="font-semibold">
                    {[item.where?.name ?? t('inventory.no_place'), item.spot]
                        .filter(Boolean)
                        .join(', ')}
                </h3>
                {item.where && <PlaceContact place={item.where} />}
            </div>
            {item.lender_name && (
                <div className="flex flex-col gap-1">
                    <h3 className="font-semibold">
                        {t('inventory.borrowed_from', {
                            name: item.lender_name,
                        })}
                    </h3>
                    {item.return_by && (
                        <p
                            className={
                                item.is_overdue ? 'text-negative-fg' : undefined
                            }
                        >
                            {t('inventory.return_before', {
                                day: dayLabel(item.return_by).toLowerCase(),
                            })}
                        </p>
                    )}
                    {item.lender_phone && <Call number={item.lender_phone} />}
                </div>
            )}
            {(away.length > 0 || item.uses.length > 0) && (
                <div className="flex flex-col gap-1">
                    <h3 className="font-semibold">{t('inventory.in_use')}</h3>
                    <ul>
                        {away.map((line) => (
                            <li key={line} className="break-words">
                                {line}
                            </li>
                        ))}
                    </ul>
                    <ul className="flex flex-col">
                        {item.uses.map((use) => (
                            <li
                                key={use.id}
                                className="flex flex-wrap items-center justify-between gap-2 border-t border-soft py-1 first:border-t-0"
                            >
                                <span className="min-w-0 break-words">
                                    {usageLine({
                                        name: use.production,
                                        subject: use.for,
                                        quantity: use.quantity,
                                        until:
                                            others.find(
                                                ({ name }) =>
                                                    name === use.production,
                                            )?.until ?? null,
                                    })}
                                </span>
                                {use.is_collected
                                    ? inventory.is_manager && (
                                          <InventoryReturn
                                              name={item.name}
                                              quantity={use.quantity}
                                              url={returned.url({
                                                  inventory: inventory.id,
                                                  use: use.id,
                                              })}
                                              trigger={
                                                  <Button variant="outline">
                                                      {t('inventory.is_back')}
                                                  </Button>
                                              }
                                          />
                                      )
                                    : use.is_here &&
                                      here && (
                                          <Button
                                              variant="outline"
                                              onClick={() =>
                                                  router.delete(
                                                      release({
                                                          production: here.slug,
                                                          inventoryUse: use.id,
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
                </div>
            )}
            {item.loans.length > 0 && (
                <div className="flex flex-col gap-1">
                    <h3 className="font-semibold">{t('inventory.lent')}</h3>
                    <ul>
                        {item.loans.map((loan) => (
                            <li
                                key={loan.id}
                                className="flex flex-wrap items-center justify-between gap-2 border-t border-soft py-1 first:border-t-0"
                            >
                                <div className="flex min-w-0 flex-col">
                                    <span
                                        className={
                                            loan.is_late
                                                ? 'break-words text-negative-fg'
                                                : 'break-words'
                                        }
                                    >
                                        {loanLabel(loan)}
                                    </span>
                                    {loan.borrower_phone && (
                                        <Call number={loan.borrower_phone} />
                                    )}
                                </div>
                                <span className="flex gap-2">
                                    <InventoryLend
                                        name={item.name}
                                        max={item.quantity}
                                        loan={loan}
                                        form={loanRoutes.update.form({
                                            inventory: inventory.id,
                                            loan: loan.id,
                                        })}
                                        trigger={
                                            <Button
                                                variant="ghost"
                                                aria-label={`${t('common.edit')}: ${loan.borrower_name}`}
                                            >
                                                {t('common.edit')}
                                            </Button>
                                        }
                                    />
                                    <InventoryReturn
                                        name={item.name}
                                        quantity={loan.quantity}
                                        url={loanRoutes.returned.url({
                                            inventory: inventory.id,
                                            loan: loan.id,
                                        })}
                                        trigger={
                                            <Button variant="outline">
                                                {t('inventory.is_back')}
                                            </Button>
                                        }
                                    />
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
            {item.history.length > 0 && (
                <div>
                    <h3 className="font-semibold">{t('inventory.history')}</h3>
                    <ul className="text-muted">
                        {item.history.map((name) => (
                            <li key={name} className="break-words">
                                {name}
                            </li>
                        ))}
                    </ul>
                </div>
            )}
            <div className="flex flex-wrap gap-2">
                {here && !item.is_removed && (
                    <InventoryTake item={item} production={here} />
                )}
                {!item.is_removed && (
                    <>
                        <InventoryLend
                            name={item.name}
                            max={item.quantity}
                            form={loanRoutes.store.form(place)}
                            trigger={
                                <Button variant="outline">
                                    {t('inventory.lend')}
                                </Button>
                            }
                        />
                        <Button variant="outline" asChild>
                            <Link
                                href={labels(inventory.id, {
                                    query: { items: item.id },
                                })}
                            >
                                {t('label.print')}
                            </Link>
                        </Button>
                    </>
                )}
                {item.can_remove && (
                    <Button
                        variant="ghost"
                        onClick={() =>
                            router.put(
                                remove(place),
                                { is_removed: !item.is_removed },
                                visit,
                            )
                        }
                    >
                        {t(
                            item.is_removed
                                ? 'inventory.put_back'
                                : 'inventory.take_out',
                        )}
                    </Button>
                )}
                {item.can_delete && (
                    <ConfirmDialog
                        title={t('common.remove_name', { name: item.name })}
                        description={t('common.irreversible')}
                        onConfirm={() => router.delete(destroy(place), visit)}
                    >
                        <Button variant="ghost">{t('common.remove')}</Button>
                    </ConfirmDialog>
                )}
            </div>
        </section>
    );
}

/** The one in front is on the list. */
function Photos({
    inventory,
    item,
}: {
    inventory: number;
    item: InventoryDetail;
}) {
    const [shownId, setShownId] = useState<number | null>(null);
    const [isBusy, setIsBusy] = useState(false);
    const photo =
        item.photos.find(({ id }) => id === shownId) ?? item.photos[0];

    const upload = async (file: File) => {
        setIsBusy(true);

        try {
            router.post(
                photoRoutes.store({ inventory, item: item.id }),
                await photoWithThumb(file),
                {
                    ...visit,
                    forceFormData: true,
                    onFinish: () => setIsBusy(false),
                },
            );
        } catch {
            toast.error(t('photo.failed'));
            setIsBusy(false);
        }
    };

    return (
        <div className="flex flex-col gap-2">
            {photo && (
                <img
                    src={photo.url}
                    alt={t('photo.of', { name: item.name })}
                    className="aspect-4/3 w-full rounded-md border bg-soft object-contain"
                />
            )}
            {item.photos.length > 1 && (
                <ul className="flex flex-wrap gap-2">
                    {item.photos.map(({ id, url }, index) => (
                        <li key={id}>
                            <button
                                type="button"
                                aria-pressed={id === photo.id}
                                aria-label={t('inventory.photo_number', {
                                    number: index + 1,
                                })}
                                onClick={() => setShownId(id)}
                                className="block rounded-md aria-pressed:outline-2"
                            >
                                <img
                                    src={`${url}/small`}
                                    alt=""
                                    className="size-14 rounded-md border object-cover"
                                />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            <div className="flex flex-wrap gap-2">
                {item.photos.length < MAX_PHOTOS && (
                    <PhotoChooser
                        isBusy={isBusy}
                        onChoose={(file) => void upload(file)}
                    />
                )}
                {photo && photo !== item.photos[0] && (
                    <Button
                        variant="ghost"
                        size="icon"
                        title={t('inventory.photo_first')}
                        aria-label={t('inventory.photo_first')}
                        onClick={() =>
                            router.put(
                                photoRoutes.first({
                                    inventory,
                                    photo: photo.id,
                                }),
                                {},
                                visit,
                            )
                        }
                    >
                        <Star aria-hidden="true" />
                    </Button>
                )}
                {photo && (
                    <ConfirmDialog
                        title={t('photo.remove')}
                        description={t('common.irreversible')}
                        onConfirm={() =>
                            router.delete(
                                photoRoutes.destroy({
                                    inventory,
                                    photo: photo.id,
                                }),
                                visit,
                            )
                        }
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            title={t('photo.remove')}
                            aria-label={t('photo.remove')}
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    </ConfirmDialog>
                )}
            </div>
        </div>
    );
}
