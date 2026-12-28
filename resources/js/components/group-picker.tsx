import InputError from '@/components/input-error';
import type { GroupOption } from '@/types';

/** Pills that are checkboxes, sent as `name[]`. */
export default function GroupPicker({
    name = 'groups[]',
    label,
    options,
    selected,
    error,
    onChange,
}: {
    name?: string;
    label: string;
    options: GroupOption[];
    selected: string[];
    error?: string;
    onChange?: (keys: string[]) => void;
}) {
    return (
        <fieldset className="grid gap-2">
            <legend className="mb-2 font-semibold">{label}</legend>
            <div className="flex flex-wrap gap-2">
                {options.map(({ key, label: text }) => (
                    <label
                        key={key}
                        className="flex min-h-11 cursor-pointer items-center rounded-pill border bg-surface px-4 has-checked:border-green-bright has-checked:bg-tint has-checked:font-semibold has-checked:text-green-text has-focus-visible:outline-2 has-focus-visible:outline-offset-2"
                    >
                        <input
                            type="checkbox"
                            name={name}
                            value={key}
                            className="sr-only"
                            {...(onChange
                                ? {
                                      checked: selected.includes(key),
                                      onChange: ({ target }) =>
                                          onChange(
                                              target.checked
                                                  ? [...selected, key]
                                                  : selected.filter(
                                                        (each) => each !== key,
                                                    ),
                                          ),
                                  }
                                : { defaultChecked: selected.includes(key) })}
                        />
                        {text}
                    </label>
                ))}
            </div>
            <InputError message={error} />
        </fieldset>
    );
}
