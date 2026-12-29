import { useState } from 'react';
import Field from '@/components/field';
import { Input, Select, Textarea } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { amount, cents, statusLabel, statuses, ways } from '@/lib/work';
import type { Acquire, Work, WorkKind, WorkOwner } from '@/types';

/** Typed in euros, sent in cents. What is no amount is refused there. */
export function MoneyInput({
    name,
    value,
}: {
    name: string;
    value: number | null | undefined;
}) {
    const [text, setText] = useState(amount(value));

    return (
        <>
            <Input
                id={name}
                inputMode="decimal"
                value={text}
                onChange={({ target }) => setText(target.value)}
            />
            <input
                type="hidden"
                name={name}
                value={text.trim() === '' ? '' : (cents(text) ?? text)}
            />
        </>
    );
}

/** The fields that all work shares. */
export default function WorkFields({
    kind,
    work,
    members,
    hasCosts,
    previousOwner = null,
    hasOwner = true,
    onOwner,
    errors,
}: {
    kind: WorkKind;
    work?: Partial<Work> & { acquire?: Acquire | null };
    members: WorkOwner[];
    hasCosts: boolean;
    /** Did it before, so comes first. */
    previousOwner?: number | null;
    /** Off when it can only be for oneself. */
    hasOwner?: boolean;
    onOwner?: (id: number | null) => void;
    errors: Record<string, string>;
}) {
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <Field
                    name="status"
                    label={t('work.status')}
                    error={errors.status}
                >
                    {/* Taking something from the inventory changes it. */}
                    <Select
                        key={work?.status}
                        id="status"
                        name="status"
                        defaultValue={work?.status ?? statuses[kind][0]}
                    >
                        {statuses[kind].map((status) => (
                            <option key={status} value={status}>
                                {statusLabel(kind, status)}
                            </option>
                        ))}
                    </Select>
                </Field>
                {hasOwner && (
                    <Field
                        name="owner_member_id"
                        label={t('work.owner')}
                        error={errors.owner_member_id}
                    >
                        <Select
                            id="owner_member_id"
                            name="owner_member_id"
                            defaultValue={work?.owner_member_id ?? ''}
                            onChange={({ target }) =>
                                onOwner?.(Number(target.value) || null)
                            }
                        >
                            <option value="">{t('work.nobody')}</option>
                            {[
                                ...members.filter(
                                    ({ id }) => id === previousOwner,
                                ),
                                ...members.filter(
                                    ({ id }) => id !== previousOwner,
                                ),
                            ].map(({ id, display_name }) => (
                                <option key={id} value={id}>
                                    {id === previousOwner
                                        ? t('work.did_before', {
                                              name: display_name,
                                          })
                                        : display_name}
                                </option>
                            ))}
                        </Select>
                    </Field>
                )}
                {kind !== 'cue' && kind !== 'task' && (
                    <Field
                        name="acquire"
                        label={t('work.acquire')}
                        error={errors.acquire}
                    >
                        <Select
                            id="acquire"
                            name="acquire"
                            defaultValue={work?.acquire ?? ''}
                        >
                            <option value="">{t('work.unknown')}</option>
                            {ways.map((way) => (
                                <option key={way} value={way}>
                                    {t(`acquire.${way}`)}
                                </option>
                            ))}
                        </Select>
                    </Field>
                )}
                <Field
                    name="due_date"
                    label={t('work.due')}
                    error={errors.due_date}
                >
                    <Input
                        id="due_date"
                        name="due_date"
                        type="date"
                        defaultValue={work?.due_date ?? ''}
                    />
                </Field>
                {hasCosts && kind !== 'cue' && (
                    <Field
                        name="cost_cents"
                        label={t('work.cost')}
                        error={errors.cost_cents}
                    >
                        <MoneyInput
                            name="cost_cents"
                            value={work?.cost_cents}
                        />
                    </Field>
                )}
            </div>
            <Field name="note" label={t('work.note')} error={errors.note}>
                <Textarea
                    id="note"
                    name="note"
                    defaultValue={work?.note ?? ''}
                />
            </Field>
        </>
    );
}
