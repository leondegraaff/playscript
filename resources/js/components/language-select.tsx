import { router, usePage } from '@inertiajs/react';
import { Select } from '@/components/ui/input';
import { languages, t } from '@/lib/i18n';
import { update } from '@/routes/language';

/** What it changes only comes with a new page, and the server sees to that. */
export default function LanguageSelect({ className }: { className?: string }) {
    const { locale } = usePage().props;

    return (
        <Select
            aria-label={t('settings.language')}
            className={className}
            value={locale}
            onChange={({ target }) =>
                router.patch(
                    update(),
                    { language: target.value },
                    { preserveScroll: true },
                )
            }
        >
            <LanguageOptions />
        </Select>
    );
}

export const LanguageOptions = () =>
    Object.entries(languages).map(([value, name]) => (
        <option key={value} value={value} lang={value}>
            {name}
        </option>
    ));
