import EmailLinkForm from '@/components/email-link-form';
import { t } from '@/lib/i18n';
import { store } from '@/routes/login-link';

export default function LoginLink({ status }: { status?: string }) {
    return (
        <EmailLinkForm
            title={t('auth.login_link')}
            status={status}
            form={store.form()}
        />
    );
}

LoginLink.layout = { title: t('auth.login_link') };
