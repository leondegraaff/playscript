import { Form, router } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import SidePanel from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import WorkStatus from '@/components/work-status';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import { euro } from '@/lib/work';
import type { Acquire, Work, WorkKind } from '@/types';

export function Facts({ children }: { children: ReactNode }) {
    return (
        <dl className="grid grid-cols-[auto_1fr] items-baseline gap-x-4 gap-y-1">
            {children}
        </dl>
    );
}

export function Fact({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) {
    return (
        <>
            <dt className="text-muted">{label}</dt>
            <dd className="min-w-0 break-words">{children}</dd>
        </>
    );
}

/**
 * The panel of one piece of work: what is known about it, and for whoever may
 * the form to change it.
 */
export default function WorkDetail({
    kind,
    name,
    work,
    form,
    fields,
    onRemove,
    removeWarning = t('common.irreversible'),
    onClose,
    children,
}: {
    kind: WorkKind;
    name: string;
    work: Work & { acquire?: Acquire | null };
    form: Pick<ComponentProps<typeof Form>, 'action' | 'method'>;
    fields: (errors: Record<string, string>) => ReactNode;
    /** Where to remove it; without it cannot go. */
    onRemove?: Parameters<typeof router.delete>[0];
    removeWarning?: string;
    onClose: () => void;
    children?: ReactNode;
}) {
    return (
        <SidePanel title={name} onClose={onClose}>
            {children}
            {work.can_edit ? (
                <Form
                    key={work.id}
                    {...form}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onClose}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            {fields(errors)}
                            <Button
                                disabled={processing}
                                className="justify-self-start"
                            >
                                {t('common.save')}
                            </Button>
                        </>
                    )}
                </Form>
            ) : (
                <>
                    <Facts>
                        <Fact label={t('work.status')}>
                            <WorkStatus kind={kind} work={work} />
                        </Fact>
                        {work.acquire && (
                            <Fact label={t('work.acquire')}>
                                {t(`acquire.${work.acquire}`)}
                            </Fact>
                        )}
                        <Fact label={t('work.owner')}>
                            {work.owner ?? t('work.nobody')}
                        </Fact>
                        {work.due_date && (
                            <Fact label={t('work.due')}>
                                {dayLabel(work.due_date)}
                            </Fact>
                        )}
                        {typeof work.cost_cents === 'number' && (
                            <Fact label={t('work.costs')}>
                                {euro(work.cost_cents)}
                            </Fact>
                        )}
                    </Facts>
                    {work.note && (
                        <p className="break-words whitespace-pre-wrap">
                            {work.note}
                        </p>
                    )}
                </>
            )}
            {work.can_edit && onRemove && (
                <ConfirmDialog
                    title={t('common.remove_name', { name })}
                    description={removeWarning}
                    onConfirm={() =>
                        router.delete(onRemove, {
                            preserveScroll: true,
                            preserveState: true,
                            onSuccess: onClose,
                            onError: (errors) =>
                                toast.error(Object.values(errors)[0]),
                        })
                    }
                >
                    <Button variant="outline" className="self-start">
                        {t('common.remove')}
                    </Button>
                </ConfirmDialog>
            )}
        </SidePanel>
    );
}
