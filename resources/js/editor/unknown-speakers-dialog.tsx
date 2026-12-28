import { useState } from 'react';
import type { Speaker } from './speakers';
import type {
    ChoiceRequest,
    SpeakerChoice,
    UnknownName,
} from './unknown-speakers';
import { likelyAlias, toRequest } from './unknown-speakers';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';

/** Every unknown speaker of the production in one list. */
export default function UnknownSpeakersDialog({
    names,
    speakers,
    isBusy,
    onSave,
    onClose,
}: {
    /** Null while the list is closed. */
    names: UnknownName[] | null;
    speakers: Speaker[];
    isBusy: boolean;
    onSave: (choices: ChoiceRequest[]) => void;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={names !== null}
            onOpenChange={(isOpen) => !isOpen && !isBusy && onClose()}
        >
            <DialogContent
                aria-describedby={undefined}
                className="flex max-h-[calc(100dvh-2rem)] flex-col sm:max-w-xl"
            >
                <DialogTitle>{t('speakers.title')}</DialogTitle>
                {names?.length === 0 && (
                    <p className="text-muted">{t('speakers.none')}</p>
                )}
                {names && names.length > 0 && (
                    <List
                        names={names}
                        speakers={speakers}
                        isBusy={isBusy}
                        onSave={onSave}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}

function List({
    names,
    speakers,
    isBusy,
    onSave,
}: {
    names: UnknownName[];
    speakers: Speaker[];
    isBusy: boolean;
    onSave: (choices: ChoiceRequest[]) => void;
}) {
    const [choices, setChoices] = useState(
        () =>
            new Map<string, SpeakerChoice>(
                // Who may be an alias is left for the writer to decide.
                names.map((name) => [
                    name.name,
                    likelyAlias(name, names, speakers) ? 'later' : 'new',
                ]),
            ),
    );
    const requests = toRequest(names, choices);
    const rows = names.map((each) => {
        const likely = likelyAlias(each, names, speakers);
        const options: [SpeakerChoice, string][] = [
            ...speakers.map(({ id, name }): [SpeakerChoice, string] => [
                `character:${id}`,
                name,
            ]),
            ...names
                .filter(
                    ({ name }) =>
                        name !== each.name &&
                        (choices.get(name) === 'new' ||
                            choices.get(each.name) === `name:${name}`),
                )
                .map(({ name }): [SpeakerChoice, string] => [
                    `name:${name}`,
                    name,
                ]),
        ];

        // The likely one on top.
        return {
            ...each,
            options: options.sort(
                ([a], [b]) => Number(b === likely) - Number(a === likely),
            ),
        };
    });

    return (
        <>
            <ul className="-mx-1 grid min-h-0 gap-2 overflow-y-auto px-1 py-1">
                {rows.map(({ name, count, options }) => (
                    <li
                        key={name}
                        className="grid items-center gap-x-4 gap-y-1 sm:grid-cols-2"
                    >
                        <span className="min-w-0 break-words">
                            <strong>{name}</strong>{' '}
                            <span className="text-small text-muted">
                                {count === 1
                                    ? t('speakers.lines_one')
                                    : t('speakers.lines_many', { count })}
                            </span>
                        </span>
                        <Select
                            aria-label={name}
                            value={choices.get(name)}
                            onChange={({ target }) =>
                                setChoices(
                                    new Map(choices).set(
                                        name,
                                        target.value as SpeakerChoice,
                                    ),
                                )
                            }
                        >
                            <option value="new">
                                {t('editor.new_character')}
                            </option>
                            <option value="plain">
                                {t('editor.plain_text')}
                            </option>
                            <option value="later">{t('speakers.later')}</option>
                            <optgroup label={t('editor.alias_of_other')}>
                                {options.map(([value, name]) => (
                                    <option key={value} value={value}>
                                        {t('editor.alias_of', { name })}
                                    </option>
                                ))}
                            </optgroup>
                        </Select>
                    </li>
                ))}
            </ul>
            <Button
                disabled={isBusy || requests.length === 0}
                onClick={() => onSave(requests)}
                className="self-start justify-self-start"
            >
                {t('speakers.assign')}
            </Button>
        </>
    );
}
