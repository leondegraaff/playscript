import { router } from '@inertiajs/react';
import { Monitor, Moon, Sun } from 'lucide-react';
import type { Appearance } from '@/hooks/use-appearance';
import { applyAppearance, useAppearance } from '@/hooks/use-appearance';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { update } from '@/routes/appearance';

const options = [
    { value: 'light', icon: Sun, label: t('settings.light') },
    { value: 'dark', icon: Moon, label: t('settings.dark') },
    { value: 'system', icon: Monitor, label: t('settings.system') },
] as const;

export default function AppearancePicker() {
    const current = useAppearance();

    const choose = (appearance: Appearance) => {
        const previous = current;

        applyAppearance(appearance);
        router.patch(
            update(),
            { appearance },
            {
                preserveScroll: true,
                preserveState: true,
                onError: () => applyAppearance(previous),
            },
        );
    };

    return (
        <fieldset className="flex flex-wrap gap-2">
            <legend className="sr-only">{t('settings.appearance')}</legend>
            {options.map(({ value, icon: Icon, label }) => (
                <label
                    key={value}
                    className={cn(
                        'flex min-h-11 cursor-pointer items-center gap-2 rounded-md border px-4 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink',
                        current === value
                            ? 'border-slate bg-slate font-semibold text-on-slate'
                            : 'hover:bg-soft',
                    )}
                >
                    <input
                        type="radio"
                        name="appearance"
                        value={value}
                        checked={current === value}
                        onChange={() => choose(value)}
                        className="sr-only"
                    />
                    <Icon className="size-4" aria-hidden="true" />
                    {label}
                </label>
            ))}
        </fieldset>
    );
}
