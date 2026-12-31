import { Head, Link, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import CharactersTabs from '@/components/characters-tabs';
import ClosedNotice from '@/components/closed-notice';
import Face from '@/components/dossier/face';
import RelationDialog from '@/components/dossier/relation-dialog';
import { RelationSample } from '@/components/dossier/relation-line';
import RelationRow from '@/components/dossier/relation-row';
import type { WebLine } from '@/components/dossier/relation-web';
import RelationWeb from '@/components/dossier/relation-web';
import GroupFilter from '@/components/group-filter';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import type { Spots } from '@/lib/relations';
import {
    arrange,
    atMoment,
    otherOf,
    peopleInWeb,
    readSpots,
    relationKinds,
} from '@/lib/relations';
import { cn } from '@/lib/utils';
import { show } from '@/routes/productions/characters';
import { index } from '@/routes/productions/relations';
import type { DossierPerson, Relation, RelationKind, StagePair } from '@/types';

/** What everyone is to each other, and who is on stage together. */
export default function Relations({
    people,
    relations,
    pairs,
    can_edit: canEdit,
    can_preview: canPreview,
    is_preview: isPreview,
}: {
    /** Only what this reader may see. */
    people: DossierPerson[];
    relations: Relation[];
    pairs: StagePair[];
    can_edit: boolean;
    can_preview: boolean;
    is_preview: boolean;
}) {
    const production = usePage().props.currentProduction;
    const kept = `relations:${production?.slug}`;
    const [view, setView] = useState('relations');
    const [isEnd, setIsEnd] = useState(false);
    const [off, setOff] = useState<RelationKind[]>([]);
    const [pickedId, setPicked] = useState<number | null>(null);
    const [showsAll, setShowsAll] = useState(false);
    const [open, setOpen] = useState<Relation | 'new' | null>(null);
    // On this device, and not for the group.
    const [moved, setMoved] = useState<Spots>(() =>
        readSpots(window.localStorage.getItem(kept)),
    );
    const inWeb = useMemo(
        () => peopleInWeb(people, relations, showsAll),
        [people, relations, showsAll],
    );
    const arrangeFor = useMemo(() => {
        const made = new Map<string, Spots>();

        return (aspect: number) => {
            // Not again for every pixel.
            const key = aspect.toFixed(1);
            const spots =
                made.get(key) ??
                arrange(
                    inWeb.map(({ id }) => id),
                    // The same place in both views, and nobody on the line
                    // between two others who are on stage together.
                    [...relations, ...pairs],
                    Number(key),
                );
            made.set(key, spots);

            return spots;
        };
    }, [inWeb, relations, pairs]);

    if (!production) {
        return null;
    }

    const { slug } = production;
    const isStage = view === 'stage';
    const picked = inWeb.find(({ id }) => id === pickedId);
    const names = new Map(people.map(({ id, name }) => [id, name]));
    const pairName = ({ a, b }: { a: number; b: number }) =>
        picked
            ? (names.get(otherOf({ a, b }, picked.id)) ?? '')
            : t('relation.pair', {
                  a: names.get(a) ?? '',
                  b: names.get(b) ?? '',
              });
    const ofPicked = ({ a, b }: { a: number; b: number }) =>
        !picked || a === picked.id || b === picked.id;
    const isShown = (relation: Relation) =>
        !off.includes(atMoment(relation, isEnd).kind);
    const known = new Set(inWeb.map(({ id }) => id));
    const shownPairs = pairs.filter(({ a, b }) => known.has(a) && known.has(b));
    const scenes = (count: number) =>
        count === 1
            ? t('dashboard.scenes_one')
            : t('dashboard.scenes_many', { count });
    const most = Math.max(1, ...shownPairs.map(({ count }) => count));
    const lines: WebLine[] = isStage
        ? shownPairs.map(({ a, b, count }) => ({
              key: `${a}-${b}`,
              a,
              b,
              kind: null,
              width: 1 + (count / most) * 11,
              text: picked ? scenes(count) : '',
          }))
        : relations.flatMap((relation, key) =>
              isShown(relation)
                  ? [
                        {
                            key,
                            a: relation.a,
                            b: relation.b,
                            kind: atMoment(relation, isEnd).kind,
                            text: atMoment(relation, isEnd).label,
                            isHidden: relation.is_shared === false,
                        },
                    ]
                  : [],
          );
    const keep = (spots: Spots) => {
        setMoved(spots);
        window.localStorage.setItem(kept, JSON.stringify(spots));
    };
    const listed = relations.filter(
        (relation) => ofPicked(relation) && isShown(relation),
    );
    const listedPairs = [...shownPairs]
        .filter(ofPicked)
        .sort((one, two) => two.count - one.count);

    return (
        <>
            <Head title={t('characters.relations')} />
            <PageHeader
                title={t('characters.title')}
                subtitle={production.name}
            >
                <div className="flex flex-wrap gap-2">
                    {canPreview && (
                        <Button variant="outline" asChild>
                            <Link
                                href={index(slug, {
                                    query: isPreview ? {} : { as: 'player' },
                                })}
                            >
                                {t(
                                    isPreview
                                        ? 'dossier.as_writer'
                                        : 'dossier.as_player',
                                )}
                            </Link>
                        </Button>
                    )}
                    {canEdit && people.length > 1 && (
                        <Button onClick={() => setOpen('new')}>
                            {t('relation.add')}
                        </Button>
                    )}
                </div>
            </PageHeader>
            <CharactersTabs />
            <ClosedNotice />
            {people.length === 0 ? (
                <p className="text-muted">{t('characters.empty')}</p>
            ) : (
                <>
                    <div className="flex flex-wrap gap-x-6 gap-y-3">
                        <div
                            role="group"
                            aria-label={t('relation.view')}
                            className="flex flex-wrap gap-2"
                        >
                            <GroupFilter
                                groups={[
                                    {
                                        key: 'relations',
                                        label: t('characters.relations'),
                                    },
                                    {
                                        key: 'stage',
                                        label: t('relation.stage'),
                                    },
                                ]}
                                chosen={view}
                                onChoose={setView}
                            />
                        </div>
                        {!isStage && relations.length > 0 && (
                            <div
                                role="group"
                                aria-label={t('relation.moment')}
                                className="flex flex-wrap gap-2"
                            >
                                <GroupFilter
                                    groups={[
                                        {
                                            key: 'start',
                                            label: t('relation.start'),
                                        },
                                        {
                                            key: 'end',
                                            label: t('relation.end'),
                                        },
                                    ]}
                                    chosen={isEnd ? 'end' : 'start'}
                                    onChoose={(key) => setIsEnd(key === 'end')}
                                />
                            </div>
                        )}
                    </div>
                    {!isStage && relations.length > 0 && (
                        <div
                            role="group"
                            aria-label={t('relation.kinds')}
                            className="flex flex-wrap gap-2"
                        >
                            {relationKinds.map((kind) => {
                                const isOff = off.includes(kind);

                                return (
                                    <Button
                                        key={kind}
                                        variant="outline"
                                        aria-pressed={!isOff}
                                        className={cn(
                                            'px-3 font-normal [&_svg]:h-3.5 [&_svg]:w-8.5',
                                            isOff &&
                                                'border-dashed text-muted line-through',
                                        )}
                                        onClick={() =>
                                            setOff(
                                                isOff
                                                    ? off.filter(
                                                          (each) =>
                                                              each !== kind,
                                                      )
                                                    : [...off, kind],
                                            )
                                        }
                                    >
                                        <RelationSample kind={kind} />
                                        {t(`relation_kind.${kind}`)}
                                    </Button>
                                );
                            })}
                        </div>
                    )}
                    <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
                        <div className="grid min-w-0 gap-2">
                            <RelationWeb
                                label={t('relation.web')}
                                people={inWeb}
                                lines={lines}
                                arrangeFor={arrangeFor}
                                moved={moved}
                                picked={picked?.id ?? null}
                                onPick={(id) =>
                                    setPicked(id === pickedId ? null : id)
                                }
                                onMove={(id, spot) =>
                                    keep({ ...moved, [id]: spot })
                                }
                                className="h-[28rem] rounded-lg border bg-paper md:h-[37rem]"
                            />
                            <div className="flex flex-wrap gap-2 empty:hidden">
                                {inWeb.length < people.length && (
                                    <Button
                                        variant="outline"
                                        onClick={() => setShowsAll(true)}
                                    >
                                        {t('relation.show_all', {
                                            count: people.length,
                                        })}
                                    </Button>
                                )}
                                {inWeb.some(({ id }) => id in moved) && (
                                    <Button
                                        variant="outline"
                                        onClick={() => keep({})}
                                    >
                                        {t('relation.reset')}
                                    </Button>
                                )}
                            </div>
                        </div>
                        <section
                            aria-live="polite"
                            className="grid min-w-0 gap-2 rounded-lg border bg-surface p-4"
                        >
                            {picked ? (
                                <>
                                    <div className="flex items-center gap-3">
                                        <Face {...picked} />
                                        <div className="min-w-0">
                                            <h2 className="font-serif text-lg font-semibold break-words">
                                                {picked.name}
                                            </h2>
                                            {picked.summary && (
                                                <p className="text-muted">
                                                    {picked.summary}
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                    <Button variant="outline" asChild>
                                        <Link
                                            href={show({
                                                production: slug,
                                                character: picked.id,
                                            })}
                                        >
                                            {t('dossier.open')}
                                        </Link>
                                    </Button>
                                </>
                            ) : (
                                <h2 className="font-serif text-lg font-semibold">
                                    {t(
                                        isStage
                                            ? 'relation.stage'
                                            : 'characters.relations',
                                    )}
                                </h2>
                            )}
                            <ul className="divide-y-1 divide-soft">
                                {isStage
                                    ? listedPairs.map((pair) => (
                                          <li
                                              key={`${pair.a}-${pair.b}`}
                                              className="flex justify-between gap-3 py-2.5"
                                          >
                                              <span className="min-w-0 font-semibold break-words">
                                                  {pairName(pair)}
                                              </span>
                                              <span className="shrink-0 text-muted">
                                                  {scenes(pair.count)}
                                              </span>
                                          </li>
                                      ))
                                    : listed.map((relation, key) => (
                                          <RelationRow
                                              key={relation.id ?? key}
                                              title={pairName(relation)}
                                              relation={relation}
                                              onEdit={
                                                  canEdit
                                                      ? () => setOpen(relation)
                                                      : undefined
                                              }
                                          />
                                      ))}
                            </ul>
                            {(isStage ? listedPairs : listed).length === 0 && (
                                <p className="text-muted">
                                    {t(
                                        isStage
                                            ? 'relation.never'
                                            : 'relation.empty',
                                    )}
                                </p>
                            )}
                        </section>
                    </div>
                </>
            )}
            {open && (
                <RelationDialog
                    production={slug}
                    people={people}
                    relation={open === 'new' ? undefined : open}
                    from={picked?.id}
                    onClose={() => setOpen(null)}
                />
            )}
        </>
    );
}
