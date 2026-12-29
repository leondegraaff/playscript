import { Form, Head, router, usePage } from '@inertiajs/react';
import { toast } from 'sonner';
import Field from '@/components/field';
import PageHeader from '@/components/page-header';
import Panel from '@/components/panel';
import Tick from '@/components/tick';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { store, update } from '@/routes/productions/inventory';

export default function StartInventory({
    inventories,
    productions,
}: {
    /** That this user knows already. */
    inventories: { id: number; name: string }[];
    /** The own ones without an inventory. */
    productions: { id: number; slug: string; name: string }[];
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const others = productions.filter(({ slug }) => slug !== production.slug);

    return (
        <>
            <Head title={t('inventory.title')} />
            <PageHeader
                title={t('inventory.title')}
                subtitle={production.name}
            />
            <div className="flex w-full max-w-xl flex-col gap-4">
                {inventories.length > 0 && (
                    <Panel title={t('inventory.existing')}>
                        <ul className="flex flex-col gap-2">
                            {inventories.map(({ id, name }) => (
                                <li
                                    key={id}
                                    className="flex items-center justify-between gap-3"
                                >
                                    <span className="min-w-0 break-words">
                                        {name}
                                    </span>
                                    <Button
                                        variant="outline"
                                        aria-label={`${t('inventory.link')}: ${name}`}
                                        onClick={() =>
                                            router.put(
                                                update(production.slug),
                                                { inventory_id: id },
                                                {
                                                    onError: (errors) =>
                                                        toast.error(
                                                            Object.values(
                                                                errors,
                                                            )[0],
                                                        ),
                                                },
                                            )
                                        }
                                    >
                                        {t('inventory.link')}
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                )}
                <Panel title={t('inventory.start')}>
                    <Form
                        {...store.form(production.slug)}
                        className="grid gap-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <Field
                                    name="name"
                                    label={t('field.name')}
                                    error={errors.name}
                                >
                                    <Input
                                        id="name"
                                        name="name"
                                        maxLength={100}
                                        required
                                    />
                                </Field>
                                {others.length > 0 && (
                                    <fieldset>
                                        <legend className="font-semibold">
                                            {t('inventory.also_for')}
                                        </legend>
                                        {others.map(({ id, name }) => (
                                            <Tick
                                                key={id}
                                                name="productions[]"
                                                value={String(id)}
                                                label={name}
                                            />
                                        ))}
                                    </fieldset>
                                )}
                                <Button
                                    disabled={processing}
                                    className="justify-self-start"
                                >
                                    {t('inventory.start')}
                                </Button>
                            </>
                        )}
                    </Form>
                </Panel>
            </div>
        </>
    );
}
