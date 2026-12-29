import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import Field from '@/components/field';
import HelperPicker from '@/components/helper-picker';
import { Input, Select, Textarea } from '@/components/ui/input';
import WorkFields from '@/components/work-fields';
import { t } from '@/lib/i18n';
import { spanLabel } from '@/lib/tasks';
import type {
    CustomRole,
    Department,
    HelperOption,
    TaskLayout,
    WorkCard,
    WorkOwner,
} from '@/types';

/**
 * A loose task. Whoever has no department to manage adds only what they do
 * themselves.
 */
export default function TaskFields({
    task,
    members,
    helperOptions,
    customRoles,
    errors,
}: {
    task?: WorkCard;
    members: WorkOwner[];
    /** None for whoever cannot choose. */
    helperOptions: HelperOption[];
    customRoles: CustomRole[];
    errors: Record<string, string>;
}) {
    const { props } = usePage<TaskLayout>();
    const { taskGroups, taskPeriods } = props;
    const { can, member } = props.currentProduction!;
    const own = can.manage.find((each) => member.departments.includes(each));
    const [department, setDepartment] = useState<Department | ''>(
        task ? (task.department ?? '') : (own ?? ''),
    );
    const [group, setGroup] = useState(task?.task_group_id ?? null);
    const [owner, setOwner] = useState(task?.owner_member_id ?? null);
    const isManager = department ? can.manage.includes(department) : can.plan;
    const seesCosts = department
        ? can.see_costs.includes(department)
        : can.plan || can.see_costs.length > 0;
    // What is not theirs to give away stays as it is.
    const canChoose =
        can.manage.length > 0 &&
        (!task || isManager || task.department === null);

    // The director puts it in any group; another only sees the one it is in.
    const groups = taskGroups.filter(
        ({ id }) => can.plan || id === task?.task_group_id,
    );

    return (
        <>
            <Field name="title" label={t('tasks.name')} error={errors.title}>
                <Input
                    id="title"
                    name="title"
                    maxLength={100}
                    defaultValue={task?.title}
                    required
                />
            </Field>
            {canChoose && (
                <Field
                    name="department"
                    label={t('tasks.place')}
                    error={errors.department}
                >
                    <input type="hidden" name="department" value={department} />
                    <input
                        type="hidden"
                        name="task_group_id"
                        value={group ?? ''}
                    />
                    <Select
                        id="department"
                        value={group ? `${group}` : department}
                        onChange={({ target }) => {
                            const chosen = Number(target.value) || null;
                            setGroup(chosen);
                            setDepartment(
                                chosen ? '' : (target.value as Department | ''),
                            );
                        }}
                    >
                        <option value="">{t('tasks.general')}</option>
                        {can.manage.map((each) => (
                            <option key={each} value={each}>
                                {t(`department.${each}`)}
                            </option>
                        ))}
                        {groups.map(({ id, name }) => (
                            <option key={id} value={id}>
                                {name}
                            </option>
                        ))}
                    </Select>
                </Field>
            )}
            {taskPeriods.length > 0 && (
                <Field
                    name="task_period_id"
                    label={t('tasks.period')}
                    error={errors.task_period_id}
                >
                    <Select
                        id="task_period_id"
                        name="task_period_id"
                        defaultValue={task?.task_period_id ?? ''}
                    >
                        <option value="">{t('tasks.no_period')}</option>
                        {taskPeriods.map((period) => (
                            <option key={period.id} value={period.id}>
                                {[period.name, spanLabel(period)]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </option>
                        ))}
                    </Select>
                </Field>
            )}
            <WorkFields
                kind="task"
                work={task}
                members={members}
                hasCosts={
                    seesCosts || task?.is_mine === true || (!task && !isManager)
                }
                hasOwner={task !== undefined || isManager}
                previousOwner={task?.previous?.member_id}
                onOwner={setOwner}
                errors={errors}
            />
            <Field
                name="instructions"
                label={t('tasks.instructions')}
                error={errors.instructions}
            >
                <Textarea
                    id="instructions"
                    name="instructions"
                    maxLength={2000}
                    defaultValue={task?.instructions ?? ''}
                />
            </Field>
            {isManager && helperOptions.length > 0 && (
                <HelperPicker
                    options={helperOptions}
                    customRoles={customRoles}
                    department={department || null}
                    owner={owner}
                    helpers={task?.helpers?.map(({ id }) => id) ?? []}
                    error={errors.helpers}
                />
            )}
        </>
    );
}
