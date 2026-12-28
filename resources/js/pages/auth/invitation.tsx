import { Form, Head, setLayoutProps, usePage } from '@inertiajs/react';
import Field from '@/components/field';
import NewPasswordFields from '@/components/new-password-fields';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { login } from '@/routes';
import { accept } from '@/routes/invitations';

export default function Invitation({
    token,
    production,
    displayName,
    passwordRules,
}: {
    token: string;
    production: string;
    displayName: string;
    passwordRules: string;
}) {
    const { user } = usePage().props.auth;
    const title = t('invitation.title', { production });

    setLayoutProps({ title });

    return (
        <>
            <Head title={title} />
            <Form
                {...accept.form(token)}
                resetOnError={['password', 'password_confirmation']}
                className="grid gap-5"
            >
                {({ processing, errors }) =>
                    user ? (
                        <Button disabled={processing}>
                            {t('invitation.join', { email: user.email })}
                        </Button>
                    ) : (
                        <>
                            <Field
                                name="name"
                                label={t('field.name')}
                                error={errors.name}
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={displayName}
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
                                    required
                                    autoComplete="username"
                                />
                            </Field>
                            <NewPasswordFields
                                label="field.password"
                                errors={errors}
                                passwordRules={passwordRules}
                            />
                            <Button disabled={processing}>
                                {t('invitation.create_account')}
                            </Button>
                            <TextLink
                                href={login()}
                                className="justify-self-center"
                            >
                                {t('invitation.have_account')}
                            </TextLink>
                        </>
                    )
                }
            </Form>
        </>
    );
}
