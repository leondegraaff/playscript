import { Form, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import DepartmentsPage from '@/components/departments-page';
import Field from '@/components/field';
import GroupFilter from '@/components/group-filter';
import Pill from '@/components/pill';
import SavedInput from '@/components/saved-input';
import SidePanel from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { Fact, Facts } from '@/components/work-detail';
import WorkTable from '@/components/work-table';
import { duration, seconds } from '@/lib/duration';
import { region, t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import * as changeRoutes from '@/routes/productions/costume-changes';
import { show as print } from '@/routes/productions/print';
import type { CostumeChange, WorkOwner } from '@/types';

type Settings = {
    tight_change_seconds: number;
    reading_wpm: number;
    direction_seconds: number;
};

const orders = {
    tight: (a: CostumeChange, b: CostumeChange) =>
        a.seconds - b.seconds || a.start - b.start,
    player: (a: CostumeChange, b: CostumeChange) =>
        a.player.localeCompare(b.player, region) || a.start - b.start,
    scene: (a: CostumeChange, b: CostumeChange) => a.start - b.start,
};

export default function CostumeChanges({
    changes,
    settings,
    measured_on: measuredOn,
    members,
}: {
    changes: CostumeChange[];
    settings: Settings;
    /** The day of the last measurement; null when there is none. */
    measured_on: string | null;
    members: WorkOwner[];
}) {
    const production = usePage().props.currentProduction;
    const [order, setOrder] = useState<keyof typeof orders>('tight');
    const [openedId, setOpenedId] = useState<number | null>(null);

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const canEdit = can.manage.includes('wardrobe');
    const tight = changes.filter(({ is_tight }) => is_tight).length;
    const rows = changes.map((change, id) => ({ ...change, id }));
    const opened = openedId === null ? undefined : rows[openedId];

    return (
        <DepartmentsPage
            title={t('changes.title')}
            subtitle={[
                changes.length === 1
                    ? t('changes.count_one')
                    : t('changes.count_many', { count: changes.length }),
                tight > 0 && t('changes.tight_count', { count: tight }),
            ]}
            actions={
                <Button variant="outline" asChild>
                    <a
                        href={print.url({
                            production: slug,
                            document: 'costume-changes',
                        })}
                    >
                        {t('changes.print')}
                    </a>
                </Button>
            }
        >
            {changes.length === 0 ? (
                <p className="text-muted">{t('changes.empty')}</p>
            ) : (
                <>
                    <div className="flex flex-wrap gap-2">
                        <GroupFilter
                            groups={[
                                { key: 'tight', label: t('changes.by_time') },
                                {
                                    key: 'player',
                                    label: t('changes.by_player'),
                                },
                                { key: 'scene', label: t('changes.by_scene') },
                            ]}
                            chosen={order}
                            onChoose={(key) =>
                                setOrder(key as keyof typeof orders)
                            }
                        />
                    </div>
                    <WorkTable
                        label={t('changes.player')}
                        name={({ player }) => player}
                        rows={rows.toSorted(orders[order])}
                        onOpen={setOpenedId}
                        columns={[
                            {
                                label: t('changes.change'),
                                cell: ({ from, to }) =>
                                    t('changes.from_to', {
                                        from: from.name,
                                        to: to.name,
                                    }),
                            },
                            {
                                label: t('changes.when'),
                                isWide: true,
                                cell: ({ when }) => when,
                            },
                            {
                                label: t('changes.time'),
                                cell: (change) => (
                                    <Time change={change} settings={settings} />
                                ),
                            },
                            {
                                label: t('changes.what'),
                                isWide: true,
                                cell: ({ what }) => what,
                            },
                            {
                                label: t('changes.help'),
                                isWide: true,
                                cell: ({ help }) =>
                                    help ?? (
                                        <span className="text-muted">
                                            {t('work.nobody')}
                                        </span>
                                    ),
                            },
                        ]}
                    />
                </>
            )}
            <SettingsBar
                production={slug}
                settings={settings}
                measuredOn={measuredOn}
                canEdit={canEdit}
            />
            {opened && (
                <SidePanel
                    title={`${opened.player}: ${t('changes.from_to', {
                        from: opened.from.name,
                        to: opened.to.name,
                    })}`}
                    onClose={() => setOpenedId(null)}
                >
                    <Facts>
                        <Fact label={t('changes.when')}>{opened.when}</Fact>
                        <Fact label={t('changes.time')}>
                            <Time change={opened} settings={settings} />
                        </Fact>
                        {!canEdit && opened.what && (
                            <Fact label={t('changes.what')}>{opened.what}</Fact>
                        )}
                        {!canEdit && (
                            <Fact label={t('changes.help')}>
                                {opened.help ?? t('work.nobody')}
                            </Fact>
                        )}
                    </Facts>
                    {canEdit && (
                        <ChangeForm
                            production={slug}
                            change={opened}
                            members={members}
                            onSaved={() => setOpenedId(null)}
                        />
                    )}
                </SidePanel>
            )}
        </DepartmentsPage>
    );
}

function Time({
    change,
    settings,
}: {
    change: CostumeChange;
    settings: Settings;
}) {
    const isRoomy = change.seconds >= settings.tight_change_seconds * 2;

    return (
        <span className="flex flex-wrap items-center gap-x-2">
            <Pill
                tone={
                    change.is_tight
                        ? 'negative'
                        : isRoomy
                          ? 'positive'
                          : 'outline'
                }
            >
                {duration(change.seconds)}
                {change.is_tight && (
                    <span className="sr-only"> {t('changes.tight')}</span>
                )}
            </Pill>
            <span className="text-caption text-muted">
                {t(
                    change.is_measured
                        ? 'changes.measured'
                        : 'changes.estimated',
                )}
            </span>
        </span>
    );
}

function ChangeForm({
    production,
    change,
    members,
    onSaved,
}: {
    production: string;
    change: CostumeChange;
    members: WorkOwner[];
    onSaved: () => void;
}) {
    const [isAlone, setIsAlone] = useState(change.no_help_needed);

    return (
        <Form
            {...changeRoutes.update.form(production)}
            options={{ preserveScroll: true, preserveState: true }}
            transform={(data) => ({
                ...data,
                from_look_id: change.from.id,
                to_look_id: change.to.id,
                to_scene_id: change.to_scene_id,
                to_scene_part_id: change.to_scene_part_id,
                no_help_needed: isAlone,
            })}
            onSuccess={onSaved}
            className="grid gap-5"
        >
            {({ errors, processing }) => (
                <>
                    <Field
                        name="what"
                        label={t('changes.what')}
                        error={errors.what}
                    >
                        <Input
                            id="what"
                            name="what"
                            maxLength={255}
                            defaultValue={change.what ?? ''}
                        />
                    </Field>
                    <label className="flex min-h-11 items-center gap-3">
                        <input
                            type="checkbox"
                            checked={isAlone}
                            onChange={({ target }) =>
                                setIsAlone(target.checked)
                            }
                            className="size-5 accent-slate"
                        />
                        {t('changes.no_help')}
                    </label>
                    {!isAlone && (
                        <>
                            <Field
                                name="helper_member_id"
                                label={t('changes.helper')}
                                error={errors.helper_member_id}
                            >
                                <Select
                                    id="helper_member_id"
                                    name="helper_member_id"
                                    defaultValue={change.helper_member_id ?? ''}
                                >
                                    <option value="">{t('work.nobody')}</option>
                                    {members.map(({ id, display_name }) => (
                                        <option key={id} value={id}>
                                            {display_name}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                            <Field
                                name="helper_location"
                                label={t('changes.where')}
                                error={errors.helper_location}
                            >
                                <Input
                                    id="helper_location"
                                    name="helper_location"
                                    maxLength={255}
                                    defaultValue={change.helper_location ?? ''}
                                />
                            </Field>
                        </>
                    )}
                    <Button
                        disabled={processing}
                        className="justify-self-start"
                    >
                        {t('common.save')}
                    </Button>
                </>
            )}
        </Form>
    );
}

/** The limit, and where the times come from. */
function SettingsBar({
    production,
    settings,
    measuredOn,
    canEdit,
}: {
    production: string;
    settings: Settings;
    measuredOn: string | null;
    canEdit: boolean;
}) {
    const save = (key: keyof Settings, value: number | null) =>
        value === null
            ? toast.error(t('duration.invalid'))
            : router.patch(
                  changeRoutes.settings(production),
                  { [key]: value },
                  {
                      preserveScroll: true,
                      preserveState: true,
                      onError: (errors) =>
                          toast.error(Object.values(errors)[0]),
                  },
              );
    const fields = [
        {
            key: 'tight_change_seconds',
            label: t('changes.tight_under'),
            value: duration(settings.tight_change_seconds),
            parse: seconds,
        },
        {
            key: 'reading_wpm',
            label: t('changes.words_per_minute'),
            value: String(settings.reading_wpm),
            parse: (text: string) => Number(text) || null,
        },
        {
            key: 'direction_seconds',
            label: t('changes.direction_seconds'),
            value: String(settings.direction_seconds),
            parse: (text: string) => (/^\d+$/.test(text) ? Number(text) : null),
        },
    ] as const;

    return (
        <section
            aria-label={t('changes.times')}
            className="flex flex-wrap items-center gap-x-6 gap-y-3 rounded-lg border bg-surface p-4"
        >
            {fields.map(({ key, label, value, parse }) => (
                <div key={key} className="flex items-center gap-2">
                    <span aria-hidden={canEdit}>{label}</span>
                    {canEdit ? (
                        <div className="w-20">
                            <SavedInput
                                aria-label={label}
                                value={value}
                                onSave={(text) => save(key, parse(text))}
                            />
                        </div>
                    ) : (
                        <strong>{value}</strong>
                    )}
                </div>
            ))}
            <span className="text-muted">
                {measuredOn
                    ? t('changes.measured_on', { date: dayLabel(measuredOn) })
                    : t('changes.all_estimated')}
            </span>
        </section>
    );
}
