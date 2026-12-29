import type { ReactNode } from 'react';
import { useState } from 'react';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import Tick from '@/components/tick';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';

/** It is back where it belongs, whole or not. */
export default function InventoryReturn({
    name,
    url,
    trigger,
}: {
    name: string;
    url: string;
    trigger: ReactNode;
}) {
    const [needsRepair, setNeedsRepair] = useState(false);

    return (
        <FormDialog
            title={name}
            submitLabel={t('inventory.is_back')}
            trigger={trigger}
            form={{ action: url, method: 'put' }}
            fields={(errors) => (
                <>
                    <input type="hidden" name="is_done" value="1" />
                    <Tick
                        name="needs_repair"
                        value="1"
                        label={t('inventory.repair')}
                        checked={needsRepair}
                        onCheckedChange={(checked) =>
                            setNeedsRepair(checked === true)
                        }
                    />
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
