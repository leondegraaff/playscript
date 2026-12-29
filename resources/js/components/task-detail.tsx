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
            {task.previous && (
                <section className="rounded-md border px-4 py-3">
                    <h3 className="text-muted">{t('tasks.previous')}</h3>
                    {task.previous.owner && (
                        <p className="font-semibold break-words">
                            {task.previous.owner}
                        </p>
                    )}
                    {task.previous.note && (
                        <p className="break-words whitespace-pre-wrap">
                            {task.previous.note}
                        </p>
                    )}
                </section>
            )}
            {!task.can_edit && task.instructions && (
                <section>
                    <h3 className="text-muted">{t('tasks.instructions')}</h3>
                    <p className="break-words whitespace-pre-wrap">
                        {task.instructions}
                    </p>
                </section>
            )}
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
