import DurationInput from '@/components/duration-input';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import { Input, Select } from '@/components/ui/input';
import type { TranslationKey } from '@/lib/i18n';
import { t } from '@/lib/i18n';
import { nextSceneNumber, sceneStatuses } from '@/lib/scenes';
import * as musicRoutes from '@/routes/productions/music';
import * as partRoutes from '@/routes/productions/parts';
import * as sceneRoutes from '@/routes/productions/scenes';
import type {
    Generation,
    MusicItem,
    RunningOrderRow,
    Scene,
    ScenePart,
} from '@/types';

/** What to add or edit. `after` is the row to place something new behind. */
export type OrderDialogState =
    | { kind: 'scene'; scene?: Scene; after?: number }
    | { kind: 'music'; music?: MusicItem; after?: number }
    | { kind: 'part'; sceneId: number; part?: ScenePart };

export default function RunningOrderDialog({
    production,
    order,
    generations,
    state,
    onClose,
}: {
    production: string;
    order: RunningOrderRow[];
    generations: Generation[];
    state: OrderDialogState | null;
    onClose: () => void;
}) {
    if (!state) {
        return null;
    }

    const { title, form } = describe(state, production);
    const isNew = title.startsWith('order.add');

    return (
        <FormDialog
            open
            onOpenChange={onClose}
            title={t(title)}
            submitLabel={t(isNew ? 'common.add' : 'common.save')}
            form={form}
            fields={(errors) =>
                state.kind === 'scene' ? (
                    <SceneFields
                        scene={state.scene}
                        after={state.after}
                        number={nextSceneNumber(order)}
                        generations={generations}
                        errors={errors}
                    />
                ) : (
                    <>
                        <Field
                            name="title"
                            label={t('scene.title')}
                            error={errors.title}
                        >
                            <Input
                                id="title"
                                name="title"
                                defaultValue={
                                    state.kind === 'part'
                                        ? state.part?.title
                                        : state.music?.title
                                }
                                required
                            />
                        </Field>
                        {state.kind === 'music' &&
                            !state.music?.has_recording && (
                                <Field
                                    name="duration_seconds"
                                    label={t('order.duration')}
                                    error={errors.duration_seconds}
                                >
                                    <DurationInput
                                        name="duration_seconds"
                                        value={state.music?.seconds}
                                    />
                                </Field>
                            )}
                        {state.kind === 'music' && state.after && (
                            <input
                                type="hidden"
                                name="after"
                                value={state.after}
                            />
                        )}
                    </>
                )
            }
        />
    );
}

function describe(state: OrderDialogState, production: string) {
    const as = (
        title: TranslationKey,
        form: { action: string; method: 'post' },
    ) => ({
        title,
        form,
    });

    switch (state.kind) {
        case 'scene':
            return state.scene
                ? as(
                      'order.edit_scene',
                      sceneRoutes.update.form({
                          production,
                          scene: state.scene.id,
                      }),
                  )
                : as('order.add_scene', sceneRoutes.store.form(production));
        case 'music':
            return state.music
                ? as(
                      'order.edit_music',
                      musicRoutes.update.form({
                          production,
                          musicItem: state.music.id,
                      }),
                  )
                : as('order.add_music', musicRoutes.store.form(production));
        case 'part':
            return state.part
                ? as(
                      'order.edit_part',
                      partRoutes.update.form({
                          production,
                          scene: state.sceneId,
                          part: state.part.id,
                      }),
                  )
                : as(
                      'order.add_part',
                      partRoutes.store.form({
                          production,
                          scene: state.sceneId,
                      }),
                  );
    }
}

function SceneFields({
    scene,
    after,
    number,
    generations,
    errors,
}: {
    scene?: Scene;
    after?: number;
    number: string;
    generations: Generation[];
    errors: Record<string, string>;
}) {
    return (
        <>
            <div className="grid grid-cols-[6rem_1fr] gap-3">
                <Field
                    name="number"
                    label={t('scene.number')}
                    error={errors.number}
                >
                    <Input
                        id="number"
                        name="number"
                        maxLength={10}
                        defaultValue={scene?.number ?? number}
                        required
                    />
                </Field>
                <Field
                    name="title"
                    label={t('scene.title')}
                    error={errors.title}
                >
                    <Input
                        id="title"
                        name="title"
                        defaultValue={scene?.title}
                        required
                    />
                </Field>
            </div>
            <Field
                name="setting"
                label={t('scene.setting')}
                error={errors.setting}
            >
                <Input
                    id="setting"
                    name="setting"
                    defaultValue={scene?.setting ?? ''}
                />
            </Field>
            {generations.length > 0 && (
                <fieldset>
                    <legend className="font-medium">
                        {t('scene.generations')}
                    </legend>
                    <div className="flex flex-wrap gap-x-6">
                        {generations.map(({ id, letter }) => (
                            <label
                                key={id}
                                className="flex min-h-11 items-center gap-2"
                            >
                                <input
                                    type="checkbox"
                                    name="generations[]"
                                    value={id}
                                    defaultChecked={scene?.generations.some(
                                        (generation) => generation.id === id,
                                    )}
                                    className="size-5 accent-slate"
                                />
                                {letter}
                            </label>
                        ))}
                    </div>
                </fieldset>
            )}
            <Field
                name="status"
                label={t('scene.status')}
                error={errors.status}
            >
                <Select
                    id="status"
                    name="status"
                    defaultValue={scene?.status ?? 'sketch'}
                >
                    {sceneStatuses.map((status) => (
                        <option key={status} value={status}>
                            {t(`scene_status.${status}`)}
                        </option>
                    ))}
                </Select>
            </Field>
            {after && <input type="hidden" name="after" value={after} />}
        </>
    );
}
