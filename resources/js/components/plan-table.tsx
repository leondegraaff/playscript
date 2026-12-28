import { t } from '@/lib/i18n';
import { charactersIn } from '@/lib/scene-plan';
import { cn } from '@/lib/utils';
import type { PlanCharacter, PlanScene } from '@/types';

const nameClass =
    'sticky left-0 min-w-32 bg-surface py-2.5 pr-2 pl-4 text-left font-semibold break-words';

/** Who is in which scene: closed by the text, open by the plan. */
export default function PlanTable({
    scenes,
    characters,
}: {
    scenes: PlanScene[];
    characters: PlanCharacter[];
}) {
    return (
        <div className="flex min-w-0 flex-col gap-3">
            <div
                role="region"
                aria-label={t('scene_plan.per_scene')}
                tabIndex={0}
                className="overflow-x-auto rounded-lg border bg-surface"
            >
                <table className="w-full text-center">
                    <thead>
                        <tr>
                            <td className={nameClass} />
                            {scenes.map(({ id, number, title }) => (
                                <th
                                    key={id}
                                    scope="col"
                                    className="min-w-24 px-2 py-2.5 align-bottom text-small leading-snug font-normal"
                                >
                                    <span className="block text-caption text-muted">
                                        {number ?? t('scene_status.planned')}
                                    </span>
                                    {title}
                                </th>
                            ))}
                            <th
                                scope="col"
                                className="px-4 py-2.5 align-bottom text-small font-normal"
                            >
                                {t('scene_plan.scenes')}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {characters.map(({ id, name }) => {
                            const own = scenes.filter((scene) =>
                                charactersIn(scene).includes(id),
                            );

                            return (
                                <tr key={id} className="border-t-1 border-soft">
                                    <th scope="row" className={nameClass}>
                                        {name}
                                    </th>
                                    {scenes.map((scene) => (
                                        <td key={scene.id} className="px-2">
                                            {own.includes(scene) && (
                                                <Dot
                                                    isInText={
                                                        scene.in_text !== null
                                                    }
                                                />
                                            )}
                                        </td>
                                    ))}
                                    <td className="px-4 font-semibold">
                                        {own.length}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
            <p aria-hidden="true" className="flex gap-5 text-small">
                {[true, false].map((isInText) => (
                    <span
                        key={String(isInText)}
                        className="flex items-center gap-2"
                    >
                        <Dot isInText={isInText} />
                        {t(
                            isInText
                                ? 'scene_plan.in_text'
                                : 'scene_status.planned',
                        )}
                    </span>
                ))}
            </p>
        </div>
    );
}

export function Dot({
    isInText,
    className,
}: {
    isInText: boolean;
    className?: string;
}) {
    return (
        <span
            role="img"
            aria-label={t(
                isInText ? 'scene_plan.in_text' : 'scene_status.planned',
            )}
            className={cn(
                'inline-block size-3.5 rounded-pill border-2 border-ink align-middle',
                isInText && 'bg-ink',
                className,
            )}
        />
    );
}
