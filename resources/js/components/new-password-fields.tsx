import Field from '@/components/field';
import PasswordInput from '@/components/password-input';
import type { TranslationKey } from '@/lib/i18n';
import { t } from '@/lib/i18n';

/** A new password, twice. */
export default function NewPasswordFields({
    label = 'field.new_password',
    errors,
    passwordRules,
}: {
    label?: TranslationKey;
    errors: Record<string, string>;
    passwordRules: string;
}) {
    return (
        <>
            <Field name="password" label={t(label)} error={errors.password}>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autoComplete="new-password"
                    passwordrules={passwordRules}
                />
            </Field>
            <Field
                name="password_confirmation"
                label={t('field.repeat_password')}
                error={errors.password_confirmation}
            >
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    autoComplete="new-password"
                    passwordrules={passwordRules}
                />
            </Field>
        </>
    );
}
