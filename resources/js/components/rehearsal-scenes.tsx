import { X } from 'lucide-react';
import InputError from '@/components/input-error';
import Pill from '@/components/pill';
import SceneSuggestions from '@/components/scene-suggestions';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import type { EventFormData } from '@/lib/event-form';
import { t } from '@/lib/i18n';
import { nextStart, pickKey, readinessLabel } from '@/lib/rehearsal';
import type { Evening, SceneOption, ScenePick } from '@/types';

/** The scenes of a rehearsal, each with its time and whether it is complete. */
export default function RehearsalScenes({
    data,
    errors,
    options,
    evening,
    onChange,
}: {
    data: EventFormData;
    errors: Partial<Record<string, string>>;
    options: SceneOption[];
    evening: Evening | null;
    onChange: (data: Partial<EventFormData>) => void;
}) {
    const { scenes, start_time, end_time } = data;
    const add = (sceneId: number) =>
        onChange({
            scenes: [
                ...scenes,
                {
                    scene_id: sceneId,
                    scene_part_id: null,
                    generation_id: null,
                    start_time: nextStart(scenes, start_time, end_time),
                },
            ],
        });
    const change = (index: number, value: Partial<ScenePick>) =>
        onChange({
            scenes: scenes.map((pick, each) =>
                each === index ? { ...pick, ...value } : pick,
            ),
        });

    return (
        <div className="grid min-w-0 gap-4">
            <fieldset className="grid min-w-0 gap-2">
                <legend className="mb-2 font-bold">{t('event.scenes')}</legend>
                <ul className="divide-y-1 divide-soft">
                    {scenes.map((pick, index) => {
                        const scene = options.find(
                            ({ id }) => id === pick.scene_id,
                        );
                        const readiness = evening?.scenes[pickKey(pick)];

                        return (
                            scene && (
                                <li
                                    key={`${index}.${scene.id}`}
                                    className="flex flex-wrap items-center gap-x-3 gap-y-2 py-2"
                                >
                                    <Input
                                        type="time"
                                        aria-label={`${t('event.scene_label', { number: scene.number })}: ${t('event.from')}`}
                                        className="w-32"
                                        value={pick.start_time}
                                        required
                                        onChange={({ target }) =>
                                            change(index, {
                                                start_time: target.value,
                                            })
                                        }
                                    />
                                    <span className="min-w-40 flex-1 font-semibold">
                                        {`${t('event.scene_label', { number: scene.number })} · ${scene.title}`}
                                    </span>
                                    {scene.parts.length > 0 && (
                                        <Select
                                            aria-label={t('event.part')}
                                            className="w-auto max-w-48"
                                            value={pick.scene_part_id ?? ''}
                                            onChange={({ target }) =>
                                                change(index, {
                                                    scene_part_id:
                                                        Number(target.value) ||
                                                        null,
                                                })
                                            }
                                        >
                                            <option value="">
                                                {t('event.whole_scene')}
                                            </option>
                                            {scene.parts.map(
                                                ({ id, title }) => (
                                                    <option key={id} value={id}>
                                                        {title}
                                                    </option>
                                                ),
                                            )}
                                        </Select>
                                    )}
                                    {scene.generations.length > 1 && (
                                        <Select
                                            aria-label={t('event.generation')}
                                            className="w-auto"
                                            value={pick.generation_id ?? ''}
                                            onChange={({ target }) =>
                                                change(index, {
                                                    generation_id:
                                                        Number(target.value) ||
                                                        null,
                                                })
                                            }
                                        >
                                            <option value="">
                                                {t('event.all_generations')}
                                            </option>
                                            {scene.generations.map(
                                                ({ id, letter }) => (
                                                    <option key={id} value={id}>
                                                        {`${t('event.generation')} ${letter}`}
                                                    </option>
                                                ),
                                            )}
                                        </Select>
                                    )}
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('event.remove_scene', {
                                            number: scene.number,
                                        })}
                                        onClick={() =>
                                            onChange({
                                                scenes: scenes.filter(
                                                    (_, each) => each !== index,
                                                ),
                                            })
                                        }
                                    >
                                        <X aria-hidden="true" />
                                    </Button>
                                    {readiness && (
                                        <p className="flex w-full flex-wrap items-center gap-2 text-small text-muted">
                                            {t('event.players', {
                                                count: readiness.available,
                                                total: readiness.total,
                                            })}
                                            <Pill
                                                tone={
                                                    readiness.total === 0
                                                        ? 'quiet'
                                                        : readiness.missing
                                                                .length === 0
                                                          ? 'positive'
                                                          : 'negative'
                                                }
                                            >
                                                {readinessLabel(readiness)}
                                            </Pill>
                                        </p>
                                    )}
                                    <InputError
                                        message={
                                            errors[
                                                `scenes.${index}.start_time`
                                            ] ??
                                            errors[`scenes.${index}.scene_id`]
                                        }
                                    />
                                </li>
                            )
                        );
                    })}
                </ul>
                <Select
                    aria-label={t('event.add_scene')}
                    className="w-auto max-w-full justify-self-start"
                    value=""
                    onChange={({ target }) => add(Number(target.value))}
                >
                    <option value="" disabled>
                        {t('event.add_scene')}
                    </option>
                    {options.map(({ id, number, title }) => (
                        <option key={id} value={id}>
                            {`${number} · ${title}`}
                        </option>
                    ))}
                </Select>
                <InputError message={errors.scenes} />
            </fieldset>
            <SceneSuggestions
                suggestions={(evening?.suggestions ?? []).filter(
                    ({ scene_id }) =>
                        !scenes.some((pick) => pick.scene_id === scene_id),
                )}
                onAdd={add}
            />
        </div>
    );
}
