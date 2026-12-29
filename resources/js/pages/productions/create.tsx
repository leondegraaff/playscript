import { Form, Head, usePage } from '@inertiajs/react';
import Field from '@/components/field';
import { LanguageOptions } from '@/components/language-select';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { store } from '@/routes/productions';

export default function CreateProduction({
    inventories,
}: {
    /** That this user knows; with only one there is nothing to choose. */
    inventories: { id: number; name: string }[];
}) {
    const { locale } = usePage().props;

    return (
        <>
            <Head title={t('productions.new')} />
            <PageHeader title={t('productions.new')} />

            <Form
                {...store.form()}
                className="grid max-w-xl gap-5 rounded-lg border bg-surface p-5"
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            name="name"
                            label={t('field.name')}
                            error={errors.name}
                        >
                            <Input id="name" name="name" required autoFocus />
                        </Field>
                        <Field
                            name="title"
                            label={t('field.title_optional')}
                            error={errors.title}
                        >
                            <Input id="title" name="title" />
                        </Field>
                        <Field
                            name="year"
                            label={t('field.year_optional')}
                            error={errors.year}
                        >
                            <Input id="year" name="year" inputMode="numeric" />
                        </Field>
                        <Field
                            name="language"
                            label={t('production.language')}
                            error={errors.language}
                        >
                            <Select
                                id="language"
                                name="language"
                                defaultValue={locale}
                            >
                                <LanguageOptions />
                            </Select>
                        </Field>
                        {inventories.length > 1 && (
                            <Field
                                name="inventory_id"
                                label={t('inventory.title')}
                                error={errors.inventory_id}
                            >
                                <Select id="inventory_id" name="inventory_id">
                                    <option value="">
                                        {t('inventory.none')}
                                    </option>
                                    {inventories.map(({ id, name }) => (
                                        <option key={id} value={id}>
                                            {name}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                        )}
                        <Button
                            disabled={processing}
                            className="justify-self-start"
                        >
                            {t('productions.create')}
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}
