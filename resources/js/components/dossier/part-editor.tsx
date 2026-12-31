import { router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import ContentFields from '@/components/dossier/content-fields';
import HiddenPill from '@/components/dossier/hidden-pill';
import PartBody from '@/components/dossier/part-body';
import ShareChoice from '@/components/dossier/share-choice';
import Field from '@/components/field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { emptyContent, kindName } from '@/lib/dossier';
import { t } from '@/lib/i18n';
import { destroy, update } from '@/routes/productions/character-parts';
import type { DossierCharacter, DossierKind, DossierPart } from '@/types';

/** One part, opened where it stands. */
export default function PartEditor({
    production,
    character: { id: character, name },
    kind,
    part,
    onClose,
}: {
    production: string;
    character: DossierCharacter;
    kind: DossierKind;
    /** As it is on the server now; nothing when it is new, or gone. */
    part: DossierPart | undefined;
    onClose: () => void;
}) {
    // What the writer saw when this was opened.
    const [seen, setSeen] = useState(part);
    const [title, setTitle] = useState(part?.title ?? '');
    const [content, setContent] = useState(
        () => part?.content ?? emptyContent(kind),
    );
    const [isShared, setIsShared] = useState(part?.is_shared ?? false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [isBusy, setIsBusy] = useState(false);
    const isConflict = Boolean(errors.version);
    // After a conflict the other text is on the screen, so that one counts.
    const base = isConflict ? part : seen;
    const heading = kindName(kind, name);

    const save = (event: FormEvent) => {
        event.preventDefault();
        setSeen(base);
        setIsBusy(true);
        router.put(
            update.url({ production, character }),
            {
                kind,
                id: base?.id ?? null,
                version: base?.version ?? null,
                title: kind === 'custom' ? title : null,
                content,
                is_shared: isShared,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: onClose,
                onError: setErrors,
                onFinish: () => setIsBusy(false),
            },
        );
    };

    const remove = () =>
        router.delete(destroy.url({ production, character, part: base!.id! }), {
            data: { version: base!.version },
            preserveScroll: true,
            preserveState: true,
            onSuccess: onClose,
            onError: (refused) => {
                setErrors(refused);
                toast.error(Object.values(refused)[0]);
            },
        });

    return (
        <form
            onSubmit={save}
            aria-label={heading}
            className="grid min-w-0 gap-4 rounded-lg border bg-surface p-4"
        >
            <h2 className="font-serif text-lg font-semibold break-words">
                {heading}
            </h2>
            {isConflict && (
                <div className="grid gap-3">
                    <InputError message={errors.version} />
                    {part && (
                        <section className="grid gap-2 rounded-md border border-soft bg-paper p-3">
                            <h3 className="text-caption font-semibold text-muted">
                                {t('dossier.new_text')}
                            </h3>
                            {part.title && (
                                <p className="font-semibold">{part.title}</p>
                            )}
                            <PartBody part={part} />
                        </section>
                    )}
                    <h3 className="text-caption font-semibold text-muted">
                        {t('dossier.your_text')}
                    </h3>
                </div>
            )}
            {kind === 'custom' && (
                <Field
                    name="part-title"
                    label={t('dossier.heading')}
                    error={errors.title}
                >
                    <Input
                        id="part-title"
                        value={title}
                        maxLength={100}
                        onChange={({ target }) => setTitle(target.value)}
                    />
                </Field>
            )}
            <ContentFields
                kind={kind}
                heading={heading}
                content={content}
                errors={errors}
                onChange={(change) => setContent({ ...content, ...change })}
            />
            <InputError message={errors.is_shared ?? errors.content} />
            <div className="flex flex-wrap items-center justify-between gap-3">
                {kind === 'secret' ? (
                    <HiddenPill />
                ) : (
                    <ShareChoice isShared={isShared} onChange={setIsShared} />
                )}
                <div className="flex flex-wrap gap-2">
                    {base && (
                        <ConfirmDialog
                            title={t('dossier.remove_part', {
                                name: base.title ?? heading,
                            })}
                            description={t('common.irreversible')}
                            onConfirm={remove}
                        >
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                title={t('common.remove')}
                                aria-label={t('dossier.remove_part', {
                                    name: base.title ?? heading,
                                })}
                            >
                                <Trash2 aria-hidden="true" />
                            </Button>
                        </ConfirmDialog>
                    )}
                    <Button type="button" variant="outline" onClick={onClose}>
                        {t('common.cancel')}
                    </Button>
                    <Button disabled={isBusy}>{t('common.save')}</Button>
                </div>
            </div>
        </form>
    );
}
