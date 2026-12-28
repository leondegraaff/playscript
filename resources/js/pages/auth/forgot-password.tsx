import EmailLinkForm from '@/components/email-link-form';
import { t } from '@/lib/i18n';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <EmailLinkForm
            title={t('auth.forgot_password')}
            status={status}
            form={email.form()}
        />
    );
}

ForgotPassword.layout = { title: t('auth.forgot_password') };
