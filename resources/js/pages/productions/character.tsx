import { Head, Link, router, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import CharactersTabs from '@/components/characters-tabs';
import ClosedNotice from '@/components/closed-notice';
import ConfirmDialog from '@/components/confirm-dialog';
import CharacterMenu from '@/components/dossier/character-menu';
import Face from '@/components/dossier/face';
import Images from '@/components/dossier/images';
import { Belongs, InPlay } from '@/components/dossier/in-play';
import Notes from '@/components/dossier/notes';
import PartBody from '@/components/dossier/part-body';
import PartCard from '@/components/dossier/part-card';
import PartEditor from '@/components/dossier/part-editor';
import RelationsCard from '@/components/dossier/relations-card';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import {
    findPart,
    kindName,
    missingKinds,
    partName,
    shareable,
} from '@/lib/dossier';
import { t } from '@/lib/i18n';
import { planVisit } from '@/lib/visits';
import { share } from '@/routes/productions/character-parts';
import { index, show } from '@/routes/productions/characters';
import { show as print } from '@/routes/productions/print';
import type {
    DossierCharacter,
    DossierImage,
    DossierKind,
    DossierNotes,
    DossierPart,
    DossierPerson,
    DossierPlay,
    Relation,
} from '@/types';

export default function CharacterPage({
    character,
    parts,
    images,
    relations,
    people,
    notes,
    can_edit: canEdit,
    can_preview: canPreview,
    is_preview: isPreview,
    is_only_planned: isOnlyPlanned,
    ...play
}: DossierPlay & {
    character: DossierCharacter;
    /** Only what this reader may see. */
    parts: DossierPart[];
    images: DossierImage[];
    /** Of this character. */
    relations: Relation[];
    people: DossierPerson[];
    notes: DossierNotes;
    can_edit: boolean;
    can_preview: boolean;
    is_preview: boolean;
    /** Unknown to the players. */
    is_only_planned: boolean;
}) {
    const production = usePage().props.currentProduction;
    const [editing, setEditing] = useState<{
        kind: DossierKind;
        id?: number;
    } | null>(null);

    if (!production) {
        return null;
    }

    const { slug } = production;
    const { id, name } = character;
    const hidden = shareable(parts);
    const place = { production: slug, character: id };
    const edited = editing && findPart(parts, editing);
    // One at a time, so that nothing typed is lost.
    const canOpen = canEdit && editing === null;

    const editor = editing && (
        <PartEditor
            key={`${editing.kind}-${editing.id}`}
            production={slug}
            character={character}
            kind={editing.kind}
            part={edited || undefined}
            onClose={() => setEditing(null)}
        />
    );
    const card = (part: DossierPart, index: number) =>
        part === edited ? (
            <div key={part.id ?? index}>{editor}</div>
        ) : (
            <PartCard
                key={part.id ?? index}
                title={partName(part, name)}
                isHidden={part.is_shared === false}
                onEdit={
                    canOpen
                        ? () => setEditing({ kind: part.kind, id: part.id })
                        : undefined
                }
            >
                <PartBody part={part} />
            </PartCard>
        );

    return (
        <>
            <Head title={name} />
            <CharactersTabs />
            <header className="flex flex-wrap items-center justify-between gap-3">
                <TextLink href={index(slug)}>{t('dossier.all')}</TextLink>
                <div className="flex flex-wrap items-center gap-2">
                    {canPreview && (
                        <Button variant="outline" asChild>
                            <Link
                                href={show(place, {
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
                    <Button variant="outline" asChild>
                        <a
                            href={print.url(
                                { production: slug, document: 'dossier' },
                                {
                                    query: {
                                        character: id,
                                        // Nothing else is there to print.
                                        ...(isOnlyPlanned ? { hidden: 1 } : {}),
                                    },
                                },
                            )}
                        >
                            {t('print.title')}
                        </a>
                    </Button>
                    {canOpen && hidden.length > 0 && (
                        <ConfirmDialog
                            title={t('dossier.share_title', { name })}
                            description={t('dossier.share_parts', {
                                parts: hidden
                                    .map((part) => partName(part, name))
                                    .join(', '),
                            })}
                            confirmLabel={t('common.share')}
                            confirmVariant="default"
                            onConfirm={() =>
                                router.put(
                                    share(place),
                                    { parts: hidden.map((part) => part.id!) },
                                    planVisit,
                                )
                            }
                        >
                            <Button variant="outline">
                                {t('dossier.share')}
                            </Button>
                        </ConfirmDialog>
                    )}
                    {canEdit && (
                        <CharacterMenu
                            production={slug}
                            character={character}
                        />
                    )}
                </div>
            </header>
            <ClosedNotice />
            <div className="flex flex-wrap items-center gap-4 md:gap-5">
                <Face
                    name={name}
                    kind={character.kind}
                    portrait={character.portrait}
                    size="large"
                />
                <div className="min-w-0 flex-1 basis-40">
                    <h1 className="font-serif text-title-mobile font-semibold break-words md:text-title">
                        {name}
                    </h1>
                    <p className="text-muted">
                        {[
                            t(`character_kind.${character.kind}`),
                            ...character.aliases,
                        ].join(' · ')}
                    </p>
                </div>
            </div>
            <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                <div className="grid min-w-0 gap-4">
                    {editing && !edited && editor}
                    {parts.map(card)}
                    {parts.length === 0 && !editing && (
                        <p className="text-muted">{t('dossier.empty')}</p>
                    )}
                    {canOpen && (
                        <section className="grid gap-3 rounded-lg border border-dashed p-4">
                            <h2 className="font-serif text-lg font-semibold">
                                {t('dossier.add_part')}
                            </h2>
                            <div className="flex flex-wrap gap-2">
                                {missingKinds(parts).map((kind) => (
                                    <Button
                                        key={kind}
                                        variant="outline"
                                        className="px-3 font-normal"
                                        onClick={() => setEditing({ kind })}
                                    >
                                        <Plus aria-hidden="true" />
                                        {kindName(kind, name)}
                                    </Button>
                                ))}
                            </div>
                        </section>
                    )}
                </div>
                <div className="grid min-w-0 gap-4">
                    <Notes
                        key={id}
                        production={slug}
                        character={id}
                        notes={notes}
                    />
                    <Images
                        production={slug}
                        character={character}
                        images={images}
                        canEdit={canEdit}
                    />
                    <InPlay production={slug} play={play} />
                    <Belongs production={slug} play={play} />
                    <RelationsCard
                        production={slug}
                        character={id}
                        relations={relations}
                        people={people}
                        canEdit={canEdit}
                    />
                </div>
            </div>
        </>
    );
}
