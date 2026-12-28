import { Form, Head, router, usePage, usePoll } from '@inertiajs/react';
import { useState } from 'react';
import Remote from '@/components/display/remote';
import Field from '@/components/field';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { planVisit } from '@/lib/visits';
import { show as screen } from '@/routes/display';
import { here, store } from '@/routes/productions/displays';
import type { LinkedDisplay } from '@/types';

/** How soon this phone knows what another one did. */
const POLL_MS = 3000;

/** The remote of the large screen, or the way to get one. */
export default function Displays({ displays }: { displays: LinkedDisplay[] }) {
    const production = usePage().props.currentProduction;
    const [isLinking, setIsLinking] = useState(false);
    usePoll(POLL_MS, { only: ['displays'] });

    if (!production) {
        return null;
    }

    const { slug, closed_on: closed } = production;
    const [display] = displays;

    return (
        <>
            <Head title={t('display.title')} />
            {/* Without the tabs: they have the names of the views. */}
            <PageHeader
                title={t('display.title')}
                subtitle={production.title ?? production.name}
            />
            {display && (
                <Remote
                    key={display.id}
                    production={slug}
                    display={display}
                    canAdd={!closed}
                />
            )}
            {(!display || isLinking) && (
                <LinkForm
                    production={slug}
                    onLinked={() => setIsLinking(false)}
                />
            )}
            {display && !isLinking && (
                <Button
                    variant="ghost"
                    className="self-start"
                    onClick={() => setIsLinking(true)}
                >
                    {t('display.another')}
                </Button>
            )}
        </>
    );
}

/** With the code on the screen, or without one in a window of this browser. */
function LinkForm({
    production,
    onLinked,
}: {
    production: string;
    onLinked: () => void;
}) {
    const openHere = () => {
        // Now, because later the browser takes it for an advertisement.
        const opened = window.open('about:blank', '_blank');

        router.post(
            here(production),
            {},
            {
                ...planVisit,
                onSuccess: () => {
                    (opened ?? window).location.href = screen.url();
                    onLinked();
                },
                onError: () => opened?.close(),
                onNetworkError: () => opened?.close(),
                onHttpException: () => opened?.close(),
            },
        );
    };

    return (
        <Form
            {...store.form(production)}
            onSuccess={onLinked}
            className="flex max-w-md flex-col gap-4"
        >
            {({ processing, errors }) => (
                <>
                    <Field
                        name="code"
                        label={t('display.code')}
                        error={errors.code}
                    >
                        <Input
                            id="code"
                            name="code"
                            required
                            autoComplete="off"
                            autoCapitalize="characters"
                            spellCheck={false}
                            maxLength={8}
                            className="text-title font-semibold tracking-[0.12em] uppercase"
                        />
                    </Field>
                    <Button disabled={processing}>{t('display.link')}</Button>
                    <Button type="button" variant="outline" onClick={openHere}>
                        {t('display.open_here')}
                    </Button>
                </>
            )}
        </Form>
    );
}
