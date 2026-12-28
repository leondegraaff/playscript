import { Form, router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import Field from '@/components/field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input, Select } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';
import { departments, roles } from '@/lib/members';
import { renewInvite, store, update } from '@/routes/productions/members';
import type { Member, Role } from '@/types';

/** Adds a member, or edits the given one. */
export default function MemberDialog({
    production,
    member,
    children,
}: {
    production: string;
    member?: Member;
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>
            <DialogContent aria-describedby={undefined}>
                <DialogTitle>
                    {t(member ? 'members.edit' : 'members.add')}
                </DialogTitle>
                <MemberForm
                    production={production}
                    member={member}
                    onSaved={() => setOpen(false)}
                />
                {member && !member.has_account && (
                    <InviteLink production={production} member={member} />
                )}
            </DialogContent>
        </Dialog>
    );
}

function MemberForm({
    production,
    member,
    onSaved,
}: {
    production: string;
    member?: Member;
    onSaved: () => void;
}) {
    const [role, setRole] = useState<Role>(member?.role ?? 'actor');
    const action = member
        ? update.form({ production, member: member.id })
        : store.form(production);

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
            className="grid gap-5"
        >
            {({ errors, processing }) => (
                <>
                    <Field
                        name="display_name"
                        label={t('field.name')}
                        error={errors.display_name}
                    >
                        <Input
                            id="display_name"
                            name="display_name"
                            defaultValue={member?.display_name}
                            required
                        />
                    </Field>
                    <Field
                        name="role"
                        label={t('field.role')}
                        error={errors.role}
                    >
                        <Select
                            id="role"
                            name="role"
                            value={role}
                            onChange={(event) =>
                                setRole(event.target.value as Role)
                            }
                        >
                            {roles.map((value) => (
                                <option key={value} value={value}>
                                    {t(`role.${value}`)}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    {role === 'department' && (
                        <>
                            <Field
                                name="department"
                                label={t('field.department')}
                                error={errors.department}
                            >
                                <Select
                                    id="department"
                                    name="department"
                                    defaultValue={member?.department ?? 'tech'}
                                >
                                    {departments.map((value) => (
                                        <option key={value} value={value}>
                                            {t(`department.${value}`)}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                            <div className="flex min-h-11 items-center gap-3">
                                <Checkbox
                                    id="is_department_head"
                                    name="is_department_head"
                                    value="1"
                                    defaultChecked={member?.is_department_head}
                                />
                                <Label htmlFor="is_department_head">
                                    {t('field.department_head')}
                                </Label>
                            </div>
                        </>
                    )}
                    {!member && (
                        <Field
                            name="email"
                            label={t('field.email_optional')}
                            error={errors.email}
                        >
                            <Input id="email" name="email" type="email" />
                        </Field>
                    )}
                    <Button
                        disabled={processing}
                        className="justify-self-start"
                    >
                        {t(member ? 'common.save' : 'common.add')}
                    </Button>
                </>
            )}
        </Form>
    );
}

function InviteLink({
    production,
    member,
}: {
    production: string;
    member: Member;
}) {
    const [, copy] = useClipboard();
    const [error, setError] = useState<string>();
    const url = member.invite_url;

    return (
        <div className="grid gap-3 border-t-1 border-soft pt-4">
            {url && (
                <Field name="invite_url" label={t('members.invite_link')}>
                    <Input
                        id="invite_url"
                        value={url}
                        readOnly
                        onFocus={(event) => event.target.select()}
                    />
                </Field>
            )}
            <InputError message={error} />
            <div className="flex flex-wrap gap-2">
                {url && (
                    <Button variant="outline" onClick={() => void copy(url)}>
                        {t('members.copy_link')}
                    </Button>
                )}
                <Button
                    variant="outline"
                    onClick={() =>
                        router.post(
                            renewInvite({ production, member: member.id }),
                            {},
                            {
                                preserveScroll: true,
                                preserveState: true,
                                onError: () =>
                                    setError(t('common.something_went_wrong')),
                            },
                        )
                    }
                >
                    {t('members.new_link')}
                </Button>
            </div>
        </div>
    );
}
