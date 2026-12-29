import type nl from '../../../lang/nl/ui.json';

export type TranslationKey = keyof typeof nl;

/** What there is to choose from, each in its own words. As App\Enums\Language. */
export const languages = {
    nl: 'Nederlands',
    // Beta until someone who plays in that language has read it.
    en: 'English (beta)',
    de: 'Deutsch (Beta)',
    fr: 'Français (bêta)',
    es: 'Español (beta)',
    it: 'Italiano (beta)',
} as const;
export type Language = keyof typeof languages;

declare global {
    /** From resources/js/lang/, which the page loads before the rest. */
    var interfaceTexts: {
        language: Language;
        texts: Record<TranslationKey, string>;
    };
}

/** For dates, numbers and voices. */
export const regions: Record<Language, string> = {
    nl: 'nl-NL',
    en: 'en-GB',
    de: 'de-DE',
    fr: 'fr-FR',
    es: 'es-ES',
    it: 'it-IT',
};

const { language, texts } = globalThis.interfaceTexts;

/** Of the reader; the script can be in another one. */
export const region = regions[language];

/**
 * Interface text from lang/<language>/ui.json. `:name` is replaced by its value.
 */
export function t(
    key: TranslationKey,
    replacements: Record<string, string | number> = {},
): string {
    return texts[key].replace(/:([a-z_]+)/g, (placeholder, name: string) =>
        name in replacements ? String(replacements[name]) : placeholder,
    );
}

/** '2,5' or '2.5', as in a field. */
export const decimal = (value: number | string) =>
    language === 'en' ? String(value) : String(value).replace('.', ',');

/** Halfway a sentence. A German noun keeps its capital. */
export const inText = (text: string) =>
    language === 'de' ? text : text.charAt(0).toLowerCase() + text.slice(1);
