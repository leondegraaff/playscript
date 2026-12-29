import type { ReactNode } from 'react';
import { useState } from 'react';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { QuantityField } from '@/components/inventory-loan';
import Tick from '@/components/tick';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';

/** It is back where it belongs, whole or not. */
export default function InventoryReturn({
    name,
    quantity,
    isBroken = false,
    url,
    outKey,
    trigger,
}: {
    name: string;
    /** How many were away. */
    quantity: number;
    /** What the button said already. */
    isBroken?: boolean;
    url: string;
    /** Which line, where the address does not say it. */
    outKey?: string;
    trigger: ReactNode;
}) {
    const [needsRepair, setNeedsRepair] = useState(isBroken);

    return (
        <FormDialog
            title={name}
            submitLabel={t('inventory.is_back')}
            trigger={trigger}
            form={{ action: url, method: 'put' }}
            fields={(errors) => (
                <>
                    <input type="hidden" name="is_done" value="1" />
                    {outKey && (
                        <input type="hidden" name="key" value={outKey} />
                    )}
                    {quantity > 1 && (
                        <QuantityField
                            value={quantity}
                            max={quantity}
                            error={errors.quantity}
                        />
                    )}
                    <Tick
                        name="is_broken"
                        value="1"
                        label={t('inventory.repair')}
                        checked={needsRepair}
                        onCheckedChange={(checked) =>
                            setNeedsRepair(checked === true)
                        }
                    />
                    {needsRepair && quantity === 1 && (
                        <input type="hidden" name="broken_quantity" value="1" />
                    )}
                    {needsRepair && quantity > 1 && (
                        <Field
                            name="broken_quantity"
                            label={t('inventory.broken_quantity')}
                            error={errors.broken_quantity}
                        >
                            <Input
                                id="broken_quantity"
                                name="broken_quantity"
                                type="number"
                                inputMode="numeric"
                                min={1}
                                max={quantity}
                                defaultValue={1}
                                required
                                className="w-28"
                            />
                        </Field>
                    )}
                    <InputError message={errors.key} />
                    {needsRepair && (
                        <Field
                            name="state_note"
                            label={t('inventory.state_note')}
                            error={errors.state_note}
                        >
                            <Input
                                id="state_note"
                                name="state_note"
                                maxLength={255}
                            />
                        </Field>
                    )}
                </>
            )}
        />
    );
}
