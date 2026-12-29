import type { ReactNode } from 'react';
import { useState } from 'react';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import GroupFilter from '@/components/group-filter';
import LabelSheet from '@/components/label-sheet';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import type { LabelFormat, LabelMeasures } from '@/types';

const sizes = ['width', 'height'] as const;
const sheet = [
    'columns',
    'rows',
    'top',
    'left',
    'gap_x',
    'gap_y',
    'page_width',
    'page_height',
    'shift_x',
    'shift_y',
] as const;

type Measure = (typeof sizes)[number] | (typeof sheet)[number];

// Three by eight on A4, a sheet that many shops have.
const usual: Record<Measure, number> = {
    width: 70,
    height: 37,
    columns: 3,
    rows: 8,
    top: 0.5,
    left: 0,
    gap_x: 0,
    gap_y: 0,
    page_width: 210,
    page_height: 297,
    shift_x: 0,
    shift_y: 0,
};

const written = (value: number) => String(value).replace('.', ',');
const read = (value: string) => Number(value.replace(',', '.')) || 0;

/** The measures on the package, with the sheet beside it. */
export default function LabelFormatDialog({
    format,
    form,
    trigger,
}: {
    format?: LabelFormat;
    form: { action: string; method: 'get' | 'post' };
    trigger: ReactNode;
}) {
    const [isRoll, setIsRoll] = useState(format?.is_roll ?? false);
    const [values, setValues] = useState(
        () =>
            Object.fromEntries(
                [...sizes, ...sheet].map((key) => [
                    key,
                    written(
                        format && !(format.is_roll && key.startsWith('page'))
                            ? format[key]
                            : usual[key],
                    ),
                ]),
            ) as Record<Measure, string>,
    );
    const measures = {
        ...Object.fromEntries(
            Object.entries(values).map(([key, value]) => [key, read(value)]),
        ),
        is_roll: isRoll,
    } as LabelMeasures;
    const canDraw =
        measures.width > 0 &&
        measures.height > 0 &&
        measures.page_width > 0 &&
        measures.page_height > 0 &&
        measures.columns >= 1 &&
        measures.rows >= 1;
    const input = (key: Measure, errors: Record<string, string>) => (
        <Field
            key={key}
            name={key}
            label={t(`label.${key}`)}
            error={errors[key]}
        >
            <Input
                id={key}
                name={key}
                inputMode={key.startsWith('shift') ? 'text' : 'decimal'}
                value={values[key]}
                onChange={({ target }) =>
                    setValues((now) => ({ ...now, [key]: target.value }))
                }
                required
            />
        </Field>
    );

    return (
        <FormDialog
            title={format?.name ?? t('label.format_new')}
            trigger={trigger}
            form={form}
            fields={(errors) => (
                <>
                    <input
                        type="hidden"
                        name="is_roll"
                        value={isRoll ? '1' : '0'}
                    />
                    <Field
                        name="name"
                        label={t('label.format_name')}
                        error={errors.name}
                    >
                        <Input
                            id="name"
                            name="name"
                            maxLength={100}
                            defaultValue={format?.name ?? ''}
                            required
                        />
                    </Field>
                    <div className="flex flex-wrap gap-2">
                        <GroupFilter
                            groups={[
                                { key: 'sheet', label: t('label.sheet') },
                                { key: 'roll', label: t('label.roll') },
                            ]}
                            chosen={isRoll ? 'roll' : 'sheet'}
                            onChoose={(key) => setIsRoll(key === 'roll')}
                        />
                    </div>
                    <Field
                        name="style"
                        label={t('label.style')}
                        error={errors.style}
                    >
                        <Select
                            id="style"
                            name="style"
                            defaultValue={format?.style ?? 'item'}
                        >
                            {(['item', 'tag', 'owner'] as const).map((key) => (
                                <option key={key} value={key}>
                                    {t(`label.style.${key}`)}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <div className="grid grid-cols-2 items-end gap-4">
                        {sizes.map((key) => input(key, errors))}
                        {!isRoll && sheet.map((key) => input(key, errors))}
                    </div>
                    {!isRoll && canDraw && <LabelSheet layout={measures} />}
                </>
            )}
        />
    );
}
