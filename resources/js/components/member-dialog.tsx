import { Form, router } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';
import { departments, roles } from '@/lib/members';
import { renewInvite, store, update } from '@/routes/productions/members';
import type { Department, Member } from '@/types';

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
    const [chosen, setChosen] = useState<Department[]>(
        member?.departments ?? [],
    );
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
                    <fieldset aria-describedby="roles-error">
                        <legend className="mb-1 font-semibold">
                            {t('members.does')}
                        </legend>
                        {roles.map((role) => (
                            <Tick
                                key={role}
                                name="roles[]"
                                value={role}
                                label={t(`role.${role}`)}
                                defaultChecked={
                                    member?.does.includes(role) ??
                                    role === 'actor'
                                }
                            />
                        ))}
                        {departments.map((department) => (
                            <div
                                key={department}
                                className="grid grid-cols-2 gap-4"
                            >
                                <Tick
                                    name="departments[]"
                                    value={department}
                                    label={t(`department.${department}`)}
                                    checked={chosen.includes(department)}
                                    onCheckedChange={(isChosen) =>
                                        setChosen((all) =>
                                            isChosen
                                                ? [...all, department]
                                                : all.filter(
                                                      (each) =>
                                                          each !== department,
                                                  ),
                                        )
                                    }
                                />
                                {chosen.includes(department) && (
                                    <Tick
                                        name="heads[]"
                                        value={department}
                                        label={t('field.department_head')}
                                        about={` ${t(`department.${department}`)}`}
                                        defaultChecked={member?.heads.includes(
                                            department,
                                        )}
                                    />
                                )}
                            </div>
                        ))}
                        <div id="roles-error">
                            <InputError message={errors.roles} />
                        </div>
                    </fieldset>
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

function Tick({
    name,
    value,
    label,
    about,
    ...props
}: {
    name: string;
    value: string;
    label: string;
    /** What the label is about, for who does not see the row. */
    about?: string;
} & ComponentProps<typeof Checkbox>) {
    const id = `${name}-${value}`;

    return (
        <div className="flex min-h-11 items-center gap-3">
            <Checkbox id={id} name={name} value={value} {...props} />
            <Label htmlFor={id}>
                {label}
                {about && <span className="sr-only">{about}</span>}
            </Label>
        </div>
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
