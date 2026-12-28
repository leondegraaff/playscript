import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import DepartmentsPage from '@/components/departments-page';
import GroupFilter from '@/components/group-filter';
import LookCard from '@/components/look-card';
import LookStatus from '@/components/look-status';
import ProgressBar from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import WorkTable from '@/components/work-table';
import { useOpened } from '@/hooks/use-opened';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { costOf, countOf, euro, lookStatus } from '@/lib/work';
import { show as print } from '@/routes/productions/print';
import type { Look, WorkOwner } from '@/types';

export default function Looks({
    looks,
    generations,
    members,
}: {
    looks: Look[];
    generations: { id: number; letter: string }[];
    members: WorkOwner[];
}) {
    const { currentProduction: production } = usePage().props;
    const { url } = usePage();
    const [filter, setFilter] = useState('all');
    const { opened, open, close } = useOpened(looks);

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const cost = costOf(looks.flatMap(({ items }) => items));
    const isReady = ({ items }: Look) => lookStatus(items) === 'done';
    const shown = looks.filter((look) => {
        switch (filter) {
            case 'all':
                return true;
            case 'supporting':
                return look.generation_id === null;
            case 'open':
                return !isReady(look);
            default:
                return String(look.generation_id) === filter;
        }
    });
    // Beside the list there is always one; on a phone only when chosen.
    const look = opened ?? shown[0];

    return (
        <DepartmentsPage
            title={t('looks.title')}
            subtitle={[
                looks.length === 1
                    ? t('looks.count_one')
                    : t('looks.count_many', { count: looks.length }),
                t('looks.fitted_of', { count: looks.filter(isReady).length }),
                cost !== null && euro(cost),
            ]}
            actions={
                <Button variant="outline" asChild>
                    <a
                        href={print.url({
                            production: slug,
                            document: 'lookbook',
                        })}
                    >
                        {t('looks.print')}
                    </a>
                </Button>
            }
        >
            {looks.length === 0 ? (
                <p className="text-muted">{t('looks.empty')}</p>
            ) : (
                <>
                    <div
                        className={cn(
                            'flex flex-wrap gap-2',
                            opened && 'max-lg:hidden',
                        )}
                    >
                        <GroupFilter
                            groups={[
                                { key: 'all', label: t('looks.all') },
                                ...generations.map(({ id, letter }) => ({
                                    key: String(id),
                                    label: t('looks.generation', { letter }),
                                })),
                                {
                                    key: 'supporting',
                                    label: t('looks.supporting'),
                                },
                                { key: 'open', label: t('looks.not_ready') },
                            ]}
                            chosen={filter}
                            onChoose={(key) => {
                                setFilter(key);
                                close();
                            }}
                        />
                    </div>
                    <div className="grid items-start gap-4 lg:grid-cols-2">
                        <div
                            className={cn('min-w-0', opened && 'max-lg:hidden')}
                        >
                            {shown.length === 0 ? (
                                <p className="text-muted">
                                    {t('work.nothing_found')}
                                </p>
                            ) : (
                                <WorkTable
                                    label={t('looks.name')}
                                    name={({ name, player }) => (
                                        <>
                                            {name}
                                            <span className="font-normal text-muted">
                                                {' · '}
                                                {player}
                                            </span>
                                        </>
                                    )}
                                    rows={shown}
                                    chosenId={look?.id}
                                    onOpen={open}
                                    columns={[
                                        {
                                            label: t('looks.items'),
                                            cell: ({ items }) => (
                                                <Progress {...countOf(items)} />
                                            ),
                                        },
                                        {
                                            label: t('work.status'),
                                            cell: ({ items }) => (
                                                <LookStatus items={items} />
                                            ),
                                        },
                                    ]}
                                />
                            )}
                        </div>
                        {look && (
                            <div
                                className={cn(
                                    'min-w-0 lg:sticky lg:top-6',
                                    !opened && 'max-lg:hidden',
                                )}
                            >
                                <LookCard
                                    key={look.id}
                                    production={slug}
                                    look={look}
                                    members={members}
                                    canEdit={can.manage.includes('wardrobe')}
                                    hasCosts={can.see_costs.includes(
                                        'wardrobe',
                                    )}
                                    openedItem={
                                        Number(
                                            new URLSearchParams(
                                                url.split('?')[1],
                                            ).get('item'),
                                        ) || undefined
                                    }
                                    back={
                                        <Button
                                            variant="outline"
                                            className="self-start lg:hidden"
                                            onClick={close}
                                        >
                                            {t('looks.all')}
                                        </Button>
                                    }
                                />
                            </div>
                        )}
                    </div>
                </>
            )}
        </DepartmentsPage>
    );
}

function Progress({ done, total }: { done: number; total: number }) {
    return (
        <div className="flex items-center gap-2">
            <div className="hidden w-20 sm:flex">
                <ProgressBar value={done} total={total} />
            </div>
            <span className="whitespace-nowrap">
                {t('looks.of', { done, total })}
            </span>
        </div>
    );
}
