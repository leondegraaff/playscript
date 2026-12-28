import TaskFields from '@/components/task-fields';
import WorkDetail from '@/components/work-detail';
import * as taskRoutes from '@/routes/productions/tasks';
import type { WorkCard, WorkOwner } from '@/types';

/** The panel of a loose task. */
export default function TaskDetail({
    production,
    task,
    members,
    onClose,
}: {
    production: string;
    task: WorkCard;
    members: WorkOwner[];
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
                <TaskFields task={task} members={members} errors={errors} />
            )}
            onRemove={taskRoutes.destroy(place)}
            onClose={onClose}
        />
    );
}
