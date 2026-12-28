import { Form, Head, usePage } from '@inertiajs/react';
import DeleteUser from '@/components/delete-user';
import Field from '@/components/field';
import Panel from '@/components/panel';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { update } from '@/routes/profile';

export default function Profile() {
    const { user } = usePage().props.auth;

    return (
        <>
            <Head title={t('settings.profile')} />
            <Panel title={t('settings.profile')}>
                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field
                                name="name"
                                label={t('field.name')}
                                error={errors.name}
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={user?.name}
                                    required
                                    autoComplete="name"
                                />
                            </Field>
                            <Field
                                name="email"
                                label={t('field.email')}
                                error={errors.email}
                            >
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={user?.email}
                                    required
                                    autoComplete="username"
                                />
                            </Field>
                            <Button
                                disabled={processing}
                                className="justify-self-start"
                            >
                                {t('common.save')}
                            </Button>
                        </>
                    )}
                </Form>
            </Panel>
            <DeleteUser />
        </>
    );
}
