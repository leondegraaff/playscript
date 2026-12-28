import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import { store } from '@/routes/productions/displays';
import type { ProductionSummary } from '@/types';

/** The same code as on the screen, before anything is shown there. */
export default function PairDisplay({
    code,
    valid,
    writable,
    current,
}: {
    code: string;
    valid: boolean;
    writable: ProductionSummary[];
    /** The production that was open last. */
    current: string | null;
}) {
    const [slug, setSlug] = useState(current ?? writable[0].slug);

    if (!valid) {
        return (
            <>
                <Head title={t('display.link')} />
                <InputError message={t('display.code_invalid')} />
                <TextLink href={home()}>{t('common.back')}</TextLink>
            </>
        );
    }

    return (
        <Form {...store.form(slug)} className="grid gap-4">
            {({ processing, errors }) => (
                <>
                    <Head title={t('display.link')} />
                    <input type="hidden" name="code" value={code} />
                    <p className="rounded-md border bg-paper py-5 text-center text-[38px] leading-none font-semibold tracking-[0.12em]">
                        {code}
                    </p>
                    <fieldset className="grid gap-2">
                        <legend className="sr-only">
                            {t('display.production')}
                        </legend>
                        {writable.map((production) => (
                            <label
                                key={production.slug}
                                className={cn(
                                    'flex min-h-11 cursor-pointer items-center gap-3 rounded-md border px-3 py-2 has-focus-visible:outline-2',
                                    production.slug === slug
                                        ? 'bg-slate font-semibold text-on-slate'
                                        : 'bg-ground hover:bg-soft',
                                )}
                            >
                                <input
                                    type="radio"
                                    className="sr-only"
                                    checked={production.slug === slug}
                                    onChange={() => setSlug(production.slug)}
                                />
                                <span className="min-w-0 break-words">
                                    {production.name}
                                    {production.title && (
                                        <span className="block text-small font-normal">
                                            {production.title}
                                        </span>
                                    )}
                                </span>
                            </label>
                        ))}
                    </fieldset>
                    <Button disabled={processing}>
                        {t('display.show_here')}
                    </Button>
                    <InputError message={errors.code} />
                </>
            )}
        </Form>
    );
}

PairDisplay.layout = { title: t('display.link') };
