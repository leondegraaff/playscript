import { Head, router, usePage } from '@inertiajs/react';
import { Link2, Pencil, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import CustomRoles from '@/components/custom-roles';
import MemberDialog from '@/components/member-dialog';
import MembersTabs from '@/components/members-tabs';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';
import { roleLabel } from '@/lib/members';
import { destroy } from '@/routes/productions/members';
import type { CustomRole, Job, Member } from '@/types';

export default function Members({
    members,
    customRoles,
    applications,
    jobs,
}: {
    members: Member[];
    customRoles: CustomRole[];
    /** How many wait. */
    applications: number;
    jobs: Job[];
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    return (
        <>
            <Head title={t('members.title')} />
            <PageHeader title={t('members.title')} subtitle={production.name}>
                <MemberDialog
                    production={production.slug}
                    customRoles={customRoles}
                >
                    <Button>{t('members.add')}</Button>
                </MemberDialog>
            </PageHeader>

            <MembersTabs production={production.slug} waiting={applications} />

            <ul className="divide-y-1 divide-soft rounded-lg border bg-surface">
                {members.map((member) => (
                    <MemberRow
                        key={member.id}
                        production={production.slug}
                        member={member}
                        customRoles={customRoles}
                        jobs={jobs}
                    />
                ))}
            </ul>

            <CustomRoles
                production={production.slug}
                customRoles={customRoles}
            />
        </>
    );
}

function status(member: Member): string {
    if (member.email) {
        return member.email;
    }

    return t(member.invite_url ? 'members.invited' : 'members.no_account');
}

function MemberRow({
    production,
    member,
    customRoles,
    jobs,
}: {
    production: string;
    member: Member;
    customRoles: CustomRole[];
    jobs: Job[];
}) {
    const [, copy] = useClipboard();
    const name = member.display_name;
    const inviteUrl = member.invite_url;
    const has = [
        ...member.does,
        ...member.departments.map((department) => `department:${department}`),
        ...member.custom.map(({ id }) => `custom:${id}`),
    ];
    const more = jobs.filter(
        ({ key }) => member.asked.includes(key) && !has.includes(key),
    );

    const remove = () =>
        router.delete(destroy({ production, member: member.id }), {
            preserveScroll: true,
            onError: (errors) =>
                toast.error(errors.member ?? t('common.something_went_wrong')),
        });

    return (
        <li className="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-3">
            <div className="min-w-0 flex-1 basis-44">
                <p className="truncate font-semibold">{name}</p>
                <p className="truncate text-small text-muted">
                    {status(member)}
                </p>
            </div>
            <div className="w-32 sm:w-48">
                <p>{roleLabel(member)}</p>
                {member.heads.length > 0 && (
                    <p className="text-small text-muted">
                        {member.departments.length === 1
                            ? t('field.department_head')
                            : t('members.head_of', {
                                  departments: roleLabel({
                                      does: [],
                                      departments: member.heads,
                                      custom: [],
                                  }),
                              })}
                    </p>
                )}
                {more.length > 0 && (
                    <p className="text-small text-muted">
                        {t('members.also_wants', {
                            jobs: more.map(({ label }) => label).join(', '),
                        })}
                    </p>
                )}
            </div>
            <div className="ml-auto flex w-33 justify-end">
                {inviteUrl && (
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('members.copy_link_name', { name })}
                        title={t('members.copy_link')}
                        onClick={() => void copy(inviteUrl)}
                    >
                        <Link2 aria-hidden="true" />
                    </Button>
                )}
                <MemberDialog
                    production={production}
                    member={member}
                    customRoles={customRoles}
                >
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('members.edit_name', { name })}
                        title={t('common.edit')}
                    >
                        <Pencil aria-hidden="true" />
                    </Button>
                </MemberDialog>
                <ConfirmDialog
                    title={t('members.remove_title', { name })}
                    description={t('common.irreversible')}
                    onConfirm={remove}
                >
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('members.remove_title', { name })}
                        title={t('common.remove')}
                    >
                        <Trash2 aria-hidden="true" />
                    </Button>
                </ConfirmDialog>
            </div>
        </li>
    );
}
