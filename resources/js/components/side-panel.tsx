import type { ReactNode } from 'react';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

/** One thing out of a list, beside that list. On a phone it is the screen. */
export default function SidePanel({
    title,
    isWide = false,
    onClose,
    children,
}: {
    title: string;
    isWide?: boolean;
    onClose: () => void;
    children: ReactNode;
}) {
    return (
        <Dialog open onOpenChange={(isOpen) => !isOpen && onClose()}>
            <DialogContent
                aria-describedby={undefined}
                className={cn(
                    'top-0 right-0 left-auto flex h-dvh max-h-none max-w-full translate-x-0 translate-y-0 flex-col gap-5 overflow-y-auto rounded-none border-y-0 border-r-0',
                    isWide ? 'sm:max-w-2xl' : 'sm:max-w-md',
                )}
            >
                <DialogTitle className="pr-10 break-words">{title}</DialogTitle>
                {children}
            </DialogContent>
        </Dialog>
    );
}
