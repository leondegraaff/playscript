import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { create, login } from '@/routes/login-link';

export default function LoginLinkConfirm({
    token,
    valid,
}: {
    token: string;
    valid: boolean;
}) {
    return (
        <>
            <Head title={t('auth.log_in')} />
            {valid ? (
                <Form {...login.form(token)} className="grid gap-3">
                    {({ processing, errors }) => (
                        <>
                            <Button disabled={processing} autoFocus>
                                {t('auth.log_in')}
                            </Button>
                            <InputError message={errors.token} />
                        </>
                    )}
                </Form>
            ) : (
                <>
                    <InputError message={t('auth.login_link_invalid')} />
                    <TextLink href={create()}>{t('auth.login_link')}</TextLink>
                </>
            )}
        </>
    );
}

LoginLinkConfirm.layout = { title: t('auth.log_in') };
