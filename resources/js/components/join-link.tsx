import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import GroupPicker from '@/components/group-picker';
import QrImage from '@/components/qr-image';
import ShareButton from '@/components/share-button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';
import { addDays, longDayLabel, today } from '@/lib/planning';
import { destroy, renew, update } from '@/routes/productions/join-link';
import type { Job, JoinLink } from '@/types';

const options = {
    preserveScroll: true,
    onError: () => toast.error(t('common.something_went_wrong')),
};

/** The link with which a whole group can ask to take part. */
export default function JoinLinkCard({
    production,
    link,
    jobs,
}: {
    production: { slug: string; name: string };
    link: JoinLink | null;
    jobs: Job[];
}) {
    const [, copy] = useClipboard();
    const { slug, name } = production;

    return (
        <section
            aria-labelledby="join-link"
            className="flex flex-wrap items-center gap-3 rounded-lg border bg-surface px-5 py-4"
        >
            <div className="mr-auto min-w-0">
                <h2 id="join-link" className="font-semibold">
                    {t('join_link.title')}
                </h2>
                <p className="text-small break-all text-muted">
                    {link ? link.url : t('join_link.off')}
                </p>
                {link && (
                    <p
                        className={
                            link.is_open
                                ? 'text-small text-muted'
                                : 'text-small font-semibold text-negative-fg'
                        }
                    >
                        {t(
                            link.is_open
                                ? 'join_link.until'
                                : 'join_link.expired',
                            { date: longDayLabel(link.until).toLowerCase() },
                        )}
                    </p>
                )}
            </div>
            <div className="flex flex-wrap gap-2">
                {link?.is_open && (
                    <>
                        <Button
                            variant="outline"
                            onClick={() => void copy(link.url)}
                        >
                            {t('members.copy_link')}
                        </Button>
                        <ShareButton
                            text={t('join_link.message', {
                                production: name,
                                url: link.url,
                            })}
                        />
                        <Dialog>
                            <DialogTrigger asChild>
                                <Button variant="outline">
                                    {t('join_link.qr')}
                                </Button>
                            </DialogTrigger>
                            <DialogContent aria-describedby={undefined}>
                                <DialogTitle>
                                    {t('join.title', { production: name })}
                                </DialogTitle>
                                <QrImage
                                    code={link.qr}
                                    label={t('join_link.qr')}
                                    className="w-full rounded-md border"
                                />
                            </DialogContent>
                        </Dialog>
                    </>
                )}
                <FormDialog
                    title={t('join_link.title')}
                    form={update.form(slug)}
                    trigger={
                        <Button variant="outline">
                            {t(link ? 'common.edit' : 'join_link.turn_on')}
                        </Button>
                    }
                    fields={(errors) => (
                        <>
                            <Field
                                name="until"
                                label={t('join_link.last_day')}
                                error={errors.until}
                            >
                                <Input
                                    id="until"
                                    name="until"
                                    type="date"
                                    min={today()}
                                    defaultValue={
                                        link?.until ?? addDays(today(), 28)
                                    }
                                    required
                                />
                            </Field>
                            <GroupPicker
                                name="options[]"
                                label={t('join_link.options')}
                                options={jobs}
                                selected={
                                    link?.options ?? jobs.map(({ key }) => key)
                                }
                                error={errors.options}
                            />
                        </>
                    )}
                />
                {link && (
                    <>
                        <ConfirmDialog
                            title={t('join_link.renew_title')}
                            description={t('join_link.old_stops')}
                            confirmLabel={t('members.new_link')}
                            confirmVariant="default"
                            onConfirm={() =>
                                router.post(renew(slug), {}, options)
                            }
                        >
                            <Button variant="outline">
                                {t('members.new_link')}
                            </Button>
                        </ConfirmDialog>
                        <ConfirmDialog
                            title={t('join_link.turn_off_title')}
                            description={t('join_link.old_stops')}
                            confirmLabel={t('join_link.turn_off')}
                            onConfirm={() =>
                                router.delete(destroy(slug), options)
                            }
                        >
                            <Button variant="outline">
                                {t('join_link.turn_off')}
                            </Button>
                        </ConfirmDialog>
                    </>
                )}
            </div>
        </section>
    );
}
