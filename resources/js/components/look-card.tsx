import { router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import FromInventory from '@/components/from-inventory';
import { PhotoButton } from '@/components/photo';
import { Button } from '@/components/ui/button';
import { Input, Textarea } from '@/components/ui/input';
import WorkDetail from '@/components/work-detail';
import WorkFields from '@/components/work-fields';
import WorkStatus from '@/components/work-status';
import WorkTable from '@/components/work-table';
import { t } from '@/lib/i18n';
import { costOf, euro } from '@/lib/work';
import * as itemRoutes from '@/routes/productions/look-items';
import * as lookRoutes from '@/routes/productions/looks';
import * as photoRoutes from '@/routes/productions/looks/photos';
import type { Look, LookItem, WorkOwner } from '@/types';

/** One look with everything about it; the department also changes it here. */
export default function LookCard({
    production,
    look,
    members,
    canEdit,
    hasCosts,
    openedItem,
    back,
}: {
    production: string;
    look: Look;
    members: WorkOwner[];
    canEdit: boolean;
    hasCosts: boolean;
    /** Open from the start, after a link from elsewhere. */
    openedItem?: number;
    back: ReactNode;
}) {
    const [itemId, setItemId] = useState(openedItem ?? null);
    const opened = look.items.find(({ id }) => id === itemId);
    const place = { production, look: look.id };

    const fields = (errors: Record<string, string>, item?: LookItem) => (
        <>
            <Field name="name" label={t('field.name')} error={errors.name}>
                <Input
                    id="name"
                    name="name"
                    defaultValue={item?.name}
                    required
                />
            </Field>
            <WorkFields
                kind="item"
                work={item}
                members={members}
                hasCosts={hasCosts}
                errors={errors}
            />
        </>
    );

    return (
        <section
            aria-labelledby="look"
            className="flex min-w-0 flex-col gap-4 rounded-lg border bg-surface p-4 md:p-5"
        >
            {back}
            <header className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0 flex-1">
                    <h2 id="look" className="text-lg font-semibold break-words">
                        {look.name}
                    </h2>
                    <p className="text-small text-muted">
                        {[look.player, look.scenes || t('looks.not_on_stage')]
                            .join(' · ')
                            .trim()}
                    </p>
                </div>
                {canEdit && <EditLook place={place} look={look} />}
            </header>
            {look.photos.length > 0 && <LookPhotos look={look} place={place} />}
            <LookText look={look} />
            {look.items.length === 0 ? (
                <p className="text-muted">{t('looks.no_items')}</p>
            ) : (
                <WorkTable
                    label={t('looks.item')}
                    name={({ name }) => name}
                    rows={look.items}
                    onOpen={setItemId}
                    columns={[
                        {
                            label: t('work.acquire'),
                            isWide: true,
                            cell: ({ acquire }) =>
                                acquire && t(`acquire.${acquire}`),
                        },
                        {
                            label: t('work.owner'),
                            cell: ({ owner }) =>
                                owner ?? (
                                    <span className="text-muted">
                                        {t('work.nobody')}
                                    </span>
                                ),
                        },
                        {
                            label: t('work.status'),
                            cell: (item) => (
                                <WorkStatus kind="item" work={item} />
                            ),
                        },
                        ...(costOf(look.items) === null
                            ? []
                            : [
                                  {
                                      label: t('work.costs'),
                                      isWide: true,
                                      isNumber: true,
                                      cell: ({ cost_cents }: LookItem) =>
                                          cost_cents ? euro(cost_cents) : null,
                                  },
                              ]),
                    ]}
                />
            )}
            {canEdit && (
                <div className="flex flex-wrap gap-2">
                    <FormDialog
                        title={t('looks.item_add')}
                        submitLabel={t('common.add')}
                        trigger={<Button>{t('looks.item_add')}</Button>}
                        form={itemRoutes.store.form(place)}
                        fields={(errors) => fields(errors)}
                    />
                    <PhotoButton url={photoRoutes.store.url(place)} />
                </div>
            )}
            {opened && (
                <WorkDetail
                    kind="item"
                    name={opened.name}
                    work={opened}
                    form={itemRoutes.update.form({
                        production,
                        lookItem: opened.id,
                    })}
                    fields={(errors) => fields(errors, opened)}
                    onRemove={itemRoutes.destroy({
                        production,
                        lookItem: opened.id,
                    })}
                    onClose={() => setItemId(null)}
                >
                    <FromInventory
                        subject={{
                            type: 'look_item',
                            id: opened.id,
                            name: opened.name,
                        }}
                        pieces={opened.inventory}
                        canEdit={opened.can_edit}
                    />
                </WorkDetail>
            )}
        </section>
    );
}

export function LookText({ look }: { look: Look }) {
    return (
        <>
            {look.description && (
                <p className="break-words whitespace-pre-wrap">
                    {look.description}
                </p>
            )}
            {look.makeup_note && (
                <p className="break-words whitespace-pre-wrap text-muted">
                    {t('looks.makeup', { note: look.makeup_note })}
                </p>
            )}
        </>
    );
}

export function LookPhotos({
    look,
    place,
}: {
    look: Look;
    place: { production: string; look: number };
}) {
    return (
        <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3">
            {look.photos.map(({ id, url, can_remove }, index) => {
                const name = t('looks.photo_number', {
                    number: index + 1,
                    name: look.name,
                });

                return (
                    <li key={id} className="relative">
                        <a
                            href={url}
                            target="_blank"
                            rel="noreferrer"
                            className="block"
                        >
                            <img
                                src={url}
                                alt={name}
                                loading="lazy"
                                className="aspect-3/4 w-full rounded-md border object-cover"
                            />
                        </a>
                        {can_remove && (
                            <ConfirmDialog
                                title={t('common.remove_name', { name })}
                                description={t('common.irreversible')}
                                onConfirm={() =>
                                    router.delete(
                                        photoRoutes.destroy({
                                            ...place,
                                            photo: id,
                                        }),
                                        {
                                            preserveScroll: true,
                                            preserveState: true,
                                        },
                                    )
                                }
                            >
                                <Button
                                    variant="outline"
                                    size="icon"
                                    aria-label={`${t('photo.remove')}: ${name}`}
                                    className="absolute right-2 bottom-2 bg-surface"
                                >
                                    <Trash2 aria-hidden="true" />
                                </Button>
                            </ConfirmDialog>
                        )}
                    </li>
                );
            })}
        </ul>
    );
}

function EditLook({
    place,
    look,
}: {
    place: { production: string; look: number };
    look: Look;
}) {
    return (
        <FormDialog
            title={look.name}
            trigger={<Button variant="outline">{t('common.edit')}</Button>}
            form={lookRoutes.update.form(place)}
            fields={(errors) => (
                <>
                    <Field
                        name="description"
                        label={t('looks.description')}
                        error={errors.description}
                    >
                        <Textarea
                            id="description"
                            name="description"
                            defaultValue={look.description ?? ''}
                        />
                    </Field>
                    <Field
                        name="makeup_note"
                        label={t('looks.makeup_note')}
                        error={errors.makeup_note}
                    >
                        <Textarea
                            id="makeup_note"
                            name="makeup_note"
                            defaultValue={look.makeup_note ?? ''}
                        />
                    </Field>
                    <Field
                        name="makeup_minutes"
                        label={t('looks.makeup_minutes')}
                        error={errors.makeup_minutes}
                    >
                        <Input
                            id="makeup_minutes"
                            name="makeup_minutes"
                            type="number"
                            min={1}
                            max={240}
                            defaultValue={look.makeup_minutes ?? ''}
                        />
                    </Field>
                </>
            )}
        />
    );
}
