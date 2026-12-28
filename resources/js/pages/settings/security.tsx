import { Form, Head } from '@inertiajs/react';
import Field from '@/components/field';
import type { Props as ManagePasskeysProps } from '@/components/manage-passkeys';
import ManagePasskeys from '@/components/manage-passkeys';
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import ManageTwoFactor from '@/components/manage-two-factor';
import NewPasswordFields from '@/components/new-password-fields';
import Panel from '@/components/panel';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { update } from '@/routes/user-password';

export default function Security({
    passwordRules,
    canManageTwoFactor,
    requiresConfirmation,
    twoFactorEnabled,
    canManagePasskeys,
    passkeys,
}: { passwordRules: string } & ManagePasskeysProps & ManageTwoFactorProps) {
    return (
        <>
            <Head title={t('settings.security')} />
            <Panel title={t('settings.password')}>
                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    resetOnError
                    resetOnSuccess
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <Field
                                name="current_password"
                                label={t('field.current_password')}
                                error={errors.current_password}
                            >
                                <PasswordInput
                                    id="current_password"
                                    name="current_password"
                                    required
                                    autoComplete="current-password"
                                />
                            </Field>
                            <NewPasswordFields
                                errors={errors}
                                passwordRules={passwordRules}
                            />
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
            <ManageTwoFactor
                canManageTwoFactor={canManageTwoFactor}
                requiresConfirmation={requiresConfirmation}
                twoFactorEnabled={twoFactorEnabled}
            />
            <ManagePasskeys
                canManagePasskeys={canManagePasskeys}
                passkeys={passkeys}
            />
        </>
    );
}
