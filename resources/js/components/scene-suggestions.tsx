import { t } from '@/lib/i18n';
import { suggestionLabel } from '@/lib/rehearsal';
import type { SceneSuggestion } from '@/types';

/** Scenes that go well with the chosen ones; a click adds one. */
export default function SceneSuggestions({
    suggestions,
    onAdd,
}: {
    suggestions: SceneSuggestion[];
    onAdd: (sceneId: number) => void;
}) {
    if (suggestions.length === 0) {
        return null;
    }

    return (
        <section className="grid gap-2">
            <h3 className="font-bold">{t('event.fits_too')}</h3>
            <ul className="flex flex-wrap gap-2">
                {suggestions.map((suggestion) => (
                    <li key={suggestion.scene_id}>
                        <button
                            type="button"
                            className="min-h-11 rounded-md border bg-surface px-3 py-2 text-left hover:bg-ground"
                            onClick={() => onAdd(suggestion.scene_id)}
                        >
                            <span className="block font-semibold">
                                {`${t('event.scene_label', { number: suggestion.number })} · ${suggestion.title}`}
                            </span>
                            <span className="block text-small text-muted">
                                {suggestionLabel(suggestion)}
                            </span>
                        </button>
                    </li>
                ))}
            </ul>
        </section>
    );
}
