import { Form, Head } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import Field from '@/components/field';
import StatusMessage from '@/components/status-message';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { login } from '@/routes';

/** Asks for an address to mail a link to: to log in, or for a new password. */
export default function EmailLinkForm({
    title,
    status,
    form,
}: {
    title: string;
    status?: string;
    form: Pick<ComponentProps<typeof Form>, 'action' | 'method'>;
}) {
    return (
        <>
            <Head title={title} />
            <StatusMessage message={status} />
            <Form {...form} className="grid gap-5">
                {({ processing, errors }) => (
                    <>
                        <Field
                            name="email"
                            label={t('field.email')}
                            error={errors.email}
                        >
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                required
                                autoFocus
                                autoComplete="username"
                            />
                        </Field>
                        <Button disabled={processing}>
                            {t('auth.send_link')}
                        </Button>
                        <TextLink
                            href={login()}
                            className="justify-self-center"
                        >
                            {t('auth.back_to_login')}
                        </TextLink>
                    </>
                )}
            </Form>
        </>
    );
}
