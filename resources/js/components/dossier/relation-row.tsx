import { Pencil } from 'lucide-react';
import HiddenPill from '@/components/dossier/hidden-pill';
import { RelationSample } from '@/components/dossier/relation-line';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { atMoment, changes } from '@/lib/relations';
import type { Relation } from '@/types';

/** A relation in words: how it begins and, when that is different, ends. */
export default function RelationRow({
    title,
    relation,
    onEdit,
}: {
    title: string;
    relation: Relation;
    onEdit?: () => void;
}) {
    return (
        <li className="flex items-start gap-2 py-2.5">
            <div className="grid min-w-0 flex-1 gap-1">
                <p className="font-semibold break-words">{title}</p>
                {(changes(relation) ? [false, true] : [false]).map((isEnd) => {
                    const { kind, label } = atMoment(relation, isEnd);

                    return (
                        <p
                            key={String(isEnd)}
                            className="flex items-center gap-2"
                        >
                            <RelationSample kind={kind} />
                            <span className="min-w-0 break-words">
                                <span className="sr-only">
                                    {[
                                        t(
                                            isEnd
                                                ? 'relation.end'
                                                : 'relation.start',
                                        ),
                                        t(`relation_kind.${kind}`),
                                        '',
                                    ].join(': ')}
                                </span>
                                {label}
                            </span>
                        </p>
                    );
                })}
                {relation.is_shared === false && (
                    <p>
                        <HiddenPill />
                    </p>
                )}
            </div>
            {onEdit && (
                <Button
                    variant="ghost"
                    size="icon"
                    className="-my-1 -mr-2.5"
                    title={t('common.edit')}
                    aria-label={t('relation.edit_of', { names: title })}
                    onClick={onEdit}
                >
                    <Pencil aria-hidden="true" />
                </Button>
            )}
        </li>
    );
}
