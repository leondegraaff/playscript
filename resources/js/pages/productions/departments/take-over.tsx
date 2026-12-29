import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DepartmentsPage from '@/components/departments-page';
import Field from '@/components/field';
import TaskPicker from '@/components/task-picker';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import { placeLabel } from '@/lib/tasks';
import { create, store } from '@/routes/productions/tasks/take-over';
import type { Department } from '@/types';

type Row = {
    id: number;
    title: string;
    department: Department | null;
    task_group: string | null;
    period: string | null;
    old_date: string | null;
    new_date: string | null;
    previous_owner: string | null;
    is_known: boolean;
    is_remark: boolean;
};
/** Asked for as long as nobody knows it. */
type Day = { date: string | null; is_known: boolean };

type Props = {
    sources: { slug: string; name: string }[];
    source: string | null;
    from: Day;
    to: Day;
    rows: Row[];
};

export default function TakeOver(props: Props) {
    // Another production starts with its own ticks.
    return <Chooser key={props.source} {...props} />;
}

function Chooser({ sources, source, from, to, rows }: Props) {
    const { currentProduction: production, errors } = usePage().props;
    const [chosen, setChosen] = useState(() =>
        rows
            .filter(({ is_known, is_remark }) => !is_known && !is_remark)
            .map(({ id }) => id),
    );
    const [isSaving, setIsSaving] = useState(false);

    if (!production) {
        return null;
    }

    const { slug } = production;
    const days = { from: from.date, to: to.date };
    const look = (changed: Partial<Record<'source' | 'from' | 'to', string>>) =>
        router.get(
            create(slug),
            { source, ...days, ...changed },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    return (
        <DepartmentsPage title={t('tasks.take_over')}>
            <h2 className="font-serif text-xl font-semibold">
                {t('tasks.take_over')}
            </h2>
            {sources.length === 0 ? (
                <p className="text-muted">{t('tasks.take_over.none')}</p>
            ) : (
                <>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field
                            name="source"
                            label={t('tasks.take_over.source')}
                        >
                            <Select
                                id="source"
                                value={source ?? ''}
                                onChange={({ target }) =>
                                    // Its own premiere, not that of the other.
                                    look({ source: target.value, from: '' })
                                }
                            >
                                {sources.map((each) => (
                                    <option key={each.slug} value={each.slug}>
                                        {each.name}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <DayField
                            name="from"
                            label={t('tasks.take_over.old_premiere')}
                            day={from}
                            onPick={(date) => look({ from: date })}
                        />
                        <DayField
                            name="to"
                            label={t('tasks.take_over.new_premiere')}
                            day={to}
                            onPick={(date) => look({ to: date })}
                        />
                    </div>
                    {rows.length === 0 && (
                        <p className="text-muted">
                            {t('tasks.take_over.empty')}
                        </p>
                    )}
                    <TaskPicker
                        chosen={chosen}
                        onChange={setChosen}
                        rows={rows.map((row) => ({
                            key: row.id,
                            title: row.title,
                            place: placeLabel(row),
                            about: [
                                row.period,
                                row.previous_owner &&
                                    `${t('tasks.previous')} ${row.previous_owner}`,
                                row.is_known && t('tasks.take_over.known'),
                                row.is_remark && t('tasks.take_over.remark'),
                            ]
                                .filter(Boolean)
                                .join(' · '),
                            date: row.old_date && (
                                <>
                                    <span className="text-muted">
                                        {dayLabel(row.old_date)}
                                        {' → '}
                                    </span>
                                    {row.new_date
                                        ? dayLabel(row.new_date)
                                        : t('tasks.no_date')}
                                </>
                            ),
                        }))}
                    />
                    {rows.length > 0 && (
                        <Button
                            className="self-start"
                            disabled={chosen.length === 0 || isSaving}
                            onClick={() =>
                                router.post(
                                    store(slug),
                                    { source, ...days, tasks: chosen },
                                    {
                                        onStart: () => setIsSaving(true),
                                        onFinish: () => setIsSaving(false),
                                    },
                                )
                            }
                        >
                            {chosen.length === 1
                                ? t('tasks.add_one')
                                : t('tasks.add_many', { count: chosen.length })}
                        </Button>
                    )}
                    {Object.values(errors).map((error) => (
                        <p
                            key={error}
                            role="alert"
                            className="text-negative-fg"
                        >
                            {error}
                        </p>
                    ))}
                </>
            )}
        </DepartmentsPage>
    );
}

function DayField({
    name,
    label,
    day,
    onPick,
}: {
    name: string;
    label: string;
    day: Day;
    onPick: (date: string) => void;
}) {
    return day.is_known && day.date ? (
        <div className="grid content-start gap-2">
            <span className="font-semibold">{label}</span>
            <span className="flex min-h-11 items-center">
                {dayLabel(day.date)}
            </span>
        </div>
    ) : (
        <Field name={name} label={label}>
            {/* While typing, a year goes from 0002 to 2027. */}
            <Input
                id={name}
                type="date"
                defaultValue={day.date ?? ''}
                min="2000-01-01"
                onChange={({ target }) =>
                    (target.value === '' || target.validity.valid) &&
                    onPick(target.value)
                }
            />
        </Field>
    );
}
