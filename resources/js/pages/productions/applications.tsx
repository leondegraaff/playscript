import { Form, Head, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import Field from '@/components/field';
import GroupFilter from '@/components/group-filter';
import InputError from '@/components/input-error';
import ConfirmDialog from '@/components/confirm-dialog';
import JoinLinkCard from '@/components/join-link';
import MembersTabs from '@/components/members-tabs';
import PageHeader from '@/components/page-header';
import Pill from '@/components/pill';
import RoleFields from '@/components/role-fields';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { doesOf } from '@/lib/members';
import { admit, decline } from '@/routes/productions/applications';
import type { Applicant, CustomRole, Job, JoinLink } from '@/types';

type Person = { id: number; display_name: string };

/** Who asked to take part, until the director decides. */
export default function Applications({
    applications,
    customRoles,
    jobs,
    joinLink,
    withoutAccount,
}: {
    applications: Applicant[];
    customRoles: CustomRole[];
    jobs: Job[];
    joinLink: JoinLink | null;
    /** Who an application can turn out to be. */
    withoutAccount: Person[];
}) {
    const production = usePage().props.currentProduction;
    const [filter, setFilter] = useState('all');
    const [picked, setPicked] = useState<number[]>([]);

    if (!production) {
        return null;
    }

    const { slug, name, closed_on: closed } = production;
    const shown = applications.filter(
        ({ choices }) => filter === 'all' || choices.includes(filter),
    );
    // Only who is on the screen, so that nobody is let in unseen.
    const chosen = shown.filter(({ id }) => picked.includes(id));
    const count = applications.length;

    return (
        <>
            <Head title={t('applications.title')} />
            <PageHeader title={t('members.title')} subtitle={name} />
            <MembersTabs production={slug} waiting={count} />

            {(!closed || joinLink) && (
                <JoinLinkCard
                    production={production}
                    link={joinLink}
                    jobs={jobs}
                />
            )}

            {count === 0 && (
                <p className="text-muted">{t('applications.empty')}</p>
            )}
            {count > 0 && (
                <>
                    <div className="flex flex-wrap gap-2">
                        <GroupFilter
                            groups={[
                                {
                                    key: 'all',
                                    label: `${t('applications.everyone')} ${count}`,
                                },
                                ...jobs
                                    .map(({ key, label }) => ({
                                        key,
                                        label,
                                        total: applications.filter(
                                            ({ choices }) =>
                                                choices.includes(key),
                                        ).length,
                                    }))
                                    .filter(
                                        ({ key, total }) =>
                                            total > 0 || key === filter,
                                    )
                                    .map(({ key, label, total }) => ({
                                        key,
                                        label: `${label} ${total}`,
                                    })),
                            ]}
                            chosen={filter}
                            onChoose={setFilter}
                        />
                    </div>
                    <div className="flex min-h-11 flex-wrap items-center gap-x-6 gap-y-2">
                        <label className="flex min-h-11 items-center gap-3 px-5">
                            <Checkbox
                                checked={
                                    chosen.length === 0
                                        ? false
                                        : chosen.length === shown.length ||
                                          'indeterminate'
                                }
                                disabled={shown.length === 0}
                                onCheckedChange={(isChosen) =>
                                    setPicked(
                                        isChosen === true
                                            ? shown.map(({ id }) => id)
                                            : [],
                                    )
                                }
                            />
                            {chosen.length > 0
                                ? t('applications.picked', {
                                      count: chosen.length,
                                  })
                                : t('applications.pick_all')}
                        </label>
                        {chosen.length > 1 && (
                            <AdmitDialog
                                production={slug}
                                people={chosen}
                                customRoles={customRoles}
                                withoutAccount={[]}
                                trigger={
                                    <Button>
                                        {t('applications.admit_many')}
                                    </Button>
                                }
                            />
                        )}
                    </div>
                    <ul className="divide-y-1 divide-soft rounded-lg border bg-surface">
                        {shown.map((person) => (
                            <li
                                key={person.id}
                                className="flex flex-wrap items-start gap-x-3 gap-y-1 py-3 pr-5 pl-2"
                            >
                                <label className="flex size-11 shrink-0 items-center justify-center">
                                    <Checkbox
                                        aria-label={t('applications.pick', {
                                            name: person.name,
                                        })}
                                        checked={picked.includes(person.id)}
                                        onCheckedChange={(isChosen) =>
                                            setPicked((all) =>
                                                isChosen
                                                    ? [...all, person.id]
                                                    : all.filter(
                                                          (id) =>
                                                              id !== person.id,
                                                      ),
                                            )
                                        }
                                    />
                                </label>
                                <Applied person={person} jobs={jobs} />
                                <div className="ml-auto flex flex-wrap gap-2 max-sm:ml-14">
                                    <ConfirmDialog
                                        title={t('applications.decline_title', {
                                            name: person.name,
                                        })}
                                        description={t(
                                            'applications.no_message',
                                        )}
                                        confirmLabel={t('applications.decline')}
                                        onConfirm={() =>
                                            router.post(
                                                decline({
                                                    production: slug,
                                                    application: person.id,
                                                }),
                                                {},
                                                {
                                                    preserveScroll: true,
                                                    onError: () =>
                                                        toast.error(
                                                            t(
                                                                'common.something_went_wrong',
                                                            ),
                                                        ),
                                                },
                                            )
                                        }
                                    >
                                        <Button variant="outline">
                                            {t('applications.decline')}
                                        </Button>
                                    </ConfirmDialog>
                                    <AdmitDialog
                                        production={slug}
                                        people={[person]}
                                        customRoles={customRoles}
                                        withoutAccount={withoutAccount}
                                        trigger={
                                            <Button variant="outline">
                                                {t('applications.admit')}
                                            </Button>
                                        }
                                    />
                                </div>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </>
    );
}

function Applied({ person, jobs }: { person: Applicant; jobs: Job[] }) {
    return (
        <div className="min-w-0 flex-1 basis-56">
            <h2 className="font-semibold break-words">{person.name}</h2>
            <p className="text-small break-words text-muted">{person.email}</p>
            <ul className="my-1.5 flex flex-wrap gap-1.5">
                {jobs
                    .filter(({ key }) => person.choices.includes(key))
                    .map(({ key, label }) => (
                        <li key={key}>
                            <Pill tone="outline">{label}</Pill>
                        </li>
                    ))}
            </ul>
            {person.part_size && (
                <p className="text-muted">
                    {t(`part_wish.${person.part_size}`)}
                </p>
            )}
            {person.note && (
                <p className="break-words whitespace-pre-wrap">{person.note}</p>
            )}
        </div>
    );
}

/** One person with what they asked for, or several for the same. */
function AdmitDialog({
    production,
    people,
    customRoles,
    withoutAccount,
    trigger,
}: {
    production: string;
    people: Applicant[];
    customRoles: CustomRole[];
    withoutAccount: Person[];
    trigger: ReactNode;
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [first] = people;
    const isOne = people.length === 1;

    return (
        <Dialog open={isOpen} onOpenChange={setIsOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent aria-describedby={undefined}>
                <DialogTitle>
                    {isOne
                        ? t('applications.admit_name', { name: first!.name })
                        : t('applications.admit_count', {
                              count: people.length,
                          })}
                </DialogTitle>
                <Form
                    {...admit.form(production)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setIsOpen(false)}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            {people.map(({ id }) => (
                                <input
                                    key={id}
                                    type="hidden"
                                    name="applications[]"
                                    value={id}
                                />
                            ))}
                            {!isOne && (
                                <p className="break-words">
                                    {people.map(({ name }) => name).join(', ')}
                                </p>
                            )}
                            <RoleFields
                                chosen={doesOf(
                                    isOne ? first!.choices : [],
                                    customRoles,
                                )}
                                customRoles={customRoles}
                                error={errors.roles}
                            />
                            {withoutAccount.length > 0 && (
                                <Field
                                    name="member_id"
                                    label={t('applications.link')}
                                    error={errors.member_id}
                                >
                                    <Select id="member_id" name="member_id">
                                        <option value="">
                                            {t('applications.new_member')}
                                        </option>
                                        {withoutAccount.map(
                                            ({ id, display_name }) => (
                                                <option key={id} value={id}>
                                                    {display_name}
                                                </option>
                                            ),
                                        )}
                                    </Select>
                                </Field>
                            )}
                            <InputError message={errors.applications} />
                            <Button
                                disabled={processing}
                                className="justify-self-start"
                            >
                                {t('applications.admit')}
                            </Button>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
