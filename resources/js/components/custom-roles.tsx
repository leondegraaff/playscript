import { router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { destroy, store, update } from '@/routes/productions/custom-roles';
import type { CustomRole } from '@/types';

/** What there is to do in this production alone, such as the canteen. */
export default function CustomRoles({
    production,
    customRoles,
}: {
    production: string;
    customRoles: CustomRole[];
}) {
    return (
        <section className="flex flex-col gap-2">
            <div className="flex min-h-11 items-center justify-between gap-4">
                <h2 className="text-lg font-bold">{t('custom_roles.title')}</h2>
                <CustomRoleDialog
                    production={production}
                    trigger={
                        <Button variant="outline">
                            {t('custom_roles.add')}
                        </Button>
                    }
                />
            </div>
            {customRoles.length > 0 && (
                <ul className="divide-y-1 divide-soft rounded-lg border bg-surface">
                    {customRoles.map((customRole) => {
                        const { id, name } = customRole;

                        return (
                            <li
                                key={id}
                                className="flex min-h-14 items-center gap-4 px-5"
                            >
                                <span className="min-w-0 flex-1 break-words">
                                    {name}
                                </span>
                                <CustomRoleDialog
                                    production={production}
                                    customRole={customRole}
                                    trigger={
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            title={t('common.edit')}
                                            aria-label={t('common.edit_name', {
                                                name,
                                            })}
                                        >
                                            <Pencil aria-hidden="true" />
                                        </Button>
                                    }
                                />
                                <ConfirmDialog
                                    title={t('common.remove_name', { name })}
                                    description={t('common.irreversible')}
                                    onConfirm={() =>
                                        router.delete(
                                            destroy({
                                                production,
                                                customRole: id,
                                            }),
                                            {
                                                preserveScroll: true,
                                                onError: (errors) =>
                                                    toast.error(
                                                        Object.values(
                                                            errors,
                                                        )[0],
                                                    ),
                                            },
                                        )
                                    }
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        title={t('common.remove')}
                                        aria-label={t('common.remove_name', {
                                            name,
                                        })}
                                    >
                                        <Trash2 aria-hidden="true" />
                                    </Button>
                                </ConfirmDialog>
                            </li>
                        );
                    })}
                </ul>
            )}
        </section>
    );
}

function CustomRoleDialog({
    production,
    customRole,
    trigger,
}: {
    production: string;
    customRole?: CustomRole;
    trigger: ReactNode;
}) {
    return (
        <FormDialog
            title={t(customRole ? 'custom_roles.edit' : 'custom_roles.add')}
            submitLabel={t(customRole ? 'common.save' : 'common.add')}
            trigger={trigger}
            form={
                customRole
                    ? update.form({ production, customRole: customRole.id })
                    : store.form(production)
            }
            fields={(errors) => (
                <Field name="name" label={t('field.name')} error={errors.name}>
                    <Input
                        id="name"
                        name="name"
                        maxLength={50}
                        defaultValue={customRole?.name}
                        required
                    />
                </Field>
            )}
        />
    );
}
