import { Head, Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ClosedNotice from '@/components/closed-notice';
import ConfirmDialog from '@/components/confirm-dialog';
import Face from '@/components/dossier/face';
import { LanguageOptions } from '@/components/language-select';
import PageHeader from '@/components/page-header';
import ProgressBar from '@/components/progress-bar';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { roleLabel } from '@/lib/members';
import { sceneStatuses } from '@/lib/scenes';
import { script } from '@/routes/productions';
import { show as showCharacter } from '@/routes/productions/characters';
import { show as showCleanup } from '@/routes/productions/cleanup';
import { open as openScript } from '@/routes/productions/script';
import { destroy, store } from '@/routes/productions/closure';
import { update as updateLanguage } from '@/routes/productions/language';
import { index as departmentsIndex } from '@/routes/productions/departments';
import { index as applicationsIndex } from '@/routes/productions/applications';
import { index as membersIndex } from '@/routes/productions/members';
import { show as showScene } from '@/routes/productions/scenes';
import type {
    Department,
    DossierCharacter,
    SceneRef,
    SceneStatus,
} from '@/types';

function Card({ label, children }: { label: string; children: ReactNode }) {
    return (
        <section className="flex min-w-0 flex-col items-start gap-1 rounded-lg border bg-surface p-5">
            <h2 className="text-caption font-semibold tracking-wider text-muted uppercase">
                {label}
            </h2>
            {children}
        </section>
    );
}

function scenesLabel(count: number): string {
    if (count === 0) {
        return t('dashboard.no_scenes');
    }

    return count === 1
        ? t('dashboard.scenes_one')
        : t('dashboard.scenes_many', { count });
}

function invitedLabel(count: number): string {
    if (count === 0) {
        return t('dashboard.invited_none');
    }

    return count === 1
        ? t('dashboard.invited_one')
        : t('dashboard.invited_many', { count });
}

type OpenItem = {
    text: string;
    scene: SceneRef;
    department?: Department | null;
};

const SHOWN = 5;

/** What still has to be settled, each with a link to its scene. */
function OpenItems({
    label,
    items,
    production,
}: {
    label: string;
    items: OpenItem[];
    production: string;
}) {
    return (
        items.length > 0 && (
            <Card label={label}>
                <p className="text-[22px] font-bold">{items.length}</p>
                <ul className="w-full">
                    {items
                        .slice(0, SHOWN)
                        .map(({ text, scene, department }, index) => (
                            <li key={index}>
                                <Link
                                    href={showScene({
                                        production,
                                        scene: scene.id,
                                    })}
                                    className="flex min-h-11 items-center justify-between gap-3 rounded-sm hover:underline"
                                >
                                    <span className="truncate">{text}</span>
                                    <span className="shrink-0 text-small text-muted">
                                        {department &&
                                            `${t(`department.${department}`)} · `}
                                        {t('common.scene', {
                                            number: scene.number,
                                        })}
                                    </span>
                                </Link>
                            </li>
                        ))}
                </ul>
                {items.length > SHOWN && (
                    <p className="text-muted">
                        {t('dashboard.more', { count: items.length - SHOWN })}
                    </p>
                )}
            </Card>
        )
    );
}

function DepartmentBars({
    bars,
}: {
    bars: { department: Department; done: number; total: number }[];
}) {
    return (
        <ul className="flex w-full flex-col gap-2.5 py-1.5">
            {bars.map(({ department, done, total }) => (
                <li key={department}>
                    <p className="flex justify-between gap-3 text-small">
                        <span>{t(`department.${department}`)}</span>
                        <span className="text-muted">
                            {t('overview.of', { done, total })}
                        </span>
                    </p>
                    <div className="mt-1 flex">
                        <ProgressBar value={done} total={total} />
                    </div>
                </li>
            ))}
        </ul>
    );
}

/** Who someone plays, with the way to the dossier. */
function RoleCard({
    production,
    role: { id, name, kind, portrait, summary },
}: {
    production: string;
    role: DossierCharacter;
}) {
    return (
        <Card label={t('dashboard.role')}>
            <div className="flex w-full items-center gap-3 py-1">
                <Face name={name} kind={kind} portrait={portrait} />
                <p className="min-w-0 text-[22px] font-bold break-words">
                    {name}
                </p>
            </div>
            {summary && <p className="text-muted">{summary}</p>}
            <TextLink href={showCharacter({ production, character: id })}>
                {t('dossier.open')}
            </TextLink>
        </Card>
    );
}

export default function Dashboard({
    cleanup,
    roles,
    scenes,
    planned,
    revision,
    changed,
    questions,
    unknown,
    openLines,
    comments,
    departments,
    members,
    inventoryOut,
}: {
    /** The lists of today, with the own jobs that are still open. */
    cleanup: { id: number; start_time: string; jobs: string[] }[];
    /** Who this member plays. */
    roles: DossierCharacter[];
    revision: { number: number; summary: string } | null;
    /** The lines of this player that changed in the last revision. */
    changed: OpenItem[];
    questions: OpenItem[];
    unknown: OpenItem[];
    /** Lines that wait for the generation that says them. */
    openLines: OpenItem[];
    comments: OpenItem[];
    scenes: Partial<Record<SceneStatus, number>>;
    /** Not written yet; none for whoever may not know. */
    planned: number;
    departments: {
        bars: { department: Department; done: number; total: number }[];
        attention: number;
    };
    members: { total: number; invited: number; applied: number } | null;
    /** Collected from the inventory, and not back. */
    inventoryOut: number;
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug, name, title, member, can, closed_on: closed } = production;
    const total = Object.values(scenes).reduce((sum, count) => sum + count, 0);

    return (
        <>
            <Head title={name} />
            <PageHeader
                title={
                    members
                        ? t('nav.dashboard')
                        : t('dashboard.greeting', { name: member.display_name })
                }
                subtitle={[name, title, roleLabel(member)]
                    .filter(Boolean)
                    .join(' · ')}
            />

            <ClosedNotice />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {cleanup.map(({ id, start_time, jobs }) => (
                    <Card
                        key={id}
                        label={[
                            t('cleanup.title'),
                            // Two shows on one day each have a list.
                            cleanup.length > 1 && start_time,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    >
                        <p className="text-[22px] font-bold break-words">
                            {jobs.join(', ') || t('cleanup.no_own')}
                        </p>
                        <TextLink
                            href={showCleanup({ production: slug, event: id })}
                        >
                            {t('cleanup.open_list')}
                        </TextLink>
                    </Card>
                ))}
                {roles.map((role) => (
                    <RoleCard key={role.id} production={slug} role={role} />
                ))}
                <Card label={t('nav.script')}>
                    <p className="text-[22px] font-bold">
                        {scenesLabel(total)}
                    </p>
                    {total + planned > 0 && (
                        <p className="text-muted">
                            {[
                                ...(planned > 0
                                    ? [
                                          t('scene_plan.planned', {
                                              count: planned,
                                          }),
                                      ]
                                    : []),
                                ...sceneStatuses
                                    .filter((status) => scenes[status])
                                    .map((status) =>
                                        t(`scene_count.${status}`, {
                                            count: scenes[status] ?? 0,
                                        }),
                                    ),
                            ].join(' · ')}
                        </p>
                    )}
                    {revision && (
                        <p className="text-muted">
                            {`${t('revision.number', { number: revision.number })} · ${revision.summary}`}
                        </p>
                    )}
                    <TextLink
                        href={can.edit_script ? openScript(slug) : script(slug)}
                    >
                        {t('dashboard.open_script')}
                    </TextLink>
                </Card>

                {revision && (
                    <OpenItems
                        label={t('revision.changed_lines', {
                            number: revision.number,
                        })}
                        items={changed}
                        production={slug}
                    />
                )}
                <OpenItems
                    label={t('dashboard.questions')}
                    items={questions}
                    production={slug}
                />
                <OpenItems
                    label={t('dashboard.unknown')}
                    items={unknown}
                    production={slug}
                />
                <OpenItems
                    label={t('dashboard.open_lines')}
                    items={openLines}
                    production={slug}
                />
                <OpenItems
                    label={t('dashboard.comments')}
                    items={comments}
                    production={slug}
                />

                {departments.bars.some((bar) => bar.total > 0) && (
                    <Card label={t('departments.title')}>
                        <DepartmentBars bars={departments.bars} />
                        {departments.attention > 0 && (
                            <p className="mt-1 text-muted">
                                {departments.attention === 1
                                    ? t('overview.attention_one')
                                    : t('overview.attention_many', {
                                          count: departments.attention,
                                      })}
                            </p>
                        )}
                        <TextLink href={departmentsIndex(slug)}>
                            {t('dashboard.open_departments')}
                        </TextLink>
                    </Card>
                )}

                {members && (
                    <Card label={t('dashboard.members')}>
                        <p className="text-[22px] font-bold">
                            {members.total === 1
                                ? t('dashboard.members_one')
                                : t('dashboard.members_many', {
                                      count: members.total,
                                  })}
                        </p>
                        <p className="text-muted">
                            {invitedLabel(members.invited)}
                        </p>
                        <TextLink href={membersIndex(slug)}>
                            {t('dashboard.open_members')}
                        </TextLink>
                        {members.applied > 0 && (
                            <TextLink href={applicationsIndex(slug)}>
                                {members.applied === 1
                                    ? t('dashboard.applied_one')
                                    : t('dashboard.applied_many', {
                                          count: members.applied,
                                      })}
                            </TextLink>
                        )}
                    </Card>
                )}
            </div>

            {can.close && (
                <label className="flex flex-wrap items-center gap-3">
                    {t('production.language')}
                    <Select
                        className="w-auto"
                        value={production.language}
                        onChange={({ target }) =>
                            router.patch(
                                updateLanguage(slug),
                                { language: target.value },
                                { preserveScroll: true },
                            )
                        }
                    >
                        <LanguageOptions />
                    </Select>
                </label>
            )}
            {can.close &&
                (closed ? (
                    <Button
                        variant="ghost"
                        className="self-start underline"
                        onClick={() =>
                            router.delete(destroy(slug), {
                                preserveScroll: true,
                            })
                        }
                    >
                        {t('production.reopen')}
                    </Button>
                ) : (
                    <ConfirmDialog
                        title={t('production.close')}
                        description={[
                            inventoryOut > 0 &&
                                (inventoryOut === 1
                                    ? t('inventory.close_one')
                                    : t('inventory.close_many', {
                                          count: inventoryOut,
                                      })),
                            t('production.close_confirm'),
                        ]
                            .filter(Boolean)
                            .join(' ')}
                        confirmLabel={t('production.close')}
                        confirmVariant="default"
                        onConfirm={() =>
                            router.post(
                                store(slug),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Button
                            variant="ghost"
                            className="self-start underline"
                        >
                            {t('production.close')}
                        </Button>
                    </ConfirmDialog>
                ))}
        </>
    );
}
