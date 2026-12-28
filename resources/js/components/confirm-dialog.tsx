import type { ReactNode } from 'react';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

/** Asks before something is removed. Opens from its child, or with `open`. */
export default function ConfirmDialog({
    title,
    description,
    onConfirm,
    confirmLabel = t('common.remove'),
    confirmVariant = 'destructive',
    open,
    onOpenChange,
    children,
}: {
    title: string;
    description: string;
    onConfirm: () => void;
    confirmLabel?: string;
    confirmVariant?: 'destructive' | 'default';
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
    children?: ReactNode;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {children && <DialogTrigger asChild>{children}</DialogTrigger>}
            <DialogContent>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="outline">{t('common.cancel')}</Button>
                    </DialogClose>
                    <DialogClose asChild>
                        <Button variant={confirmVariant} onClick={onConfirm}>
                            {confirmLabel}
                        </Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
