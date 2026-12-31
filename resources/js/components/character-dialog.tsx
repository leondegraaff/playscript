import type { ReactNode } from 'react';
import CharacterFields from '@/components/character-fields';
import FormDialog from '@/components/form-dialog';
import { t } from '@/lib/i18n';
import { store, update } from '@/routes/productions/characters';
import type { Character } from '@/types';

/** Opens from its trigger, or is open until it is closed. */
export default function CharacterDialog({
    production,
    character,
    trigger,
    onClose,
}: {
    production: string;
    character?: Pick<Character, 'id' | 'name' | 'aliases' | 'kind'>;
    trigger?: ReactNode;
    onClose?: () => void;
}) {
    return (
        <FormDialog
            open={onClose ? true : undefined}
            onOpenChange={onClose}
            title={t(character ? 'characters.edit' : 'characters.add')}
            submitLabel={t(character ? 'common.save' : 'common.add')}
            trigger={trigger}
            form={
                character
                    ? update.form({ production, character: character.id })
                    : store.form(production)
            }
            fields={(errors) => (
                <CharacterFields character={character} errors={errors} />
            )}
        />
    );
}
