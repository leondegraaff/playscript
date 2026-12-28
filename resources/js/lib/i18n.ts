import nl from '../../../lang/nl/ui.json';

export type TranslationKey = keyof typeof nl;

/**
 * Interface text from lang/nl/ui.json. `:name` is replaced by its value.
 */
export function t(
    key: TranslationKey,
    replacements: Record<string, string | number> = {},
): string {
    return nl[key].replace(/:([a-z_]+)/g, (placeholder, name: string) =>
        name in replacements ? String(replacements[name]) : placeholder,
    );
}
