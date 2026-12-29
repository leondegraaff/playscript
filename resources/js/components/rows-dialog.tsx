import { useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { TaskPeriod } from '@/types';

type Row = Partial<TaskPeriod> & { name: string };

/** Names under each other, that are saved together: groups or periods. */
export default function RowsDialog({
    title,
    addLabel,
    url,
    rows,
    hasDates = false,
    onClose,
}: {
    title: string;
    addLabel: string;
    url: string;
    rows: Row[];
    hasDates?: boolean;
    onClose: () => void;
}) {
    const empty: Row = hasDates
        ? { name: '', start_date: '', end_date: '' }
        : { name: '' };
    const form = useForm<{ rows: Row[]; removed: number[] }>({
        rows: rows.length > 0 ? rows : [empty],
        removed: [],
    });
    // Rows that go shift the others, so each has a key of its own.
    const [keys, setKeys] = useState(() => form.data.rows.map((_, i) => i));
    const next = useRef(keys.length);
    const errors = form.errors as Record<string, string | undefined>;
    const change = (index: number, part: Partial<Row>) =>
        form.setData(
            'rows',
            form.data.rows.map((row, i) =>
                i === index ? { ...row, ...part } : row,
            ),
        );
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(url, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: onClose,
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent
                aria-describedby={undefined}
                className={cn(hasDates && 'sm:max-w-2xl')}
            >
                <DialogTitle>{title}</DialogTitle>
                <form onSubmit={submit} className="grid gap-5">
                    <ul className="grid gap-3 max-sm:gap-5">
                        {form.data.rows.map((row, index) => {
                            const fields = [
                                ['name', t('field.name')],
                                ...(hasDates
                                    ? [
                                          ['start_date', t('timeline.start')],
                                          ['end_date', t('timeline.end')],
                                      ]
                                    : []),
                            ] as ['name' | 'start_date' | 'end_date', string][];

                            return (
                                <li
                                    key={keys[index]}
                                    className={cn(
                                        'grid grid-cols-[1fr_auto] items-end gap-x-2 gap-y-2',
                                        hasDates &&
                                            'sm:grid-cols-[1fr_auto_auto_auto]',
                                    )}
                                >
                                    {fields.map(([field, label]) => {
                                        const id = `rows.${index}.${field}`;

                                        return (
                                            <div
                                                key={field}
                                                className={cn(
                                                    'grid gap-1',
                                                    field !== 'name' &&
                                                        'max-sm:col-span-2',
                                                )}
                                            >
                                                <Label
                                                    htmlFor={id}
                                                    className={cn(
                                                        index > 0 &&
                                                            'sm:sr-only',
                                                    )}
                                                >
                                                    {label}
                                                </Label>
                                                <Input
                                                    id={id}
                                                    type={
                                                        field === 'name'
                                                            ? 'text'
                                                            : 'date'
                                                    }
                                                    maxLength={
                                                        field === 'name'
                                                            ? 50
                                                            : undefined
                                                    }
                                                    required={field === 'name'}
                                                    value={row[field] ?? ''}
                                                    onChange={({ target }) =>
                                                        change(index, {
                                                            [field]:
                                                                target.value,
                                                        })
                                                    }
                                                />
                                            </div>
                                        );
                                    })}
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className={cn(
                                            hasDates &&
                                                'max-sm:col-start-2 max-sm:row-start-1',
                                        )}
                                        aria-label={t('common.remove_name', {
                                            name: row.name || t('field.name'),
                                        })}
                                        onClick={() => {
                                            form.setData({
                                                rows: form.data.rows.filter(
                                                    (_, i) => i !== index,
                                                ),
                                                removed: [
                                                    ...form.data.removed,
                                                    ...(row.id ? [row.id] : []),
                                                ],
                                            });
                                            setKeys(
                                                keys.filter(
                                                    (_, i) => i !== index,
                                                ),
                                            );
                                            form.clearErrors();
                                        }}
                                    >
                                        <Trash2 aria-hidden="true" />
                                    </Button>
                                    <div className="col-span-full empty:hidden">
                                        <InputError
                                            message={fields
                                                .map(
                                                    ([field]) =>
                                                        errors[
                                                            `rows.${index}.${field}`
                                                        ],
                                                )
                                                .find(Boolean)}
                                        />
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                    <InputError message={errors.rows} />
                    <Button
                        type="button"
                        variant="outline"
                        className="justify-self-start"
                        onClick={() => {
                            form.setData('rows', [...form.data.rows, empty]);
                            setKeys([...keys, next.current++]);
                        }}
                    >
                        <Plus aria-hidden="true" />
                        {addLabel}
                    </Button>
                    <Button
                        disabled={form.processing}
                        className="justify-self-end"
                    >
                        {t('common.save')}
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}
