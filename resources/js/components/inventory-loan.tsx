import type { ReactNode } from 'react';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import type { InventoryLoan } from '@/types';

/** To whom, how many and until when. */
export function LoanFields({
    loan,
    max,
    errors,
}: {
    loan?: InventoryLoan;
    /** How many there are. */
    max: number;
    errors: Record<string, string>;
}) {
    return (
        <>
            {max > 1 ? (
                <QuantityField
                    value={loan?.quantity ?? 1}
                    max={max}
                    error={errors.quantity}
                />
            ) : (
                <input type="hidden" name="quantity" value="1" />
            )}
            <Field
                name="borrower_name"
                label={t('inventory.lend_to')}
                error={errors.borrower_name}
            >
                <Input
                    id="borrower_name"
                    name="borrower_name"
                    maxLength={100}
                    defaultValue={loan?.borrower_name}
                    autoComplete="off"
                    required
                />
            </Field>
            <Field
                name="borrower_phone"
                label={t('inventory.phone')}
                error={errors.borrower_phone}
            >
                <Input
                    id="borrower_phone"
                    name="borrower_phone"
                    type="tel"
                    maxLength={50}
                    defaultValue={loan?.borrower_phone ?? ''}
                    autoComplete="off"
                />
            </Field>
            <Field
                name="return_by"
                label={t('inventory.return_by')}
                error={errors.return_by}
            >
                <Input
                    id="return_by"
                    name="return_by"
                    type="date"
                    defaultValue={loan?.return_by ?? ''}
                />
            </Field>
        </>
    );
}

/** How many of it. */
export function QuantityField({
    value,
    max,
    error,
}: {
    value: number;
    max: number;
    error?: string;
}) {
    return (
        <Field name="quantity" label={t('inventory.how_many')} error={error}>
            <Input
                id="quantity"
                name="quantity"
                type="number"
                inputMode="numeric"
                min={1}
                max={max}
                defaultValue={value}
                required
                className="w-28"
            />
        </Field>
    );
}

/** Lends something, or changes what was agreed. */
export default function InventoryLend({
    name,
    max,
    loan,
    form,
    trigger,
}: {
    name: string;
    max: number;
    loan?: InventoryLoan;
    form: { action: string; method: 'get' | 'post' };
    trigger: ReactNode;
}) {
    return (
        <FormDialog
            title={name}
            submitLabel={loan ? undefined : t('inventory.lend')}
            trigger={trigger}
            form={form}
            fields={(errors) => (
                <LoanFields loan={loan} max={max} errors={errors} />
            )}
        />
    );
}
