import { Form, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DepartmentsPage from '@/components/departments-page';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import FromInventory, { BorrowedPhoto } from '@/components/from-inventory';
import GroupFilter from '@/components/group-filter';
import Photo from '@/components/photo';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import WorkDetail, { Fact, Facts } from '@/components/work-detail';
import WorkFields from '@/components/work-fields';
import WorkStatus from '@/components/work-status';
import WorkTable from '@/components/work-table';
import { useOpened } from '@/hooks/use-opened';
import { t } from '@/lib/i18n';
import type { WorkFilter } from '@/lib/work';
import { contains, costOf, countOf, euro, matches } from '@/lib/work';
import { show as print } from '@/routes/productions/print';
import { index as checks } from '@/routes/productions/prop-checks';
import * as propRoutes from '@/routes/productions/props';
import { show as showScene } from '@/routes/productions/scenes';
import type { Prop, WorkOwner } from '@/types';

type Mark = { id: string; label: string };

const filters: { key: WorkFilter; label: string }[] = [
    { key: 'all', label: t('work.filter.all') },
    { key: 'open', label: t('work.filter.open') },
    { key: 'done', label: t('work_status.prop.ready') },
    { key: 'unowned', label: t('work.filter.unowned') },
];

export default function Props({
    props,
    marks,
    has_days: hasDays,
    members,
}: {
    props: Prop[];
    /** Every marked prop in the script, when one fell out of it. */
    marks: Mark[];
    has_days: boolean;
    members: WorkOwner[];
}) {
    const production = usePage().props.currentProduction;
    const [filter, setFilter] = useState<WorkFilter>('all');
    const [search, setSearch] = useState('');
    const { opened, open, close } = useOpened(props);

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const canEdit = can.manage.includes('props');
    const hasCosts = can.see_costs.includes('props');
    const { done, total } = countOf(props);
    const cost = costOf(props);
    const shown = props.filter(
        (prop) => matches(prop, filter) && contains(prop.name, search),
    );
    const places = [
        ...new Set(props.flatMap(({ location }) => location ?? [])),
    ];

    const fields = (errors: Record<string, string>, prop?: Prop) => (
        <>
            <Field name="name" label={t('field.name')} error={errors.name}>
                <Input
                    id="name"
                    name="name"
                    defaultValue={prop?.name}
                    required
                />
            </Field>
            <WorkFields
                kind="prop"
                work={prop}
                members={members}
                hasCosts={hasCosts}
                errors={errors}
            />
            <Field
                name="location"
                label={t('props.ready_at')}
                error={errors.location}
            >
                <Input
                    id="location"
                    name="location"
                    list="places"
                    defaultValue={prop?.location ?? ''}
                />
                <datalist id="places">
                    {places.map((place) => (
                        <option key={place} value={place} />
                    ))}
                </datalist>
            </Field>
        </>
    );

    return (
        <DepartmentsPage
            title={t('props.title')}
            subtitle={[
                total === 1
                    ? t('props.count_one')
                    : t('props.count_many', { count: total }),
                t('work.done_of', { count: done }),
                cost !== null && euro(cost),
            ]}
            actions={
                <>
                    {hasDays && (
                        <Button variant="outline" asChild>
                            <Link href={checks(slug)}>{t('props.check')}</Link>
                        </Button>
                    )}
                    <Button variant="outline" asChild>
                        <a
                            href={print.url({
                                production: slug,
                                document: 'props',
                            })}
                        >
                            {t('props.print')}
                        </a>
                    </Button>
                    {canEdit && (
                        <FormDialog
                            title={t('props.add')}
                            submitLabel={t('common.add')}
                            trigger={<Button>{t('props.add')}</Button>}
                            form={propRoutes.store.form(slug)}
                            fields={(errors) => fields(errors)}
                        />
                    )}
                </>
            }
        >
            {props.length === 0 ? (
                <p className="text-muted">{t('props.empty')}</p>
            ) : (
                <>
                    <div className="flex flex-wrap items-center gap-2">
                        <GroupFilter
                            groups={filters}
                            chosen={filter}
                            onChoose={(key) => setFilter(key as WorkFilter)}
                        />
                        <Input
                            type="search"
                            aria-label={t('props.search')}
                            placeholder={t('props.search')}
                            value={search}
                            onChange={({ target }) => setSearch(target.value)}
                            className="sm:ml-auto sm:w-60"
                        />
                    </div>
                    {shown.length === 0 ? (
                        <p className="text-muted">{t('work.nothing_found')}</p>
                    ) : (
                        <WorkTable
                            label={t('props.name')}
                            name={({ name }) => name}
                            rows={shown}
                            onOpen={open}
                            columns={[
                                {
                                    label: t('work.scenes'),
                                    cell: ({ uses }) =>
                                        uses
                                            .map(({ scene }) => scene.number)
                                            .join(', '),
                                },
                                {
                                    label: t('work.acquire'),
                                    isWide: true,
                                    cell: ({ acquire }) =>
                                        acquire && t(`acquire.${acquire}`),
                                },
                                {
                                    label: t('work.owner'),
                                    isWide: true,
                                    cell: ({ owner }) =>
                                        owner ?? (
                                            <span className="text-muted">
                                                {t('work.nobody')}
                                            </span>
                                        ),
                                },
                                {
                                    label: t('work.status'),
                                    cell: (prop) => (
                                        <WorkStatus kind="prop" work={prop} />
                                    ),
                                },
                                {
                                    label: t('props.ready_at'),
                                    isWide: true,
                                    cell: ({ location }) => location,
                                },
                                ...(cost === null
                                    ? []
                                    : [
                                          {
                                              label: t('work.costs'),
                                              isWide: true,
                                              isNumber: true,
                                              cell: ({ cost_cents }: Prop) =>
                                                  cost_cents
                                                      ? euro(cost_cents)
                                                      : null,
                                          },
                                      ]),
                            ]}
                        />
                    )}
                </>
            )}
            {opened && (
                <WorkDetail
                    kind="prop"
                    name={opened.name}
                    work={opened}
                    form={propRoutes.update.form({
                        production: slug,
                        prop: opened.id,
                    })}
                    fields={(errors) => fields(errors, opened)}
                    onRemove={
                        opened.uses.length === 0
                            ? propRoutes.destroy({
                                  production: slug,
                                  prop: opened.id,
                              })
                            : undefined
                    }
                    onClose={close}
                >
                    <PropFacts prop={opened} production={slug} />
                    {opened.is_orphaned && canEdit && marks.length > 0 && (
                        <Relink prop={opened} production={slug} marks={marks} />
                    )}
                </WorkDetail>
            )}
        </DepartmentsPage>
    );
}

/** What follows from the script, and the photo. */
function PropFacts({ prop, production }: { prop: Prop; production: string }) {
    const users = [...new Set(prop.uses.flatMap(({ used_by }) => used_by))];

    return (
        <>
            {!prop.photo && <BorrowedPhoto pieces={prop.inventory} />}
            {(prop.photo || prop.can_edit) && (
                <Photo
                    name={prop.name}
                    url={propRoutes.photo.url({ production, prop: prop.id })}
                    tag={prop.photo}
                    canEdit={prop.can_edit}
                    className="w-48"
                />
            )}
            <Facts>
                {prop.is_orphaned && (
                    <Fact label={t('work.status')}>
                        <WorkStatus kind="prop" work={prop} />
                    </Fact>
                )}
                <Fact label={t('script.title')}>
                    {prop.uses.length === 0
                        ? t('props.not_marked')
                        : prop.uses.map(({ scene }, index) => (
                              <span key={scene.id}>
                                  {index > 0 && ', '}
                                  <TextLink
                                      href={showScene({
                                          production,
                                          scene: scene.id,
                                      })}
                                  >
                                      {t('common.scene', {
                                          number: scene.number,
                                      })}
                                  </TextLink>
                              </span>
                          ))}
                </Fact>
                {users.length > 0 && (
                    <Fact label={t('props.used_by')}>{users.join(', ')}</Fact>
                )}
                {!prop.can_edit && prop.location && (
                    <Fact label={t('props.ready_at')}>{prop.location}</Fact>
                )}
            </Facts>
            <FromInventory
                subject={{ type: 'prop', id: prop.id, name: prop.name }}
                pieces={prop.inventory}
                canEdit={prop.can_edit}
            />
        </>
    );
}

function Relink({
    prop,
    production,
    marks,
}: {
    prop: Prop;
    production: string;
    marks: Mark[];
}) {
    return (
        <Form
            {...propRoutes.relink.form({ production, prop: prop.id })}
            options={{ preserveScroll: true, preserveState: true }}
            className="flex items-end gap-2"
        >
            {({ errors, processing }) => (
                <>
                    <div className="min-w-0 flex-1">
                        <Field
                            name="mark"
                            label={t('props.relink')}
                            error={errors.mark}
                        >
                            <Select id="mark" name="mark" required>
                                {marks.map(({ id, label }) => (
                                    <option key={id} value={id}>
                                        {label}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                    </div>
                    <Button variant="outline" disabled={processing}>
                        {t('props.relink_submit')}
                    </Button>
                </>
            )}
        </Form>
    );
}
