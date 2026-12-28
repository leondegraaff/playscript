import { Form, Head, setLayoutProps, usePage } from '@inertiajs/react';
import ApplicationFields from '@/components/application-fields';
import Field from '@/components/field';
import NewPasswordFields from '@/components/new-password-fields';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { home, login } from '@/routes';
import { store } from '@/routes/join';
import type { Job } from '@/types';

type Props =
    | { production: null }
    | {
          production: { name: string; title: string | null };
          token: string;
          jobs: Job[];
          passwordRules: string;
      };

/** What the link for the whole group opens. */
export default function Join(props: Props) {
    const { user } = usePage().props.auth;
    const title = props.production
        ? t('join.title', { production: props.production.name })
        : t('join.closed');

    setLayoutProps({ title });

    if (!props.production) {
        return (
            <>
                <Head title={title} />
                <TextLink href={home()}>{t('common.continue')}</TextLink>
            </>
        );
    }

    const { production, token, jobs, passwordRules } = props;

    return (
        <>
            <Head title={title} />
            {production.title && (
                <p className="-mt-4 mb-5 text-muted">{production.title}</p>
            )}
            <Form
                {...store.form(token)}
                resetOnError={['password', 'password_confirmation']}
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        {user ? (
                            <p className="break-words">
                                {t('join.as', { email: user.email })}
                            </p>
                        ) : (
                            <>
                                <TextLink
                                    href={login()}
                                    className="justify-self-start"
                                >
                                    {t('invitation.have_account')}
                                </TextLink>
                                <Field
                                    name="name"
                                    label={t('field.name')}
                                    error={errors.name}
                                >
                                    <Input
                                        id="name"
                                        name="name"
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
                            </>
                        )}
                        <ApplicationFields jobs={jobs} errors={errors} />
                        <Button disabled={processing}>{t('join.send')}</Button>
                    </>
                )}
            </Form>
        </>
    );
}
