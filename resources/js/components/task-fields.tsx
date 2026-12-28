import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import Field from '@/components/field';
import { Input, Select } from '@/components/ui/input';
import WorkFields from '@/components/work-fields';
import { t } from '@/lib/i18n';
import type { Department, WorkCard, WorkOwner } from '@/types';

/**
 * A loose task. Whoever has no department to manage adds only what they do
 * themselves.
 */
export default function TaskFields({
    task,
    members,
    errors,
}: {
    task?: WorkCard;
    members: WorkOwner[];
    errors: Record<string, string>;
}) {
    const { can, member } = usePage().props.currentProduction!;
    const own = can.manage.find((each) => member.departments.includes(each));
    const [department, setDepartment] = useState<Department | ''>(
        task ? (task.department ?? '') : (own ?? ''),
    );
    const isManager = department ? can.manage.includes(department) : can.plan;
    const seesCosts = department
        ? can.see_costs.includes(department)
        : can.plan || can.see_costs.length > 0;
    // What is not theirs to give away stays as it is.
    const canChoose =
        can.manage.length > 0 &&
        (!task || isManager || task.department === null);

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
                    label={t('tasks.department')}
                    error={errors.department}
                >
                    <Select
                        id="department"
                        name="department"
                        value={department}
                        onChange={({ target }) =>
                            setDepartment(target.value as Department | '')
                        }
                    >
                        <option value="">{t('tasks.general')}</option>
                        {can.manage.map((each) => (
                            <option key={each} value={each}>
                                {t(`department.${each}`)}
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
                errors={errors}
            />
        </>
    );
}
