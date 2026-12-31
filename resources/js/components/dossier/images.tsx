import { router } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import PartCard from '@/components/dossier/part-card';
import ShareChoice from '@/components/dossier/share-choice';
import Field from '@/components/field';
import { PhotoButton } from '@/components/photo';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { planVisit } from '@/lib/visits';
import { destroy, store, update } from '@/routes/productions/character-images';
import type { DossierCharacter, DossierImage } from '@/types';

/** As App\Http\Controllers\CharacterImageController. */
const MOST = 12;

export default function Images({
    production,
    character: { id, name },
    images,
    canEdit,
}: {
    production: string;
    character: DossierCharacter;
    images: DossierImage[];
    canEdit: boolean;
}) {
    const [open, setOpen] = useState<DossierImage | null>(null);
    const place = { production, character: id };

    if (images.length === 0 && !canEdit) {
        return null;
    }

    return (
        <PartCard title={t('dossier.images')}>
            {images.length > 0 && (
                <ul className="grid grid-cols-3 gap-2">
                    {images.map((image) => (
                        <li key={image.url} className="relative">
                            <button
                                type="button"
                                aria-label={
                                    image.caption ??
                                    t('dossier.image', { name })
                                }
                                onClick={() => setOpen(image)}
                                className={cn(
                                    'block aspect-4/3 w-full overflow-hidden rounded-md border',
                                    image.is_shared === false &&
                                        'border-dashed',
                                )}
                            >
                                <img
                                    src={image.url}
                                    alt=""
                                    loading="lazy"
                                    className="size-full object-cover"
                                />
                            </button>
                            {image.is_shared === false && (
                                <span className="pointer-events-none absolute right-1.5 bottom-1.5 rounded-sm bg-paper p-1">
                                    <Lock
                                        className="size-3.5"
                                        role="img"
                                        aria-label={t('dossier.hidden')}
                                    />
                                </span>
                            )}
                        </li>
                    ))}
                </ul>
            )}
            {canEdit && images.length < MOST && (
                <div>
                    <PhotoButton url={store.url(place)} />
                </div>
            )}
            {open && (
                <ImageDialog
                    key={open.url}
                    name={name}
                    image={open}
                    canEdit={canEdit}
                    address={{ ...place, image: open.id ?? 0 }}
                    onClose={() => setOpen(null)}
                />
            )}
        </PartCard>
    );
}

function ImageDialog({
    name,
    image,
    canEdit,
    address,
    onClose,
}: {
    name: string;
    image: DossierImage;
    canEdit: boolean;
    address: Parameters<typeof update>[0];
    onClose: () => void;
}) {
    const [caption, setCaption] = useState(image.caption ?? '');
    const [isShared, setIsShared] = useState(image.is_shared ?? false);
    const [isPortrait, setIsPortrait] = useState(image.is_portrait ?? false);
    const visit = { ...planVisit, onSuccess: onClose };
    const save = (event: FormEvent) => {
        event.preventDefault();
        router.patch(
            update(address),
            { caption, is_shared: isShared, is_portrait: isPortrait },
            visit,
        );
    };

    return (
        <Dialog open onOpenChange={onClose}>
            <DialogContent
                aria-describedby={undefined}
                className="max-h-[92dvh] overflow-y-auto sm:max-w-2xl"
            >
                <DialogTitle className="pr-8 break-words">
                    {(!canEdit && image.caption) ||
                        t('dossier.image', { name })}
                </DialogTitle>
                <img
                    src={image.url}
                    alt={image.caption ?? t('dossier.image', { name })}
                    className="mx-auto max-h-[60dvh] rounded-md"
                />
                {canEdit && (
                    <form onSubmit={save} className="grid gap-4">
                        <Field name="caption" label={t('dossier.caption')}>
                            <Input
                                id="caption"
                                maxLength={150}
                                value={caption}
                                onChange={({ target }) =>
                                    setCaption(target.value)
                                }
                            />
                        </Field>
                        <div className="flex items-center gap-2">
                            <Switch
                                label={t('dossier.portrait')}
                                checked={isPortrait}
                                onCheckedChange={setIsPortrait}
                            />
                            <span aria-hidden="true">
                                {t('dossier.portrait')}
                            </span>
                        </div>
                        <ShareChoice
                            isShared={isShared}
                            onChange={setIsShared}
                        />
                        <div className="flex justify-between gap-2">
                            <ConfirmDialog
                                title={t('dossier.remove_image')}
                                description={t('common.irreversible')}
                                onConfirm={() =>
                                    router.delete(destroy(address), visit)
                                }
                            >
                                <Button type="button" variant="destructive">
                                    {t('common.remove')}
                                </Button>
                            </ConfirmDialog>
                            <Button>{t('common.save')}</Button>
                        </div>
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}
