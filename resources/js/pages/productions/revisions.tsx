import { Head, usePage } from '@inertiajs/react';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDay } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { pdf, show } from '@/routes/productions/print';
import { compare, store } from '@/routes/productions/revisions';
import type { Revision } from '@/types';

export default function Revisions({ revisions }: { revisions: Revision[] }) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const place = { production: production.slug, document: 'script' };

    return (
        <>
            <Head title={t('revision.title')} />
            <PageHeader title={t('revision.title')} subtitle={production.name}>
                <div className="flex flex-wrap gap-2">
                    {revisions.length > 0 && (
                        <Button asChild variant="outline">
                            <a href={compare.url(production.slug)}>
                                {t('revision.compare')}
                            </a>
                        </Button>
                    )}
                    {production.can.create_revision && (
                        <FormDialog
                            title={t('revision.record')}
                            submitLabel={t('revision.submit')}
                            trigger={<Button>{t('revision.record')}</Button>}
                            form={store.form(production.slug)}
                            fields={(errors) => (
                                <Field
                                    name="summary"
                                    label={t('revision.summary')}
                                    error={errors.summary}
                                >
                                    <Input
                                        id="summary"
                                        name="summary"
                                        maxLength={255}
                                        required
                                    />
                                </Field>
                            )}
                        />
                    )}
                </div>
            </PageHeader>

            {revisions.length === 0 ? (
                <p className="text-muted">{t('revision.none')}</p>
            ) : (
                <ul className="divide-y-1 divide-soft rounded-lg border bg-surface">
                    {revisions.map(
                        ({ number, summary, author, created_at }) => (
                            <li
                                key={number}
                                className="flex flex-wrap items-center gap-x-4 gap-y-2 p-4"
                            >
                                <div className="min-w-60 flex-1">
                                    <h2 className="font-semibold">
                                        {t('revision.number', { number })}
                                    </h2>
                                    <p className="break-words">{summary}</p>
                                    <p className="text-small text-muted">
                                        {author} · {formatDay(created_at)}
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <Button asChild variant="outline">
                                        <a
                                            href={show.url(place, {
                                                query: { revision: number },
                                            })}
                                        >
                                            {t('revision.read')}
                                        </a>
                                    </Button>
                                    <Button asChild variant="outline">
                                        <a
                                            href={pdf.url(place, {
                                                query: { revision: number },
                                            })}
                                        >
                                            {t('print.pdf')}
                                        </a>
                                    </Button>
                                </div>
                            </li>
                        ),
                    )}
                </ul>
            )}
        </>
    );
}
