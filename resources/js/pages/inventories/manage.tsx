import { Form, router } from '@inertiajs/react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import Field from '@/components/field';
import InventoryPage from '@/components/inventory-page';
import LabelFormatDialog from '@/components/label-format-dialog';
import Panel from '@/components/panel';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { formatName } from '@/lib/labels';
import { update } from '@/routes/inventories';
import * as managerRoutes from '@/routes/inventories/managers';
import { destroy } from '@/routes/productions/inventory';
import * as formatRoutes from '@/routes/inventories/label-formats';
import { print } from '@/routes/inventories/labels';
import type { InventoryHead, LabelFormat } from '@/types';

type Person = { id: number; name: string };

const visit = {
    preserveScroll: true,
    onError: (errors: Record<string, string>) => {
        toast.error(Object.values(errors)[0]);
    },
};

export default function ManageInventory({
    inventory,
    managers,
    people,
    productions,
    owner,
    formats,
}: {
    inventory: InventoryHead;
    managers: Person[];
    /** Members of the productions that use it, who do not manage it yet. */
    people: Person[];
    productions: {
        slug: string;
        name: string;
        is_closed: boolean;
        /** Collected, and not back. */
        away: number;
        can_unlink: boolean;
    }[];
    owner: { name: string | null; phone: string | null; email: string | null };
    formats: LabelFormat[];
}) {
    return (
        <InventoryPage inventory={inventory} title={t('inventory.manage')}>
            <div className="grid items-start gap-4 lg:grid-cols-2">
                <Panel title={t('inventory.title')}>
                    <Form
                        {...update.form(inventory.id)}
                        options={{ preserveScroll: true }}
                        className="flex items-end gap-2"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="min-w-0 flex-1">
                                    <Field
                                        name="name"
                                        label={t('inventory.name')}
                                        error={errors.name}
                                    >
                                        <Input
                                            id="name"
                                            name="name"
                                            maxLength={100}
                                            defaultValue={inventory.name}
                                            required
                                        />
                                    </Field>
                                </div>
                                <Button disabled={processing}>
                                    {t('common.save')}
                                </Button>
                            </>
                        )}
                    </Form>
                </Panel>
                <Panel title={t('inventory.managers')}>
                    <ul className="divide-y-1 divide-soft">
                        {managers.map(({ id, name }) => (
                            <li
                                key={id}
                                className="flex min-h-11 items-center justify-between gap-3 py-1"
                            >
                                <span className="min-w-0 break-words">
                                    {name}
                                </span>
                                {managers.length > 1 && (
                                    <Button
                                        variant="ghost"
                                        aria-label={`${t('common.remove')}: ${name}`}
                                        onClick={() =>
                                            router.delete(
                                                managerRoutes.destroy({
                                                    inventory: inventory.id,
                                                    user: id,
                                                }),
                                                visit,
                                            )
                                        }
                                    >
                                        {t('common.remove')}
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                    {people.length > 0 && (
                        <Form
                            {...managerRoutes.store.form(inventory.id)}
                            options={{ preserveScroll: true }}
                            className="flex items-end gap-2"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <div className="min-w-0 flex-1">
                                        <Field
                                            name="user_id"
                                            label={t('inventory.manager_add')}
                                            error={errors.user_id}
                                        >
                                            <Select
                                                id="user_id"
                                                name="user_id"
                                                required
                                            >
                                                {people.map(({ id, name }) => (
                                                    <option key={id} value={id}>
                                                        {name}
                                                    </option>
                                                ))}
                                            </Select>
                                        </Field>
                                    </div>
                                    <Button
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        {t('common.add')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </Panel>
                <Panel title={t('label.owner')}>
                    <Form
                        {...update.form(inventory.id)}
                        options={{ preserveScroll: true }}
                        className="grid gap-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                {(['name', 'phone', 'email'] as const).map(
                                    (key) => (
                                        <Field
                                            key={key}
                                            name={`owner_${key}`}
                                            label={t(`label.owner_${key}`)}
                                            error={errors[`owner_${key}`]}
                                        >
                                            <Input
                                                id={`owner_${key}`}
                                                name={`owner_${key}`}
                                                type={
                                                    {
                                                        name: 'text',
                                                        phone: 'tel',
                                                        email: 'email',
                                                    }[key]
                                                }
                                                maxLength={
                                                    key === 'phone' ? 50 : 100
                                                }
                                                defaultValue={owner[key] ?? ''}
                                                autoComplete="off"
                                            />
                                        </Field>
                                    ),
                                )}
                                <Button
                                    variant="outline"
                                    disabled={processing}
                                    className="justify-self-start"
                                >
                                    {t('common.save')}
                                </Button>
                            </>
                        )}
                    </Form>
                </Panel>
                <Panel title={t('label.formats')}>
                    <ul className="divide-y-1 divide-soft">
                        {formats
                            .filter(({ name }) => name !== null)
                            .map((format) => (
                                <li
                                    key={format.key}
                                    className="flex flex-wrap items-center justify-between gap-x-3 py-1"
                                >
                                    <span className="min-w-0 break-words">
                                        {formatName(format)}
                                        {!format.is_readable && (
                                            <span className="block text-small text-negative-fg">
                                                {t('label.code_small', {
                                                    size: String(
                                                        format.code_size,
                                                    ).replace('.', ','),
                                                })}
                                            </span>
                                        )}
                                    </span>
                                    <span className="flex flex-wrap">
                                        <Button variant="ghost" asChild>
                                            <a
                                                href={print.url(inventory.id, {
                                                    query: {
                                                        format: format.key,
                                                    },
                                                })}
                                                aria-label={`${t('label.test')}: ${format.name}`}
                                            >
                                                {t('label.test')}
                                            </a>
                                        </Button>
                                        <LabelFormatDialog
                                            format={format}
                                            form={formatRoutes.update.form({
                                                inventory: inventory.id,
                                                labelFormat: Number(format.key),
                                            })}
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    aria-label={`${t('common.edit')}: ${format.name}`}
                                                >
                                                    {t('common.edit')}
                                                </Button>
                                            }
                                        />
                                        <ConfirmDialog
                                            title={t('common.remove_name', {
                                                name: format.name ?? '',
                                            })}
                                            description={t(
                                                'common.irreversible',
                                            )}
                                            onConfirm={() =>
                                                router.delete(
                                                    formatRoutes.destroy({
                                                        inventory: inventory.id,
                                                        labelFormat: Number(
                                                            format.key,
                                                        ),
                                                    }),
                                                    visit,
                                                )
                                            }
                                        >
                                            <Button
                                                variant="ghost"
                                                aria-label={`${t('common.remove')}: ${format.name}`}
                                            >
                                                {t('common.remove')}
                                            </Button>
                                        </ConfirmDialog>
                                    </span>
                                </li>
                            ))}
                    </ul>
                    <LabelFormatDialog
                        form={formatRoutes.store.form(inventory.id)}
                        trigger={
                            <Button variant="outline" className="self-start">
                                {t('label.format_add')}
                            </Button>
                        }
                    />
                </Panel>
                <Panel title={t('productions.title')}>
                    <ul className="divide-y-1 divide-soft">
                        {productions.map((production) => (
                            <li
                                key={production.slug}
                                className="flex min-h-11 items-center justify-between gap-3 py-1"
                            >
                                <span className="min-w-0 break-words">
                                    {production.name}
                                    <span className="block text-small text-muted">
                                        {[
                                            production.is_closed &&
                                                t('inventory.closed'),
                                            production.away > 0 &&
                                                t('inventory.away', {
                                                    count: production.away,
                                                }),
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </span>
                                {production.can_unlink && (
                                    <ConfirmDialog
                                        title={t('inventory.unlink_name', {
                                            name: production.name,
                                        })}
                                        description={t(
                                            'inventory.unlink_warning',
                                        )}
                                        confirmLabel={t('inventory.unlink')}
                                        onConfirm={() =>
                                            router.delete(
                                                destroy(production.slug),
                                                visit,
                                            )
                                        }
                                    >
                                        <Button variant="ghost">
                                            {t('inventory.unlink')}
                                        </Button>
                                    </ConfirmDialog>
                                )}
                            </li>
                        ))}
                    </ul>
                </Panel>
            </div>
        </InventoryPage>
    );
}
