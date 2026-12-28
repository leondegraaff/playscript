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
import type { DisplayIdeas, IdeaScene, LinkedDisplay } from '@/types';

/** How soon this phone knows what another one did. */
const POLL_MS = 3000;
/** And what there is to put in the spotlight. */
const BOARD_MS = 10_000;

/** The remote of the large screen, or the way to get one. */
export default function Displays({
    displays,
    board,
    scenes,
}: {
    /** The one that was linked last comes first. */
    displays: LinkedDisplay[];
    board: DisplayIdeas;
    scenes: IdeaScene[];
}) {
    const production = usePage().props.currentProduction;
    const [isLinking, setIsLinking] = useState(false);
    const [chosen, setChosen] = useState<number | null>(null);
    usePoll(POLL_MS, { only: ['displays'] });
    usePoll(BOARD_MS, { only: ['board', 'scenes'] });

    if (!production) {
        return null;
    }

    const { slug, closed_on: closed } = production;
    const display = displays.find(({ id }) => id === chosen) ?? displays[0];

    return (
        <>
            <Head title={t('display.title')} />
            {/* Without the tabs: they have the names of the views. */}
            <PageHeader
                title={t('display.title')}
                subtitle={production.title ?? production.name}
            />
            {displays.length > 1 && (
                <div
                    role="group"
                    aria-label={t('display.which')}
                    className="flex flex-wrap gap-2"
                >
                    {displays.map(({ id, code }) => (
                        <Button
                            key={id}
                            variant={id === display.id ? 'chosen' : 'outline'}
                            aria-pressed={id === display.id}
                            onClick={() => setChosen(id)}
                        >
                            {code}
                        </Button>
                    ))}
                </div>
            )}
            {display && (
                <Remote
                    key={display.id}
                    production={slug}
                    display={display}
                    canAdd={!closed}
                    board={board}
                    scenes={scenes}
                />
            )}
            {(!display || isLinking) && (
                <LinkForm
                    production={slug}
                    onLinked={() => {
                        setIsLinking(false);
                        setChosen(null);
                    }}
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
