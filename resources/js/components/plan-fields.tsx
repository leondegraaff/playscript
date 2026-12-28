import Field from '@/components/field';
import { Input, Textarea } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import type { PlanScene } from '@/types';

/** What the writers fill in about a scene before there is any text. */
export default function PlanFields({
    scene,
    errors,
}: {
    scene?: PlanScene;
    errors: Record<string, string>;
}) {
    return (
        <>
            <Field
                name="title"
                label={t('plan.working_title')}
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
                label={t('plan.setting')}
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
                label={t('plan.summary')}
                error={errors.summary}
            >
                <Textarea
                    id="summary"
                    name="summary"
                    maxLength={280}
                    defaultValue={scene?.summary ?? ''}
                />
            </Field>
        </>
    );
}
