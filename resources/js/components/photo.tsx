import { router } from '@inertiajs/react';
import { ImagePlus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const LONGEST_SIDE = 1600;

/** A photo from a phone is larger than any page needs. */
async function shrink(file: File, longestSide: number): Promise<Blob> {
    const image = await createImageBitmap(file);
    const scale = Math.min(
        1,
        longestSide / Math.max(image.width, image.height),
    );
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(image.width * scale);
    canvas.height = Math.round(image.height * scale);
    canvas
        .getContext('2d')!
        .drawImage(image, 0, 0, canvas.width, canvas.height);

    return new Promise((resolve, reject) =>
        canvas.toBlob(
            (blob) => (blob ? resolve(blob) : reject(new Error('empty'))),
            'image/jpeg',
            0.85,
        ),
    );
}

export const smallPhoto = async (
    file: File,
    longestSide = LONGEST_SIDE,
): Promise<File> =>
    new File([await shrink(file, longestSide)], 'photo.jpg', {
        type: 'image/jpeg',
    });

const THUMB_SIDE = 320;

/** For a list with many: the photo, and a very small one. */
export const photoWithThumb = async (file: File) => ({
    photo: await smallPhoto(file),
    thumb: await smallPhoto(file, THUMB_SIDE),
});

/** Sends a chosen photo, made smaller first. */
function usePhotoUpload(url: string) {
    const [isBusy, setIsBusy] = useState(false);

    const upload = async (file: File) => {
        setIsBusy(true);

        try {
            router.post(
                url,
                { photo: await smallPhoto(file) },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    preserveState: true,
                    onError: (errors) => toast.error(Object.values(errors)[0]),
                    onFinish: () => setIsBusy(false),
                },
            );
        } catch {
            toast.error(t('photo.failed'));
            setIsBusy(false);
        }
    };

    return { upload, isBusy };
}

/** The hidden field that opens the photos of the device. */
export function PhotoInput({
    isBusy,
    hasCamera = false,
    onChoose,
}: {
    isBusy: boolean;
    /** Opens the camera instead. */
    hasCamera?: boolean;
    onChoose: (file: File) => void;
}) {
    return (
        <input
            type="file"
            accept="image/jpeg,image/png,image/webp"
            capture={hasCamera ? 'environment' : undefined}
            className="sr-only"
            disabled={isBusy}
            onChange={({ target }) => {
                const file = target.files?.[0];
                target.value = '';

                if (file) {
                    onChoose(file);
                }
            }}
        />
    );
}

/** A button that adds one more photo. */
export function PhotoButton({ url }: { url: string }) {
    const { upload, isBusy } = usePhotoUpload(url);

    return (
        <Button
            variant="outline"
            asChild
            className={cn(
                'cursor-pointer has-focus-visible:outline-2',
                isBusy && 'pointer-events-none opacity-50',
            )}
        >
            <label>
                {t('photo.add')}
                <PhotoInput
                    isBusy={isBusy}
                    onChoose={(file) => void upload(file)}
                />
            </label>
        </Button>
    );
}

/** A photo with, for whoever may, the buttons to change it. */
export default function Photo({
    name,
    url,
    tag,
    canEdit,
    className,
}: {
    name: string;
    /** Where the photo is read, stored and removed. */
    url: string;
    /** Changes with every new photo; null when there is none. */
    tag: string | null;
    canEdit: boolean;
    className?: string;
}) {
    const { upload, isBusy } = usePhotoUpload(url);

    return (
        <div className={cn('flex flex-col gap-1', className)}>
            {tag && (
                <img
                    src={`${url}?${tag}`}
                    alt={t('photo.of', { name })}
                    loading="lazy"
                    className="aspect-4/3 w-full rounded-md border object-cover"
                />
            )}
            {canEdit && (
                <div className="flex gap-1">
                    <label
                        title={t(tag ? 'photo.change' : 'photo.add')}
                        className={cn(
                            'flex min-h-11 flex-1 cursor-pointer items-center justify-center gap-2 rounded-md px-2 text-center text-small hover:bg-soft has-focus-visible:outline-2',
                            !tag && 'aspect-4/3 border border-dashed',
                            isBusy && 'pointer-events-none opacity-50',
                        )}
                    >
                        <ImagePlus className="size-4" aria-hidden="true" />
                        <span className="sr-only">
                            {t(tag ? 'photo.change' : 'photo.add')}: {name}
                        </span>
                        <PhotoInput
                            isBusy={isBusy}
                            onChoose={(file) => void upload(file)}
                        />
                    </label>
                    {tag && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            title={t('photo.remove')}
                            aria-label={`${t('photo.remove')}: ${name}`}
                            onClick={() =>
                                router.delete(url, {
                                    preserveScroll: true,
                                    preserveState: true,
                                    onError: (errors) =>
                                        toast.error(Object.values(errors)[0]),
                                })
                            }
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    )}
                </div>
            )}
        </div>
    );
}
