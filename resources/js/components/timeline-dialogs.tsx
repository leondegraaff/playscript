import { useState } from 'react';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import GroupPicker from '@/components/group-picker';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { departments } from '@/lib/members';
import { eventKinds } from '@/lib/planning';
import { store, update } from '@/routes/productions/planning/periods';
import {
    store as storeMilestone,
    update as updateMilestone,
} from '@/routes/productions/planning/milestones';
import type { Milestone, ProgressSource, TimelinePeriod } from '@/types';

const sources: ProgressSource[] = [
    'none',
    'scenes_written',
    'dates_planned',
    'department_work',
    'manual',
];

type Props = {
    production: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export function PeriodDialog({
    production,
    period,
    open,
    onOpenChange,
}: Props & { period?: TimelinePeriod }) {
    const [source, setSource] = useState<ProgressSource>(
        period?.progress_source ?? 'none',
    );

    return (
        <FormDialog
            title={t(period ? 'timeline.edit_period' : 'timeline.add_period')}
            form={
                period
                    ? update.form({ production, timelinePeriod: period.id })
                    : store.form(production)
            }
            open={open}
            onOpenChange={onOpenChange}
            fields={(errors) => (
                <>
                    <Field
                        name="name"
                        label={t('timeline.name')}
                        error={errors.name}
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={period?.name}
                            maxLength={255}
                            required
                        />
                    </Field>
                    <Field
                        name="subtitle"
                        label={t('timeline.subtitle')}
                        error={errors.subtitle}
                    >
                        <Input
                            id="subtitle"
                            name="subtitle"
                            defaultValue={period?.subtitle ?? ''}
                            maxLength={255}
                        />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            name="start_date"
                            label={t('timeline.start')}
                            error={errors.start_date}
                        >
                            <Input
                                id="start_date"
                                name="start_date"
                                type="date"
                                defaultValue={period?.start_date}
                                required
                            />
                        </Field>
                        <Field
                            name="end_date"
                            label={t('timeline.end')}
                            error={errors.end_date}
                        >
                            <Input
                                id="end_date"
                                name="end_date"
                                type="date"
                                defaultValue={period?.end_date}
                                required
                            />
                        </Field>
                    </div>
                    <Field
                        name="progress_source"
                        label={t('timeline.progress')}
                        error={errors.progress_source}
                    >
                        <Select
                            id="progress_source"
                            name="progress_source"
                            value={source}
                            onChange={({ target }) =>
                                setSource(target.value as ProgressSource)
                            }
                        >
                            {sources.map((each) => (
                                <option key={each} value={each}>
                                    {t(`timeline.source.${each}`)}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    {source === 'department_work' && (
                        <Field
                            name="department"
                            label={t('tasks.department')}
                            error={errors.department}
                        >
                            <Select
                                id="department"
                                name="department"
                                defaultValue={period?.department ?? undefined}
                            >
                                {departments.map((department) => (
                                    <option key={department} value={department}>
                                        {t(`department.${department}`)}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                    )}
                    {source === 'manual' && (
                        <div className="grid grid-cols-3 gap-4">
                            <Field
                                name="manual_done"
                                label={t('timeline.done')}
                                error={errors.manual_done}
                            >
                                <Input
                                    id="manual_done"
                                    name="manual_done"
                                    type="number"
                                    min={0}
                                    defaultValue={period?.manual_done ?? 0}
                                    required
                                />
                            </Field>
                            <Field
                                name="manual_total"
                                label={t('timeline.total')}
                                error={errors.manual_total}
                            >
                                <Input
                                    id="manual_total"
                                    name="manual_total"
                                    type="number"
                                    min={1}
                                    defaultValue={period?.manual_total ?? ''}
                                    required
                                />
                            </Field>
                            <Field
                                name="manual_unit"
                                label={t('timeline.unit')}
                                error={errors.manual_unit}
                            >
                                <Input
                                    id="manual_unit"
                                    name="manual_unit"
                                    defaultValue={period?.manual_unit ?? ''}
                                    maxLength={40}
                                />
                            </Field>
                        </div>
                    )}
                    <GroupPicker
                        name="event_kinds[]"
                        label={t('timeline.events')}
                        options={eventKinds.map((kind) => ({
                            key: kind,
                            label: t(`event_kind.${kind}`),
                        }))}
                        selected={period?.event_kinds ?? []}
                        error={errors.event_kinds}
                    />
                </>
            )}
        />
    );
}

export function MilestoneDialog({
    production,
    milestone,
    open,
    onOpenChange,
    onRemove,
}: Props & {
    milestone?: Milestone;
    onRemove: (milestone: Milestone) => void;
}) {
    return (
        <FormDialog
            title={t(
                milestone
                    ? 'timeline.edit_milestone'
                    : 'timeline.add_milestone',
            )}
            form={
                milestone
                    ? updateMilestone.form({
                          production,
                          milestone: milestone.id,
                      })
                    : storeMilestone.form(production)
            }
            open={open}
            onOpenChange={onOpenChange}
            fields={(errors) => (
                <>
                    <Field
                        name="name"
                        label={t('timeline.name')}
                        error={errors.name}
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={milestone?.name}
                            maxLength={255}
                            required
                        />
                    </Field>
                    <Field
                        name="date"
                        label={t('timeline.date')}
                        error={errors.date}
                    >
                        <Input
                            id="date"
                            name="date"
                            type="date"
                            defaultValue={milestone?.date}
                            required
                        />
                    </Field>
                    {milestone && (
                        <Button
                            type="button"
                            variant="ghost"
                            className="justify-self-start"
                            onClick={() => onRemove(milestone)}
                        >
                            {t('common.remove')}
                        </Button>
                    )}
                </>
            )}
        />
    );
}
