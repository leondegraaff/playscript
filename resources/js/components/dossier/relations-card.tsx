import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import PartCard from '@/components/dossier/part-card';
import RelationDialog from '@/components/dossier/relation-dialog';
import RelationRow from '@/components/dossier/relation-row';
import RelationWeb from '@/components/dossier/relation-web';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { around, atMoment, otherOf } from '@/lib/relations';
import { show } from '@/routes/productions/characters';
import { index } from '@/routes/productions/relations';
import type { DossierPerson, Relation } from '@/types';

/** What this character is to the others. */
export default function RelationsCard({
    production,
    character,
    relations,
    people,
    canEdit,
}: {
    production: string;
    character: number;
    /** Only those of this character. */
    relations: Relation[];
    people: DossierPerson[];
    canEdit: boolean;
}) {
    const [open, setOpen] = useState<Relation | 'new' | null>(null);
    const names = new Map(people.map(({ id, name }) => [id, name]));
    const others = [
        ...new Set(relations.map((relation) => otherOf(relation, character))),
    ];

    if (relations.length === 0 && (!canEdit || people.length < 2)) {
        return null;
    }

    return (
        <PartCard title={t('characters.relations')}>
            {relations.length > 0 && (
                <>
                    <RelationWeb
                        label={t('relation.web')}
                        people={people.filter(
                            ({ id }) => id === character || others.includes(id),
                        )}
                        lines={relations.map((relation, key) => ({
                            key,
                            a: relation.a,
                            b: relation.b,
                            kind: atMoment(relation, false).kind,
                            text: '',
                        }))}
                        arrangeFor={() => around(character, others)}
                        hasWords={false}
                        size="small"
                        onPick={(id) =>
                            id !== character &&
                            router.visit(show({ production, character: id }))
                        }
                        className={others.length > 2 ? 'h-56' : 'h-36'}
                    />
                    <ul className="divide-y-1 divide-soft">
                        {relations.map((relation, key) => (
                            <RelationRow
                                key={key}
                                title={
                                    names.get(otherOf(relation, character)) ??
                                    ''
                                }
                                relation={relation}
                                onEdit={
                                    canEdit
                                        ? () => setOpen(relation)
                                        : undefined
                                }
                            />
                        ))}
                    </ul>
                </>
            )}
            <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                {canEdit && (
                    <Button variant="outline" onClick={() => setOpen('new')}>
                        <Plus aria-hidden="true" />
                        {t('relation.add')}
                    </Button>
                )}
                {relations.length > 0 && (
                    <TextLink href={index(production)}>
                        {t('relation.all')}
                    </TextLink>
                )}
            </div>
            {open && (
                <RelationDialog
                    production={production}
                    people={people}
                    relation={open === 'new' ? undefined : open}
                    from={character}
                    onClose={() => setOpen(null)}
                />
            )}
        </PartCard>
    );
}
