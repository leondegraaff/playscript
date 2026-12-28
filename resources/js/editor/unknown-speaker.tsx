import Menu from './menu';
import type { Speaker } from './speakers';
import { suggestSpeaker } from './speakers';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

/** Asks who an unknown speaker is, right under the line. */
export default function UnknownSpeaker({
    name,
    speakers,
    disabled,
    onAssign,
    onPlain,
    focusText,
}: {
    name: string;
    speakers: Speaker[];
    disabled: boolean;
    /** Null makes a new character. */
    onAssign: (characterId: number | null) => void;
    onPlain: () => void;
    focusText: () => void;
}) {
    const guess = suggestSpeaker(name, speakers);
    const others = speakers.filter(({ id }) => id !== guess?.id);

    return (
        <section
            aria-label={t('editor.unknown_speaker', { name })}
            className="mb-3 ml-21 grid max-w-110 gap-2 rounded-md border-2 border-green-bright bg-surface p-3 text-ui md:ml-25"
        >
            <p className="font-semibold">
                {t('editor.unknown_speaker', { name })}
            </p>
            <div className="flex flex-wrap gap-2">
                {guess && (
                    <Button
                        disabled={disabled}
                        onClick={() => onAssign(guess.id)}
                    >
                        {t('editor.alias_of', { name: guess.name })}
                    </Button>
                )}
                {others.length > 0 && (
                    <Menu
                        trigger={`${t('editor.alias_of_other')} ▾`}
                        label={t('editor.alias_of_other')}
                        className="min-h-11 rounded-md border bg-surface px-4 font-medium hover:bg-soft"
                        disabled={disabled}
                        items={others.map((speaker) => ({
                            key: speaker.id,
                            label: speaker.name,
                            toText: true,
                            onSelect: () => onAssign(speaker.id),
                        }))}
                        focusText={focusText}
                    />
                )}
                <Button
                    variant="outline"
                    disabled={disabled}
                    onClick={() => onAssign(null)}
                >
                    {t('editor.new_character')}
                </Button>
                <Button variant="outline" disabled={disabled} onClick={onPlain}>
                    {t('editor.plain_text')}
                </Button>
            </div>
        </section>
    );
}
