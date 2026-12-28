import { Form, Head } from '@inertiajs/react';
import Field from '@/components/field';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import StatusMessage from '@/components/status-message';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { store } from '@/routes/login';
import { create as loginLink } from '@/routes/login-link';
import { request } from '@/routes/password';

export default function Login({ status }: { status?: string }) {
    return (
        <>
            <Head title={t('auth.log_in')} />
            <StatusMessage message={status} />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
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
                                required
                                autoFocus
                                autoComplete="username"
                            />
                        </Field>
                        <Field
                            name="password"
                            label={t('field.password')}
                            error={errors.password}
                        >
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                autoComplete="current-password"
                            />
                        </Field>
                        <div className="flex min-h-11 items-center gap-3">
                            <Checkbox id="remember" name="remember" />
                            <Label htmlFor="remember">
                                {t('auth.remember')}
                            </Label>
                        </div>
                        <Button disabled={processing} data-test="login-button">
                            {t('auth.log_in')}
                        </Button>
                    </>
                )}
            </Form>

            <div className="my-5 border-t-1 border-soft" />

            <div className="grid gap-2">
                <PasskeyVerify label={t('auth.passkey')} />
                <Button variant="outline" asChild>
                    <TextLink href={loginLink()} className="no-underline">
                        {t('auth.login_link')}
                    </TextLink>
                </Button>
                <TextLink href={request()} className="justify-self-center">
                    {t('auth.forgot_password')}
                </TextLink>
            </div>
        </>
    );
}

Login.layout = { title: t('auth.log_in') };
