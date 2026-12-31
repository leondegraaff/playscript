import Field from '@/components/field';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import type { Character, CharacterKind } from '@/types';

export const characterKinds: CharacterKind[] = ['lead', 'supporting', 'group'];

export default function CharacterFields({
    character,
    errors,
}: {
    character?: Pick<Character, 'name' | 'aliases' | 'kind'>;
    errors: Record<string, string>;
}) {
    return (
        <>
            <Field name="name" label={t('field.name')} error={errors.name}>
                <Input
                    id="name"
                    name="name"
                    defaultValue={character?.name}
                    required
                />
            </Field>
            <Field
                name="aliases"
                label={t('characters.aliases')}
                error={errors.aliases}
            >
                <Input
                    id="aliases"
                    name="aliases"
                    defaultValue={character?.aliases.join(', ')}
                />
            </Field>
            <Field name="kind" label={t('characters.kind')} error={errors.kind}>
                <Select
                    id="kind"
                    name="kind"
                    defaultValue={character?.kind ?? 'supporting'}
                >
                    {characterKinds.map((kind) => (
                        <option key={kind} value={kind}>
                            {t(`character_kind.${kind}`)}
                        </option>
                    ))}
                </Select>
            </Field>
        </>
    );
}
