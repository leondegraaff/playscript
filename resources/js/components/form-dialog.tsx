import { Form } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { t } from '@/lib/i18n';

/** A form in a dialog that closes when it is saved. */
export default function FormDialog({
    title,
    submitLabel = t('common.save'),
    form,
    fields,
    trigger,
    open,
    onOpenChange,
    onSaved,
}: {
    title: string;
    submitLabel?: string;
    form: Pick<ComponentProps<typeof Form>, 'action' | 'method'>;
    fields: (errors: Record<string, string>) => ReactNode;
    trigger?: ReactNode;
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
    onSaved?: () => void;
}) {
    const [isOpen, setIsOpen] = useState(false);
    const change = onOpenChange ?? setIsOpen;

    return (
        <Dialog open={open ?? isOpen} onOpenChange={change}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}
            <DialogContent aria-describedby={undefined}>
                <DialogTitle>{title}</DialogTitle>
                <Form
                    {...form}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={() => {
                        change(false);
                        onSaved?.();
                    }}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            {fields(errors)}
                            <Button
                                disabled={processing}
                                className="justify-self-start"
                            >
                                {submitLabel}
                            </Button>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
