import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import Field from '@/components/field';
import InputError from '@/components/input-error';
import OtpInput from '@/components/otp-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { store } from '@/routes/two-factor/login';

export default function TwoFactorChallenge() {
    const [useRecovery, setUseRecovery] = useState(false);
    const [code, setCode] = useState('');
    const title = t(useRecovery ? 'auth.recovery_code' : 'auth.code');

    setLayoutProps({ title });

    return (
        <>
            <Head title={title} />
            <Form
                {...store.form()}
                className="grid gap-5"
                resetOnError
                onError={() => setCode('')}
            >
                {({ errors, processing, clearErrors }) => (
                    <>
                        {useRecovery ? (
                            <Field
                                name="recovery_code"
                                label={t('auth.recovery_code')}
                                error={errors.recovery_code}
                            >
                                <Input
                                    id="recovery_code"
                                    name="recovery_code"
                                    autoFocus
                                    required
                                />
                            </Field>
                        ) : (
                            <div className="grid justify-items-center gap-2">
                                <OtpInput
                                    value={code}
                                    onChange={setCode}
                                    disabled={processing}
                                />
                                <InputError message={errors.code} />
                            </div>
                        )}
                        <Button disabled={processing}>
                            {t('common.continue')}
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => {
                                setUseRecovery(!useRecovery);
                                setCode('');
                                clearErrors();
                            }}
                        >
                            {t(
                                useRecovery
                                    ? 'auth.use_code'
                                    : 'auth.use_recovery_code',
                            )}
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}
