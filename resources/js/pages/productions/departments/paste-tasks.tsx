import { router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import DepartmentsPage from '@/components/departments-page';
import Field from '@/components/field';
import TaskPicker from '@/components/task-picker';
import { Button } from '@/components/ui/button';
import { Input, Select, Textarea } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { addDays, dayLabel, today } from '@/lib/planning';
import type { Column, ColumnKind, Sheet } from '@/lib/task-paste';
import {
    choose,
    columnKinds,
    keyOf,
    MOST_ROWS,
    readSheet,
    readTasks,
} from '@/lib/task-paste';
import { placeLabel } from '@/lib/tasks';
import { store } from '@/routes/productions/tasks/paste';
import type { TaskPeriod, WorkOwner } from '@/types';

type NewPeriod = { name: string; start_date: string; end_date: string };

export default function PasteTasks({
    members,
    taskPeriods,
    titles,
    premiere,
}: {
    members: WorkOwner[];
    taskPeriods: TaskPeriod[];
    titles: string[];
    premiere: string | null;
}) {
    const { currentProduction: production, errors } = usePage().props;
    const [text, setText] = useState('');
    const [sheet, setSheet] = useState<Sheet>({ columns: [], rows: [] });
    /** What was changed about the periods, by the name in the sheet. */
    const [changed, setChanged] = useState<Record<string, Partial<NewPeriod>>>(
        {},
    );
    /** Everything is on, but for what is here already. */
    const [ticks, setTicks] = useState<Record<number, boolean>>({});
    const [isSaving, setIsSaving] = useState(false);
    const tasks = useMemo(
        () => readTasks(sheet, members, premiere ?? addDays(today(), 240)),
        [sheet, members, premiere],
    );

    if (!production) {
        return null;
    }

    const here = new Set(titles.map(keyOf));
    const known = new Set(taskPeriods.map(({ name }) => keyOf(name)));
    const chosen = tasks.filter(
        ({ key, title }) => ticks[key] ?? !here.has(keyOf(title)),
    );
    const periods = [
        ...new Map(
            tasks.flatMap(({ period }) =>
                period && !known.has(keyOf(period))
                    ? [[keyOf(period), period] as const]
                    : [],
            ),
        ),
    ].map(([key, name]) => ({
        key,
        name,
        start_date: '',
        end_date: '',
        ...changed[key],
    }));
    const nameOf = (period: string | null) =>
        period &&
        (periods.find(({ key }) => key === keyOf(period))?.name ?? period);
    const isTooMany = chosen.length > MOST_ROWS;

    return (
        <DepartmentsPage title={t('tasks.paste')}>
            <h2 className="font-serif text-xl font-semibold">
                {t('tasks.paste')}
            </h2>
            <Field name="cells" label={t('tasks.paste.cells')}>
                <Textarea
                    id="cells"
                    rows={6}
                    value={text}
                    wrap="off"
                    spellCheck={false}
                    onChange={({ target }) => {
                        setText(target.value);
                        setSheet(readSheet(target.value));
                        setTicks({});
                    }}
                />
            </Field>
            {sheet.columns.length > 0 && (
                <section aria-labelledby="columns" className="grid gap-3">
                    <h2
                        id="columns"
                        className="font-serif text-lg font-semibold"
                    >
                        {t('tasks.paste.columns')}
                    </h2>
                    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {sheet.columns.map((column) => (
                            <ColumnChoice
                                key={column.index}
                                column={column}
                                onChoose={(kind) => {
                                    setSheet({
                                        ...sheet,
                                        columns: choose(
                                            sheet.columns,
                                            column.index,
                                            kind,
                                        ),
                                    });
                                    setTicks({});
                                }}
                            />
                        ))}
                    </ul>
                    {!sheet.columns.some(({ kind }) => kind === 'title') && (
                        <p role="alert" className="text-negative-fg">
                            {t('tasks.paste.no_title')}
                        </p>
                    )}
                </section>
            )}
            {periods.length > 0 && (
                <section aria-labelledby="periods" className="grid gap-3">
                    <h2
                        id="periods"
                        className="font-serif text-lg font-semibold"
                    >
                        {t('tasks.paste.new_periods')}
                    </h2>
                    {periods.map((period) => (
                        <div
                            key={period.key}
                            className="grid gap-2 sm:grid-cols-[1fr_auto_auto]"
                        >
                            {(
                                [
                                    ['name', t('field.name')],
                                    ['start_date', t('timeline.start')],
                                    ['end_date', t('timeline.end')],
                                ] as const
                            ).map(([field, label]) => {
                                const id = `${period.key}-${field}`;

                                return (
                                    <div key={field} className="grid gap-1">
                                        <Label htmlFor={id}>{label}</Label>
                                        <Input
                                            id={id}
                                            type={
                                                field === 'name'
                                                    ? 'text'
                                                    : 'date'
                                            }
                                            maxLength={
                                                field === 'name'
                                                    ? 50
                                                    : undefined
                                            }
                                            value={period[field]}
                                            onChange={({ target }) =>
                                                setChanged({
                                                    ...changed,
                                                    [period.key]: {
                                                        ...changed[period.key],
                                                        [field]: target.value,
                                                    },
                                                })
                                            }
                                        />
                                    </div>
                                );
                            })}
                        </div>
                    ))}
                </section>
            )}
            <TaskPicker
                chosen={chosen.map(({ key }) => key)}
                onChange={(keys) =>
                    setTicks(
                        Object.fromEntries(
                            tasks.map(({ key }) => [key, keys.includes(key)]),
                        ),
                    )
                }
                rows={tasks.map((task) => ({
                    key: task.key,
                    title: task.title,
                    place: placeLabel({
                        department: task.department,
                        task_group: task.group,
                    }),
                    about: [
                        nameOf(task.period),
                        task.owner &&
                            (task.owner_member_id
                                ? task.owner
                                : `${t('tasks.previous')} ${task.owner}`),
                        here.has(keyOf(task.title)) &&
                            t('tasks.take_over.known'),
                    ]
                        .filter(Boolean)
                        .join(' · '),
                    date: task.unread ? (
                        <span className="text-negative-fg">
                            {t('tasks.paste.unread', { text: task.unread })}
                        </span>
                    ) : (
                        task.due_date &&
                        `${dayLabel(task.due_date)} ${task.due_date.slice(0, 4)}`
                    ),
                }))}
            />
            {isTooMany && (
                <p role="alert" className="text-negative-fg">
                    {t('tasks.paste.too_many', { count: MOST_ROWS })}
                </p>
            )}
            {[...new Set(Object.values(errors))].map((error) => (
                <p key={error} role="alert" className="text-negative-fg">
                    {error}
                </p>
            ))}
            {tasks.length > 0 && (
                <Button
                    className="self-start"
                    disabled={chosen.length === 0 || isTooMany || isSaving}
                    onClick={() =>
                        router.post(
                            store(production.slug),
                            {
                                tasks: chosen.map((task) => ({
                                    title: task.title,
                                    department: task.department,
                                    group: task.group,
                                    period: nameOf(task.period),
                                    due_date: task.due_date,
                                    owner_member_id: task.owner_member_id,
                                    previous_owner: task.owner_member_id
                                        ? null
                                        : task.owner,
                                    instructions: task.instructions,
                                    previous_note: task.previous_note,
                                })),
                                periods: periods.map(
                                    ({ name, start_date, end_date }) => ({
                                        name,
                                        start_date,
                                        end_date,
                                    }),
                                ),
                            },
                            {
                                preserveScroll: true,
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
        </DepartmentsPage>
    );
}

function ColumnChoice({
    column: { index, header, sample, kind },
    onChoose,
}: {
    column: Column;
    onChoose: (kind: ColumnKind) => void;
}) {
    const id = `column-${index}`;

    return (
        <li className="grid min-w-0 content-start gap-1">
            <Label htmlFor={id} className="break-words">
                {header || t('tasks.paste.column', { number: index + 1 })}
            </Label>
            <Select
                id={id}
                value={kind}
                onChange={({ target }) => onChoose(target.value as ColumnKind)}
            >
                {columnKinds.map((each) => (
                    <option key={each} value={each}>
                        {t(`tasks.paste.kind.${each}`)}
                    </option>
                ))}
            </Select>
            <span className="truncate text-caption text-muted">{sample}</span>
        </li>
    );
}
