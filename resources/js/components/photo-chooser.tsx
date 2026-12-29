import type { ReactNode } from 'react';
import { PhotoInput } from '@/components/photo';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** On a phone also straight from the camera. */
export default function PhotoChooser({
    isBusy,
    onChoose,
}: {
    isBusy: boolean;
    onChoose: (file: File) => void;
}) {
    const button = (label: ReactNode, hasCamera: boolean) => (
        <Button
            variant="outline"
            asChild
            className={cn(
                'cursor-pointer has-focus-visible:outline-2',
                hasCamera && 'pointer-fine:hidden',
                isBusy && 'pointer-events-none opacity-50',
            )}
        >
            <label>
                {label}
                <PhotoInput
                    isBusy={isBusy}
                    hasCamera={hasCamera}
                    onChoose={onChoose}
                />
            </label>
        </Button>
    );

    return (
        <>
            {button(t('inventory.photo_take'), true)}
            {button(t('inventory.photo_choose'), false)}
        </>
    );
}
