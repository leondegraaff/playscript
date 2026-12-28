import { Plus, X } from 'lucide-react';
import type { ReactNode } from 'react';
import Field from '@/components/field';
import GroupPicker from '@/components/group-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import type { EventFormData } from '@/lib/event-form';
import { t } from '@/lib/i18n';
import { departments } from '@/lib/members';
import type { BuildDayWork, Department, GroupOption } from '@/types';

type Props = {
    data: EventFormData;
    errors: Partial<Record<string, string>>;
    groups: GroupOption[];
    /** A head plans for one department only. */
    department: Department | null;
    onChange: (data: Partial<EventFormData>) => void;
};

const groupsOf = (keys: string[]) =>
    keys.map((key) => ({ key, call_time: null, note: null }));

function Shared({
    data,
    errors,
    department,
    onChange,
    children,
}: Omit<Props, 'groups'> & { children: ReactNode }) {
    return (
        <div className="grid gap-4 md:grid-cols-2">
            <Field
                name="title"
                label={t('event.title_optional')}
                error={errors.title}
            >
                <Input
                    id="title"
                    value={data.title}
                    maxLength={255}
                    onChange={({ target }) => onChange({ title: target.value })}
                />
            </Field>
            {!department && (
                <Field
                    name="department"
                    label={t('event.department')}
                    error={errors.department}
                >
                    <Select
                        id="department"
                        value={data.department}
                        required
                        onChange={({ target }) =>
                            onChange({ department: target.value as Department })
                        }
                    >
                        {departments.map((each) => (
                            <option key={each} value={each}>
                                {t(`department.${each}`)}
                            </option>
                        ))}
                    </Select>
                </Field>
            )}
            {children}
        </div>
    );
}

type BuildDayTask = EventFormData['tasks'][number];

const workTypes = [
    ['set_element', 'set.elements'],
    ['prop', 'props.title'],
    ['task', 'tasks.loose'],
] as const;

export function BuildDayFields({
    work,
    ...props
}: Props & { work: BuildDayWork[] }) {
    const { data, errors, groups, onChange } = props;
    const { tasks } = data;
    const change = (index: number, value: Partial<BuildDayTask>) =>
        onChange({
            tasks: tasks.map((task, at) =>
                at === index ? { ...task, ...value } : task,
            ),
        });

    return (
        <>
            <Shared {...props}>
                <Field
                    name="helpers_needed"
                    label={t('event.helpers_needed')}
                    error={errors.helpers_needed}
                >
                    <Input
                        id="helpers_needed"
                        type="number"
                        min={1}
                        max={500}
                        value={data.helpers_needed}
                        onChange={({ target }) =>
                            onChange({ helpers_needed: target.value })
                        }
                    />
                </Field>
                <Field
                    name="signup_deadline"
                    label={t('event.signup_deadline')}
                    error={errors.signup_deadline}
                >
                    <Input
                        id="signup_deadline"
                        type="date"
                        max={data.date || undefined}
                        value={data.signup_deadline}
                        onChange={({ target }) =>
                            onChange({ signup_deadline: target.value })
                        }
                    />
                </Field>
            </Shared>
            <GroupPicker
                label={t('event.who_may_sign_up')}
                options={groups}
                selected={data.groups.map(({ key }) => key)}
                error={errors.groups}
                onChange={(keys) => onChange({ groups: groupsOf(keys) })}
            />
            <fieldset className="grid gap-2">
                <legend className="mb-2 font-semibold">
                    {t('signup.tasks')}
                </legend>
                <ul className="grid gap-2">
                    {tasks.map((task, index) => (
                        <li key={index}>
                            <div className="flex flex-wrap gap-2 sm:flex-nowrap">
                                <Input
                                    aria-label={`${t('event.task')} ${index + 1}`}
                                    value={task.title}
                                    maxLength={255}
                                    required
                                    onChange={({ target }) =>
                                        change(index, { title: target.value })
                                    }
                                />
                                {work.length > 0 && (
                                    <Select
                                        aria-label={t('event.task_about', {
                                            number: index + 1,
                                        })}
                                        className="min-w-0 flex-1 sm:max-w-56"
                                        value={task.work ?? ''}
                                        onChange={({ target }) =>
                                            change(index, {
                                                work: target.value || null,
                                                title:
                                                    task.title ||
                                                    (work.find(
                                                        ({ key }) =>
                                                            key ===
                                                            target.value,
                                                    )?.label ??
                                                        ''),
                                            })
                                        }
                                    >
                                        <option value="">
                                            {t('event.task_loose')}
                                        </option>
                                        {workTypes.map(([type, label]) => {
                                            const options = work.filter(
                                                (each) => each.type === type,
                                            );

                                            return options.length > 0 ? (
                                                <optgroup
                                                    key={type}
                                                    label={t(label)}
                                                >
                                                    {options.map((option) => (
                                                        <option
                                                            key={option.key}
                                                            value={option.key}
                                                        >
                                                            {option.label}
                                                        </option>
                                                    ))}
                                                </optgroup>
                                            ) : null;
                                        })}
                                    </Select>
                                )}
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label={t('event.remove_task', {
                                        number: index + 1,
                                    })}
                                    onClick={() =>
                                        onChange({
                                            tasks: tasks.filter(
                                                (_, at) => at !== index,
                                            ),
                                        })
                                    }
                                >
                                    <X aria-hidden="true" />
                                </Button>
                            </div>
                            <InputError
                                message={errors[`tasks.${index}.title`]}
                            />
                        </li>
                    ))}
                </ul>
                <Button
                    type="button"
                    variant="outline"
                    className="justify-self-start"
                    onClick={() =>
                        onChange({
                            tasks: [...tasks, { title: '', work: null }],
                        })
                    }
                >
                    <Plus aria-hidden="true" />
                    {t('event.add_task')}
                </Button>
            </fieldset>
        </>
    );
}

export function FittingFields(props: Props) {
    const { data, errors, groups, onChange } = props;

    return (
        <>
            <Shared {...props}>
                <Field
                    name="slot_minutes"
                    label={t('event.slot_minutes')}
                    error={errors.slot_minutes}
                >
                    <Input
                        id="slot_minutes"
                        type="number"
                        min={5}
                        max={240}
                        required
                        value={data.slot_minutes}
                        onChange={({ target }) =>
                            onChange({ slot_minutes: target.value })
                        }
                    />
                </Field>
                <Field
                    name="bring_along"
                    label={t('event.bring_along')}
                    error={errors.bring_along}
                >
                    <Input
                        id="bring_along"
                        maxLength={255}
                        value={data.bring_along}
                        onChange={({ target }) =>
                            onChange({ bring_along: target.value })
                        }
                    />
                </Field>
            </Shared>
            <GroupPicker
                label={t('event.for_whom')}
                options={groups}
                selected={data.groups.map(({ key }) => key)}
                error={errors.groups}
                onChange={(keys) => onChange({ groups: groupsOf(keys) })}
            />
            <div
                role="group"
                aria-label={t('event.assignment')}
                className="grid gap-2"
            >
                <p className="font-semibold">{t('event.assignment')}</p>
                <div className="flex flex-wrap gap-2">
                    {(['self', 'director'] as const).map((each) => (
                        <Button
                            key={each}
                            type="button"
                            variant={
                                data.slot_assignment === each
                                    ? 'chosen'
                                    : 'outline'
                            }
                            aria-pressed={data.slot_assignment === each}
                            onClick={() => onChange({ slot_assignment: each })}
                        >
                            {t(`event.assignment_${each}`)}
                        </Button>
                    ))}
                </div>
            </div>
        </>
    );
}
