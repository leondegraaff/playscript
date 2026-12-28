import { useState } from 'react';
import Field from '@/components/field';
import InputError from '@/components/input-error';
import Tick from '@/components/tick';
import { Textarea } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import type { Job, PartSize } from '@/types';

const sizes: PartSize[] = ['large', 'small', 'any'];

/** What someone wants to do, and how large a part. */
export default function ApplicationFields({
    jobs,
    asked,
    errors,
}: {
    jobs: Job[];
    /** What was asked before. */
    asked?: {
        choices: string[];
        part_size: PartSize | null;
        note: string | null;
    };
    errors: Record<string, string>;
}) {
    const [choices, setChoices] = useState(asked?.choices ?? []);

    return (
        <>
            <fieldset aria-describedby="choices-error">
                <legend className="mb-1 font-semibold">{t('join.what')}</legend>
                {jobs.map(({ key, label }) => (
                    <Tick
                        key={key}
                        name="choices[]"
                        value={key}
                        label={label}
                        checked={choices.includes(key)}
                        onCheckedChange={(isChosen) =>
                            setChoices((all) =>
                                isChosen
                                    ? [...all, key]
                                    : all.filter((each) => each !== key),
                            )
                        }
                    />
                ))}
                <div id="choices-error">
                    <InputError message={errors.choices} />
                </div>
            </fieldset>
            {choices.includes('actor') && (
                <fieldset>
                    <legend className="mb-2 font-semibold">
                        {t('join.part_size')}
                    </legend>
                    <div className="grid grid-cols-[1fr_1fr_auto] gap-2">
                        {sizes.map((size) => (
                            <label
                                key={size}
                                className="flex min-h-11 cursor-pointer items-center justify-center rounded-md border bg-surface px-3 text-center has-checked:border-slate has-checked:bg-slate has-checked:font-semibold has-checked:text-on-slate has-focus-visible:outline-2 has-focus-visible:outline-offset-2"
                            >
                                <input
                                    type="radio"
                                    name="part_size"
                                    value={size}
                                    defaultChecked={
                                        size === (asked?.part_size ?? 'any')
                                    }
                                    className="sr-only"
                                />
                                {t(`part_size.${size}`)}
                            </label>
                        ))}
                    </div>
                </fieldset>
            )}
            <Field name="note" label={t('join.note')} error={errors.note}>
                <Textarea
                    id="note"
                    name="note"
                    maxLength={1000}
                    defaultValue={asked?.note ?? ''}
                />
            </Field>
        </>
    );
}
