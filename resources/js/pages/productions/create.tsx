import { Form, Head } from '@inertiajs/react';
import Field from '@/components/field';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { store } from '@/routes/productions';

export default function CreateProduction() {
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
