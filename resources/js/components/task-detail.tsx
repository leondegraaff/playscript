import TaskFields from '@/components/task-fields';
import WorkDetail, { Fact, Facts } from '@/components/work-detail';
import { t } from '@/lib/i18n';
import * as taskRoutes from '@/routes/productions/tasks';
import type { CustomRole, HelperOption, WorkCard, WorkOwner } from '@/types';

/** The panel of a loose task. */
export default function TaskDetail({
    production,
    task,
    members,
    helperOptions,
    customRoles,
    onClose,
}: {
    production: string;
    task: WorkCard;
    members: WorkOwner[];
    helperOptions: HelperOption[];
    customRoles: CustomRole[];
    onClose: () => void;
}) {
    const place = { production, task: task.id };

    return (
        <WorkDetail
            kind="task"
            name={task.title}
            work={task}
            form={taskRoutes.update.form(place)}
            fields={(errors) => (
                <TaskFields
                    task={task}
                    members={members}
                    helperOptions={helperOptions}
                    customRoles={customRoles}
                    errors={errors}
                />
            )}
            onRemove={taskRoutes.destroy(place)}
            onClose={onClose}
        >
            {!task.can_manage && task.helpers && task.helpers.length > 0 && (
                <Facts>
                    <Fact label={t('tasks.helpers')}>
                        {task.helpers
                            .map(({ display_name }) => display_name)
                            .join(', ')}
                    </Fact>
                </Facts>
            )}
        </WorkDetail>
    );
}
