import { router, useForm } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import ConfirmDialog from '@/components/confirm-dialog';
import PartCard from '@/components/dossier/part-card';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { planVisit } from '@/lib/visits';
import { destroy, update } from '@/routes/productions/character-notes';
import type { DossierNotes } from '@/types';

/** What the players write down, for themselves and for the director. */
export default function Notes({
    production,
    character,
    notes: { own, can_write: canWrite, players },
}: {
    production: string;
    character: number;
    notes: DossierNotes;
}) {
    return (
        <>
            {(canWrite || own !== null) && (
                <OwnNote
                    production={production}
                    character={character}
                    body={own}
                    canWrite={canWrite}
                />
            )}
            {players.length > 0 && (
                <PartCard title={t('note.of_players')}>
                    <dl className="grid gap-3">
                        {players.map(({ name, body }, index) => (
                            <div key={index}>
                                <dt className="text-caption text-muted">
                                    {name}
                                </dt>
                                <dd className="break-words whitespace-pre-line">
                                    {body}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </PartCard>
            )}
        </>
    );
}

function OwnNote({
    production,
    character,
    body,
    canWrite,
}: {
    production: string;
    character: number;
    body: string | null;
    canWrite: boolean;
}) {
    const place = { production, character };
    const { data, setData, put, processing, errors, isDirty, setDefaults } =
        useForm({ body: body ?? '' });

    return (
        <PartCard title={t('note.own')}>
            <p
                id="note-readers"
                className="flex items-center gap-1.5 text-caption text-muted"
            >
                <Eye className="size-3.5 shrink-0" aria-hidden="true" />
                {t('note.readers')}
            </p>
            {canWrite ? (
                <Textarea
                    aria-label={t('note.own')}
                    aria-describedby="note-readers"
                    rows={5}
                    maxLength={10000}
                    value={data.body}
                    onChange={({ target }) => setData('body', target.value)}
                />
            ) : (
                <p className="break-words whitespace-pre-line">{body}</p>
            )}
            <InputError message={errors.body} />
            <div className="flex flex-wrap gap-2 empty:hidden">
                {canWrite && (
                    <Button
                        variant="outline"
                        disabled={
                            processing || !isDirty || data.body.trim() === ''
                        }
                        onClick={() =>
                            put(update.url(place), {
                                ...planVisit,
                                onSuccess: () => setDefaults(),
                            })
                        }
                    >
                        {t('common.save')}
                    </Button>
                )}
                {body !== null && (
                    <ConfirmDialog
                        title={t('note.remove')}
                        description={t('common.irreversible')}
                        onConfirm={() =>
                            router.delete(destroy(place), {
                                ...planVisit,
                                onSuccess: () => {
                                    setData('body', '');
                                    setDefaults('body', '');
                                },
                            })
                        }
                    >
                        <Button variant="ghost">{t('common.remove')}</Button>
                    </ConfirmDialog>
                )}
            </div>
        </PartCard>
    );
}
