import { Form, Head } from '@inertiajs/react';
import {
    index as options,
    store as submit,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import Field from '@/components/field';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { store } from '@/routes/password/confirm';

export default function ConfirmPassword() {
    return (
        <>
            <Head title={t('auth.confirm_password')} />
            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="mb-3 grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <Field
                            name="password"
                            label={t('field.password')}
                            error={errors.password}
                        >
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="current-password"
                                autoFocus
                            />
                        </Field>
                        <Button disabled={processing}>
                            {t('common.confirm')}
                        </Button>
                    </>
                )}
            </Form>
            <PasskeyVerify
                routes={{ options: options(), submit: submit() }}
                label={t('auth.passkey_confirm')}
            />
        </>
    );
}

ConfirmPassword.layout = { title: t('auth.confirm_password') };
