import { router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import Field from '@/components/field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input, Select } from '@/components/ui/input';
import { getJson } from '@/editor/request';
import { t } from '@/lib/i18n';
import { subjectOf } from '@/lib/inventory';
import { subjects as subjectsRoute } from '@/routes/productions/inventory';
import { store } from '@/routes/productions/inventory/uses';
import type { InventoryRow } from '@/types';

type Subject = { key: string; title: string };

/** Takes an item for the open production, for something in it or in general. */
export default function InventoryTake({
    item,
    production,
}: {
    item: InventoryRow;
    production: { slug: string; name: string };
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [subjects, setSubjects] = useState<Subject[]>([]);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [isBusy, setIsBusy] = useState(false);
    const [quantity, setQuantity] = useState('1');
    const [subject, setSubject] = useState('');

    const change = (open: boolean) => {
        setIsOpen(open);
        setErrors({});

        if (open) {
            // Without the list it can still be taken in general.
            getJson<{ subjects: Subject[] }>(
                subjectsRoute.url(production.slug),
            ).then(
                (answer) => setSubjects(answer.subjects),
                () => setSubjects([]),
            );
        }
    };
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.post(
            store(production.slug),
            {
                item_id: item.id,
                quantity,
                ...subjectOf(subject),
            },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsBusy(true),
                onFinish: () => setIsBusy(false),
                onError: setErrors,
                onSuccess: () => setIsOpen(false),
            },
        );
    };

    return (
        <Dialog open={isOpen} onOpenChange={change}>
            <DialogTrigger asChild>
                <Button variant="outline">
                    {t('inventory.use_in', { name: production.name })}
                </Button>
            </DialogTrigger>
            <DialogContent aria-describedby={undefined}>
                <DialogTitle className="pr-10 break-words">
                    {item.name}
                </DialogTitle>
                <form onSubmit={submit} className="grid gap-5">
                    <Field
                        name="quantity"
                        label={t('inventory.quantity')}
                        error={errors.quantity}
                    >
                        <Input
                            id="quantity"
                            name="quantity"
                            type="number"
                            min={1}
                            max={item.quantity}
                            value={quantity}
                            onChange={({ target }) => setQuantity(target.value)}
                            required
                        />
                    </Field>
                    {subjects.length > 0 && (
                        <Field name="subject" label={t('inventory.for')}>
                            <Select
                                id="subject"
                                name="subject"
                                value={subject}
                                onChange={({ target }) =>
                                    setSubject(target.value)
                                }
                            >
                                <option value="">
                                    {t('inventory.in_general')}
                                </option>
                                {subjects.map(({ key, title }) => (
                                    <option key={key} value={key}>
                                        {title}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                    )}
                    <InputError message={errors.subject_id} />
                    <Button disabled={isBusy} className="justify-self-start">
                        {t('inventory.use')}
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}
