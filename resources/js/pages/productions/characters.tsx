import { Head, Link, usePage } from '@inertiajs/react';
import CharacterDialog from '@/components/character-dialog';
import CharactersTabs from '@/components/characters-tabs';
import CharacterMenu from '@/components/dossier/character-menu';
import Face from '@/components/dossier/face';
import { Traits } from '@/components/dossier/part-body';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { show } from '@/routes/productions/characters';
import type { DossierCard } from '@/types';

/** Who the characters are, one card each. */
export default function Characters({
    characters,
}: {
    characters: DossierCard[];
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug, can } = production;

    return (
        <>
            <Head title={t('characters.title')} />
            <PageHeader
                title={t('characters.title')}
                subtitle={production.name}
            >
                {can.edit_script && (
                    <CharacterDialog
                        production={slug}
                        trigger={<Button>{t('characters.add')}</Button>}
                    />
                )}
            </PageHeader>
            <CharactersTabs />
            {characters.length === 0 && (
                <p className="text-muted">{t('characters.empty')}</p>
            )}
            <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                {characters.map((character) => (
                    <Card
                        key={character.id}
                        production={slug}
                        character={character}
                        canEdit={can.edit_script && !production.closed_on}
                    />
                ))}
            </ul>
        </>
    );
}

function Card({
    production,
    character,
    canEdit,
}: {
    production: string;
    character: DossierCard;
    canEdit: boolean;
}) {
    const { id, name, kind, portrait, summary, traits, parts, players } =
        character;

    return (
        <li className="relative flex min-w-0 flex-col gap-3 rounded-lg border bg-surface p-4 focus-within:bg-soft hover:bg-soft">
            <div className="flex items-center gap-3">
                <Face name={name} kind={kind} portrait={portrait} />
                <div className="min-w-0 flex-1">
                    <h2 className="font-serif text-lg font-semibold break-words">
                        <Link
                            href={show({ production, character: id })}
                            className="after:absolute after:inset-0 after:rounded-lg"
                        >
                            {name}
                        </Link>
                    </h2>
                    <p className="text-muted">{t(`character_kind.${kind}`)}</p>
                </div>
                {canEdit && (
                    <CharacterMenu
                        production={production}
                        character={character}
                        className="relative z-1 self-start"
                    />
                )}
            </div>
            {summary && <p className="break-words">{summary}</p>}
            <Traits traits={traits} />
            <p className="mt-auto flex justify-between gap-3 border-t border-soft pt-2.5 text-small text-muted">
                <span className="min-w-0 truncate">
                    {players.length > 0
                        ? players.join(', ')
                        : t('dossier.no_player')}
                </span>
                <span className="shrink-0">
                    {parts === 0
                        ? t('dossier.empty')
                        : parts === 1
                          ? t('dossier.parts_one')
                          : t('dossier.parts_many', { count: parts })}
                </span>
            </p>
        </li>
    );
}
