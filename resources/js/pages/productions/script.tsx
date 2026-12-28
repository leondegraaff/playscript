import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import PageHeader from '@/components/page-header';
import RunningOrder from '@/components/running-order';
import type { OrderDialogState } from '@/components/running-order-dialog';
import RunningOrderDialog from '@/components/running-order-dialog';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import type { Generation, RunningOrderRow } from '@/types';

export default function Script({
    runningOrder,
    generations,
}: {
    runningOrder: RunningOrderRow[];
    generations: Generation[];
}) {
    const production = usePage().props.currentProduction;
    const [dialog, setDialog] = useState<OrderDialogState | null>(null);

    if (!production) {
        return null;
    }

    return (
        <>
            <Head title={t('script.title')} />
            <PageHeader
                title={t('script.title')}
                subtitle={production.title ?? production.name}
            >
                {production.can.edit_script && (
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setDialog({ kind: 'music' })}
                        >
                            {t('order.add_music')}
                        </Button>
                        <Button onClick={() => setDialog({ kind: 'scene' })}>
                            {t('order.add_scene')}
                        </Button>
                    </div>
                )}
            </PageHeader>

            {runningOrder.length === 0 ? (
                <p className="text-muted">{t('script.empty')}</p>
            ) : (
                <section className="rounded-lg border bg-surface p-3">
                    <h2 className="sr-only">{t('order.title')}</h2>
                    <RunningOrder
                        production={production.slug}
                        order={runningOrder}
                        generations={generations}
                        canEdit={production.can.edit_script}
                        showStatus
                    />
                </section>
            )}

            <RunningOrderDialog
                production={production.slug}
                order={runningOrder}
                generations={generations}
                state={dialog}
                onClose={() => setDialog(null)}
            />
        </>
    );
}
