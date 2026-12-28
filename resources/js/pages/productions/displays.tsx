import { Form, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Field from '@/components/field';
import ScriptPage from '@/components/script-page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { planVisit } from '@/lib/visits';
import { show as screen } from '@/routes/display';
import { destroy, here, store } from '@/routes/productions/displays';
import type { LinkedDisplay } from '@/types';

/** The remote of the large screen, or the way to get one. */
export default function Displays({ displays }: { displays: LinkedDisplay[] }) {
    const production = usePage().props.currentProduction;
    const [isLinking, setIsLinking] = useState(false);

    if (!production) {
        return null;
    }

    const { slug } = production;
    const [display] = displays;

    return (
        <ScriptPage
            title={t('display.title')}
            subtitle={t('display.title')}
            actions={
                display &&
                !isLinking && (
                    <Button
                        variant="outline"
                        onClick={() => setIsLinking(true)}
                    >
                        {t('display.another')}
                    </Button>
                )
            }
        >
            {(!display || isLinking) && (
                <LinkForm
                    production={slug}
                    onLinked={() => setIsLinking(false)}
                />
            )}
            {display && (
                <section className="flex max-w-md flex-col gap-3">
                    <p>
                        <strong className="font-semibold">
                            {display.code}
                        </strong>{' '}
                        <span className="text-muted">
                            {t('display.linked', {
                                name: display.linked_by,
                                time: display.linked_at,
                            })}
                        </span>
                    </p>
                    <Button
                        variant="outline"
                        onClick={() =>
                            router.delete(
                                destroy({
                                    production: slug,
                                    display: display.id,
                                }),
                                planVisit,
                            )
                        }
                    >
                        {t('display.stop')}
                    </Button>
                </section>
            )}
        </ScriptPage>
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
