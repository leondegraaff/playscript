import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import CharactersTabs from '@/components/characters-tabs';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import ProgressBar from '@/components/progress-bar';
import Tick from '@/components/tick';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Select } from '@/components/ui/input';
import type { CastingSort } from '@/lib/casting';
import { castingLists, castingSorts } from '@/lib/casting';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { confirm, destroy, index, update } from '@/routes/productions/casting';
import { availability } from '@/routes/productions/planning';
import type { Candidate, CastingRole, DateCount } from '@/types';

type Change = { role: string; from: string | null; to: string | null };
type LostLook = { name: string; photos: number; items: number };

const scenesLabel = (count: number) =>
    count === 1 ? t('casting.scenes_one') : t('casting.scenes_many', { count });

const showError = (errors: Record<string, string>) =>
    toast.error(Object.values(errors)[0] ?? t('common.something_went_wrong'));

/**
 * Who gets which role, on paper: how large each role is and how often its
 * players can come. The director chooses; there is no advice here.
 */
export default function Casting({
    roles,
    round,
    chosen,
    candidates,
    changes,
    fingerprint,
    lostLooks,
}: {
    roles: CastingRole[];
    /** The answers come from this one. */
    round: { id: number; title: string } | null;
    chosen: string | null;
    candidates: Candidate[];
    changes: Change[];
    fingerprint: string;
    lostLooks: LostLook[];
}) {
    const production = usePage().props.currentProduction;
    const [sort, setSort] = useState<CastingSort>('name');
    const panel = useRef<HTMLElement>(null);

    if (!production) {
        return null;
    }

    const { slug } = production;
    const role = roles.find(({ key }) => key === chosen);
    const lists = castingLists(candidates, sort);
    const names = new Map(candidates.map(({ id, name }) => [id, name]));
    const choose = (key: string) =>
        router.get(
            index.url(slug, { query: { role: key } }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
                // On a phone the players are below all roles.
                onSuccess: () => {
                    if (window.innerWidth < 1024) {
                        panel.current?.scrollIntoView();
                    }
                },
            },
        );
    const give = (id: number) =>
        router.put(
            update(slug),
            {
                role: chosen,
                production_member_id: role?.member_id === id ? null : id,
            },
            { preserveScroll: true, preserveState: true, onError: showError },
        );
    const row = (candidate: Candidate) => (
        <CandidateRow
            key={candidate.id}
            candidate={candidate}
            role={role!.name}
            isChosen={role!.member_id === candidate.id}
            onChoose={() => give(candidate.id)}
        />
    );

    return (
        <>
            <Head title={t('casting.title')} />
            <PageHeader
                title={t('characters.title')}
                subtitle={[
                    t('casting.subtitle', {
                        count: roles.filter(({ member_id }) => member_id)
                            .length,
                        total: roles.length,
                    }),
                    changes.length > 0 &&
                        (changes.length === 1
                            ? t('casting.draft_one')
                            : t('casting.draft_many', {
                                  count: changes.length,
                              })),
                ]
                    .filter(Boolean)
                    .join(' · ')}
            >
                {changes.length > 0 && (
                    <div className="flex flex-wrap gap-2">
                        <ConfirmDialog
                            title={t('casting.reset_title')}
                            description={t('casting.reset_text')}
                            confirmLabel={t('casting.reset')}
                            onConfirm={() =>
                                router.delete(destroy(slug), {
                                    preserveScroll: true,
                                    preserveState: true,
                                    onError: showError,
                                })
                            }
                        >
                            <Button variant="outline">
                                {t('casting.reset')}
                            </Button>
                        </ConfirmDialog>
                        <FinalDialog
                            key={fingerprint}
                            production={slug}
                            changes={changes}
                            fingerprint={fingerprint}
                            lostLooks={lostLooks}
                        />
                    </div>
                )}
            </PageHeader>
            <CharactersTabs production={slug} />

            {!round && (
                <p className="flex flex-wrap items-center gap-x-4 gap-y-2">
                    {t('casting.no_round')}
                    <Button variant="outline" asChild>
                        <Link href={availability(slug)}>
                            {t('casting.to_rounds')}
                        </Link>
                    </Button>
                </p>
            )}
            {!role && <p className="text-muted">{t('characters.empty')}</p>}

            {role && (
                <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
                    <section
                        aria-label={t('casting.roles')}
                        className="flex flex-col gap-2.5"
                    >
                        <ul className="flex flex-col gap-2.5">
                            {roles.map((each) => (
                                <li key={each.key}>
                                    <RoleButton
                                        role={each}
                                        player={
                                            each.member_id
                                                ? names.get(each.member_id)
                                                : undefined
                                        }
                                        isChosen={each.key === chosen}
                                        onChoose={() => choose(each.key)}
                                    />
                                </li>
                            ))}
                        </ul>
                        <p className="flex gap-4 text-small text-muted">
                            <span className="flex items-center gap-1.5">
                                <Dot isPlanned={false} />
                                {t('casting.written')}
                            </span>
                            <span className="flex items-center gap-1.5">
                                <Dot isPlanned />
                                {t('casting.planned')}
                            </span>
                        </p>
                    </section>

                    <section
                        ref={panel}
                        aria-labelledby="players"
                        className="scroll-mt-4 rounded-lg border bg-surface p-4"
                    >
                        <div className="mb-2 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2
                                    id="players"
                                    className="font-serif text-xl font-semibold"
                                >
                                    <span className="sr-only">
                                        {t('casting.players', {
                                            role: role.name,
                                        })}
                                    </span>
                                    <span aria-hidden="true">{role.name}</span>
                                </h2>
                                {round && (
                                    <p className="text-small text-muted">
                                        {t('casting.round', {
                                            round: round.title,
                                        })}
                                    </p>
                                )}
                            </div>
                            {round && (
                                <label className="flex items-center gap-2">
                                    <span className="shrink-0">
                                        {t('casting.sort')}
                                    </span>
                                    <Select
                                        value={sort}
                                        onChange={({ target }) =>
                                            setSort(target.value as CastingSort)
                                        }
                                    >
                                        {castingSorts.map((key) => (
                                            <option key={key} value={key}>
                                                {t(`casting.sort.${key}`)}
                                            </option>
                                        ))}
                                    </Select>
                                </label>
                            )}
                        </div>
                        {candidates.length === 0 && (
                            <p className="text-muted">{t('casting.empty')}</p>
                        )}
                        <ul className="divide-y-1 divide-soft">
                            {lists.shown.map(row)}
                        </ul>
                        {(['noReply', 'notAsked'] as const).map(
                            (key) =>
                                lists[key].length > 0 && (
                                    <div key={key} className="mt-4">
                                        <h3 className="font-semibold">
                                            {t(
                                                key === 'noReply'
                                                    ? 'casting.no_reply'
                                                    : 'casting.not_asked',
                                            )}
                                        </h3>
                                        <ul className="divide-y-1 divide-soft">
                                            {lists[key].map(row)}
                                        </ul>
                                    </div>
                                ),
                        )}
                    </section>
                </div>
            )}
        </>
    );
}

const Dot = ({ isPlanned }: { isPlanned: boolean }) => (
    <i
        aria-hidden="true"
        className={cn(
            'inline-block size-3 rounded-full border-2 border-slate dark:border-ink',
            !isPlanned && 'bg-slate dark:bg-ink',
        )}
    />
);

function RoleButton({
    role: { name, scenes, scene_count, lines },
    player,
    isChosen,
    onChoose,
}: {
    role: CastingRole;
    player: string | undefined;
    isChosen: boolean;
    onChoose: () => void;
}) {
    const inScenes = scenes.filter(({ is_in }) => is_in);

    return (
        <button
            type="button"
            aria-pressed={isChosen}
            onClick={onChoose}
            className={cn(
                'grid min-h-16 w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1.5 rounded-lg border bg-surface px-4 py-3 text-left',
                isChosen &&
                    'outline-3 outline-offset-1 outline-slate dark:outline-ink',
            )}
        >
            <span className="font-semibold break-words">{name}</span>
            <span
                className={cn(
                    'text-right break-words',
                    player ? 'font-semibold' : 'text-muted',
                )}
            >
                {player ?? t('characters.not_cast')}
            </span>
            <span
                role="img"
                aria-label={t('casting.in_scenes', {
                    scenes: inScenes.map(({ label }) => label).join(', '),
                })}
                className="flex min-w-0 flex-wrap items-center gap-1"
            >
                {scenes.map(({ is_in, is_planned }, position) =>
                    is_in ? (
                        <Dot key={position} isPlanned={is_planned} />
                    ) : (
                        <i
                            key={position}
                            className="mx-1 inline-block size-1 rounded-full bg-muted opacity-50"
                        />
                    ),
                )}
            </span>
            <span className="text-right text-small text-muted">
                {scenesLabel(scene_count)}
                {', '}
                {lines === 1
                    ? t('casting.lines_one')
                    : t('casting.lines_many', { count: lines })}
            </span>
        </button>
    );
}

function CandidateRow({
    candidate,
    role,
    isChosen,
    onChoose,
}: {
    candidate: Candidate;
    role: string;
    isChosen: boolean;
    onChoose: () => void;
}) {
    const { name, wish, note, rehearsals, performances, together } = candidate;

    return (
        <li
            className={cn(
                'grid gap-2 px-2 py-3',
                isChosen && 'rounded-md bg-tint',
            )}
        >
            <div className="flex items-center gap-3">
                <div className="min-w-0 flex-1">
                    <h3 className="font-semibold break-words">{name}</h3>
                    {wish && (
                        <p className="text-small text-muted">
                            {t(`part_wish.${wish}`)}
                        </p>
                    )}
                </div>
                <Button
                    variant={isChosen ? 'chosen' : 'outline'}
                    aria-pressed={isChosen}
                    aria-label={t('casting.pick_for', { name, role })}
                    className="min-w-24"
                    onClick={onChoose}
                >
                    {t(isChosen ? 'casting.picked' : 'casting.pick')}
                </Button>
            </div>
            {rehearsals && performances && (
                <dl className="grid grid-cols-3 gap-3">
                    <Count label={t('casting.rehearsals')} count={rehearsals} />
                    <Count
                        label={t('casting.performances')}
                        count={performances}
                    />
                    <div className="min-w-0">
                        <dt className="text-caption text-muted">
                            {together?.scene
                                ? t('casting.together_scene', {
                                      scene: together.scene,
                                  })
                                : t('casting.together')}
                        </dt>
                        {!together && (
                            <dd className="text-small text-muted">
                                {t('casting.alone')}
                            </dd>
                        )}
                        {together?.scene && (
                            <dd>
                                <strong>{together.count}</strong>{' '}
                                {t('casting.of', { total: rehearsals.total })}{' '}
                                <span className="text-small text-muted">
                                    {t('casting.was', { count: together.was })}
                                </span>
                                <span className="mt-1 flex">
                                    <ProgressBar
                                        value={together.count}
                                        total={rehearsals.total}
                                    />
                                </span>
                            </dd>
                        )}
                        {together && together.unknown > 0 && (
                            <dd className="mt-1 text-small text-muted">
                                {together.unknown === 1
                                    ? t('casting.unknown_one')
                                    : t('casting.unknown_many', {
                                          count: together.unknown,
                                      })}
                            </dd>
                        )}
                    </div>
                </dl>
            )}
            {candidate.has.length > 0 && (
                <p className="text-small text-muted">
                    {t('casting.has', {
                        roles: candidate.has.join(', '),
                        scenes: scenesLabel(candidate.has_scenes),
                    })}
                </p>
            )}
            {candidate.clashes.map(({ scene, roles }) => (
                <p
                    key={scene}
                    className="text-small font-semibold text-negative-fg"
                >
                    {t('casting.clash', { scene, roles: roles.join(', ') })}
                </p>
            ))}
            {note && (
                <p className="text-small break-words whitespace-pre-wrap">
                    {note}
                </p>
            )}
        </li>
    );
}

function Count({ label, count }: { label: string; count: DateCount }) {
    const { yes, maybe, partial, open, total } = count;

    return (
        <div className="min-w-0">
            <dt className="text-caption text-muted">{label}</dt>
            <dd>
                <strong>{yes}</strong> {t('casting.of', { total })}
                <span className="mt-1 flex">
                    <ProgressBar value={yes} total={total} />
                </span>
                {[
                    maybe > 0 && t('casting.maybe', { count: maybe }),
                    partial > 0 && t('casting.partial', { count: partial }),
                    open > 0 && t('casting.open', { count: open }),
                ]
                    .filter(Boolean)
                    .map((line) => (
                        <span
                            key={String(line)}
                            className="block text-small text-muted"
                        >
                            {line}
                        </span>
                    ))}
            </dd>
        </div>
    );
}

/** What changes, before it counts for everyone. */
function FinalDialog({
    production,
    changes,
    fingerprint,
    lostLooks,
}: {
    production: string;
    changes: Change[];
    fingerprint: string;
    lostLooks: LostLook[];
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [accepts, setAccepts] = useState(false);

    return (
        <Dialog open={isOpen} onOpenChange={setIsOpen}>
            <DialogTrigger asChild>
                <Button>{t('casting.confirm')}</Button>
            </DialogTrigger>
            <DialogContent aria-describedby={undefined}>
                <DialogTitle>{t('casting.confirm_title')}</DialogTitle>
                <Form
                    {...confirm.form(production)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setIsOpen(false)}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <input
                                type="hidden"
                                name="seen"
                                value={fingerprint}
                            />
                            <ul className="grid gap-1.5">
                                {changes.map(({ role, from, to }) => (
                                    <li key={role} className="break-words">
                                        <strong>{role}</strong>{' '}
                                        {t('casting.change', {
                                            from: from ?? t('casting.nobody'),
                                            to: to ?? t('casting.nobody'),
                                        })}
                                    </li>
                                ))}
                            </ul>
                            <p className="text-muted">{t('casting.message')}</p>
                            {lostLooks.length > 0 && (
                                <div className="rounded-md border border-negative-fg bg-negative-bg px-4 pt-3 pb-1 text-negative-fg">
                                    <h3 className="font-semibold">
                                        {t('casting.lost_looks')}
                                    </h3>
                                    <ul>
                                        {lostLooks.map((look) => (
                                            <li key={look.name}>
                                                {t('casting.lost_look', look)}
                                            </li>
                                        ))}
                                    </ul>
                                    <Tick
                                        name="accept_looks"
                                        value="1"
                                        label={t('casting.accept_looks')}
                                        checked={accepts}
                                        onCheckedChange={(isChecked) =>
                                            setAccepts(isChecked === true)
                                        }
                                    />
                                    <InputError message={errors.accept_looks} />
                                </div>
                            )}
                            <InputError message={errors.casting} />
                            <Button
                                disabled={
                                    processing ||
                                    (lostLooks.length > 0 && !accepts)
                                }
                                className="justify-self-start"
                            >
                                {t('casting.confirm')}
                            </Button>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
