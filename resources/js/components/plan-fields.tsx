import Field from '@/components/field';
import { Input, Textarea } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { SUMMARY_LENGTH } from '@/lib/scene-plan';
import type { PlanCharacter, PlanScene } from '@/types';

/** What the writers fill in about a scene before there is any text. */
export default function PlanFields({
    scene,
    summary = scene?.summary,
    characters,
    errors,
}: {
    scene?: PlanScene;
    /** To start from. */
    summary?: string | null;
    characters: PlanCharacter[];
    errors: Record<string, string>;
}) {
    return (
        <>
            <Field
                name="title"
                label={t('scene_plan.working_title')}
                error={errors.title}
            >
                <Input
                    id="title"
                    name="title"
                    maxLength={255}
                    defaultValue={scene?.title}
                    required
                />
            </Field>
            <Field
                name="setting"
                label={t('scene_plan.setting')}
                error={errors.setting}
            >
                <Input
                    id="setting"
                    name="setting"
                    maxLength={255}
                    defaultValue={scene?.setting ?? ''}
                />
            </Field>
            <Field
                name="summary"
                label={t('scene_plan.summary')}
                error={errors.summary}
            >
                <Textarea
                    id="summary"
                    name="summary"
                    maxLength={SUMMARY_LENGTH}
                    defaultValue={summary?.slice(0, SUMMARY_LENGTH) ?? ''}
                />
            </Field>
            <Field
                name="planned_minutes"
                label={t('scene_plan.minutes')}
                error={errors.planned_minutes}
            >
                <Input
                    id="planned_minutes"
                    name="planned_minutes"
                    type="number"
                    min={1}
                    max={240}
                    defaultValue={scene?.planned_minutes ?? ''}
                    className="max-w-28"
                />
            </Field>
            {characters.length > 0 && (
                <fieldset>
                    <legend className="font-medium">
                        {t('characters.title')}
                    </legend>
                    {/* Without this, choosing nobody looks like no change. */}
                    <input type="hidden" name="characters[]" value="" />
                    <div className="mt-1 grid grid-cols-2 gap-x-4">
                        {characters.map(({ id, name }) => (
                            <label
                                key={id}
                                className="flex min-h-11 min-w-0 items-center gap-2"
                            >
                                <input
                                    type="checkbox"
                                    name="characters[]"
                                    value={id}
                                    defaultChecked={scene?.planned.includes(id)}
                                    className="size-5 shrink-0 accent-slate"
                                />
                                <span className="min-w-0 break-words">
                                    {name}
                                </span>
                            </label>
                        ))}
                    </div>
                </fieldset>
            )}
        </>
    );
}
