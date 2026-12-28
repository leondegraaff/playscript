import { Form, Head } from '@inertiajs/react';
import Field from '@/components/field';
import NewPasswordFields from '@/components/new-password-fields';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { update } from '@/routes/password';

export default function ResetPassword({
    token,
    email,
    passwordRules,
}: {
    token: string;
    email: string;
    passwordRules: string;
}) {
    return (
        <>
            <Head title={t('auth.reset_password')} />
            <Form
                {...update.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnSuccess={['password', 'password_confirmation']}
                className="grid gap-5"
            >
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
                                value={email}
                                autoComplete="username"
                                readOnly
                            />
                        </Field>
                        <NewPasswordFields
                            errors={errors}
                            passwordRules={passwordRules}
                        />
                        <Button disabled={processing}>
                            {t('auth.reset_password')}
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}

ResetPassword.layout = { title: t('auth.reset_password') };
