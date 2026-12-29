import { Form, router } from '@inertiajs/react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import Field from '@/components/field';
import InventoryPage from '@/components/inventory-page';
import Panel from '@/components/panel';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { update } from '@/routes/inventories';
import * as managerRoutes from '@/routes/inventories/managers';
import { destroy } from '@/routes/productions/inventory';
import type { InventoryHead } from '@/types';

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
