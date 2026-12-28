import { useEffect, useMemo } from 'react';
import { Dot } from '@/components/plan-table';
import { inPages } from '@/lib/display';
import { t } from '@/lib/i18n';
import { charactersIn } from '@/lib/scene-plan';
import type { DisplayPlan } from '@/types';

const SCENES = 9;
const CHARACTERS = 10;

/**
 * Who is in which scene. First everybody in the first scenes, then everybody
 * in the ones after that.
 */
export default function CastPages({
    content: { rows, characters },
    page,
    onPages,
}: {
    content: DisplayPlan;
    page: number;
    onPages: (count: number) => void;
}) {
    const all = useMemo(() => rows.flatMap(({ scene }) => scene ?? []), [rows]);
    const pages = useMemo(
        () =>
            inPages(all, SCENES).flatMap((scenes) =>
                inPages(characters, CHARACTERS).map((people) => ({
                    scenes,
                    people,
                })),
            ),
        [all, characters],
    );
    const count = pages.length;

    useEffect(() => onPages(count), [count, onPages]);

    const { scenes, people } = pages[Math.min(page, count - 1)];

    return (
        <>
            <div className="overflow-hidden rounded-[12px] border-3 bg-surface">
                <table className="w-full table-fixed text-center">
                    <colgroup>
                        <col className="w-[270px]" />
                        {/* As wide on the last page as on the others. */}
                        {Array.from({ length: SCENES }, (_, index) => (
                            <col key={index} />
                        ))}
                        <col className="w-[120px]" />
                    </colgroup>
                    <thead>
                        <tr className="h-[132px] text-[24px] leading-[1.2]">
                            <td />
                            {Array.from({ length: SCENES }, (_, index) => {
                                const scene = scenes[index];

                                return scene ? (
                                    <th
                                        key={scene.id}
                                        scope="col"
                                        className="px-2 pb-3 align-bottom font-normal"
                                    >
                                        <span className="block truncate text-muted">
                                            {scene.number ??
                                                t('scene_status.planned')}
                                        </span>
                                        <span className="line-clamp-3 break-words hyphens-auto">
                                            {scene.title}
                                        </span>
                                    </th>
                                ) : (
                                    <td key={`empty-${index}`} />
                                );
                            })}
                            <th
                                scope="col"
                                className="px-2 pb-3 align-bottom font-normal"
                            >
                                {t('scene_plan.scenes')}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {people.map(({ id, name }) => (
                            <tr
                                key={id}
                                className="h-[68px] border-t-2 border-soft"
                            >
                                <th
                                    scope="row"
                                    className="truncate pr-3 pl-7 text-left text-[32px] font-semibold"
                                >
                                    {name}
                                </th>
                                {Array.from({ length: SCENES }, (_, index) => {
                                    const scene = scenes[index];

                                    return (
                                        <td key={index}>
                                            {scene &&
                                                charactersIn(scene).includes(
                                                    id,
                                                ) && (
                                                    <Dot
                                                        isInText={
                                                            scene.in_text !==
                                                            null
                                                        }
                                                        className="size-7 border-4"
                                                    />
                                                )}
                                        </td>
                                    );
                                })}
                                <td className="font-semibold">
                                    {
                                        all.filter((scene) =>
                                            charactersIn(scene).includes(id),
                                        ).length
                                    }
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <p
                aria-hidden="true"
                className="-mt-3 flex h-8 items-center gap-10 text-[24px]"
            >
                {[true, false].map((isInText) => (
                    <span
                        key={String(isInText)}
                        className="flex items-center gap-3"
                    >
                        <Dot isInText={isInText} className="size-6 border-4" />
                        {t(
                            isInText
                                ? 'scene_plan.in_text'
                                : 'scene_status.planned',
                        )}
                    </span>
                ))}
            </p>
        </>
    );
}
