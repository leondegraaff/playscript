import { Form, Head, router, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import ApplicationFields from '@/components/application-fields';
import ConfirmDialog from '@/components/confirm-dialog';
import Pill from '@/components/pill';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { home } from '@/routes';
import { destroy, update } from '@/routes/applications';
import type { Job, PartSize } from '@/types';

/** What someone asked, until the director decides. */
export default function Application({
    application,
    production,
    jobs,
}: {
    application: {
        id: number;
        status: 'open' | 'declined' | 'withdrawn';
        choices: string[];
        part_size: PartSize | null;
        note: string | null;
    };
    production: { name: string; title: string | null };
    jobs: Job[];
}) {
    const [isEditing, setIsEditing] = useState(false);
    const isOpen = application.status === 'open';
    const title = t(isOpen ? 'join.sent' : 'join.ended');

    setLayoutProps({ title });

    return (
        <>
            <Head title={title} />
            <p className="-mt-3 mb-5 font-semibold">
                {production.name}
                {production.title && (
                    <span className="block font-normal text-muted">
                        {production.title}
                    </span>
                )}
            </p>
            {isOpen && isEditing && (
                <Form
                    {...update.form(application.id)}
                    onSuccess={() => setIsEditing(false)}
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <ApplicationFields
                                jobs={jobs}
                                asked={application}
                                errors={errors}
                            />
                            <div className="flex flex-wrap gap-2">
                                <Button disabled={processing}>
                                    {t('common.save')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setIsEditing(false)}
                                >
                                    {t('common.cancel')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            )}
            {isOpen && !isEditing && (
                <div className="grid gap-4">
                    <ul className="flex flex-wrap gap-2">
                        {jobs
                            .filter(({ key }) =>
                                application.choices.includes(key),
                            )
                            .map(({ key, label }) => (
                                <li key={key}>
                                    <Pill tone="outline">{label}</Pill>
                                </li>
                            ))}
                    </ul>
                    {application.part_size && (
                        <p>{t(`part_wish.${application.part_size}`)}</p>
                    )}
                    {application.note && (
                        <p className="break-words whitespace-pre-wrap">
                            {application.note}
                        </p>
                    )}
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setIsEditing(true)}
                        >
                            {t('common.edit')}
                        </Button>
                        <ConfirmDialog
                            title={t('join.withdraw_title')}
                            description={production.name}
                            confirmLabel={t('join.withdraw')}
                            onConfirm={() =>
                                router.delete(destroy(application.id))
                            }
                        >
                            <Button variant="outline">
                                {t('join.withdraw')}
                            </Button>
                        </ConfirmDialog>
                    </div>
                </div>
            )}
            {!isOpen && (
                <TextLink href={home()}>{t('common.continue')}</TextLink>
            )}
        </>
    );
}
