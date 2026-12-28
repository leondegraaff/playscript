import { useState } from 'react';
import InputError from '@/components/input-error';
import Tick from '@/components/tick';
import { Button } from '@/components/ui/button';
import { helperGroups } from '@/lib/helpers';
import { t } from '@/lib/i18n';
import type { CustomRole, Department, HelperOption } from '@/types';

/** Who does a task together with its owner. */
export default function HelperPicker({
    options,
    customRoles,
    department,
    owner,
    helpers,
    error,
}: {
    options: HelperOption[];
    customRoles: CustomRole[];
    department: Department | null;
    owner: number | null;
    /** Who help already. */
    helpers: number[];
    error?: string;
}) {
    const [chosen, setChosen] = useState(helpers);
    const groups = helperGroups(options, department, owner);
    const teams = customRoles
        .map(({ id, name }) => ({
            id,
            name,
            people: options
                .filter((option) => option.custom.includes(id))
                .map((option) => option.id),
        }))
        .filter(({ people }) => people.length > 0);
    const count = chosen.filter((id) => id !== owner).length;

    return (
        <fieldset className="min-w-0" aria-describedby="helpers-error">
            <legend className="mb-2 font-semibold">
                {count > 0
                    ? t('tasks.helpers_count', { count })
                    : t('tasks.helpers')}
            </legend>
            {/* Without anyone ticked there would be nothing to send. */}
            <input type="hidden" name="helpers[]" value="" />
            {teams.length > 0 && (
                <div className="mb-2 flex flex-wrap gap-2">
                    {teams.map(({ id, name, people }) => (
                        <Button
                            key={id}
                            type="button"
                            variant="outline"
                            className="px-3"
                            onClick={() =>
                                setChosen((all) => [
                                    ...new Set([...all, ...people]),
                                ])
                            }
                        >
                            {t('tasks.add_team', { name })}
                        </Button>
                    ))}
                </div>
            )}
            <div className="max-h-72 overflow-y-auto rounded-md border px-4 py-2">
                {groups.map(({ key, people }) => (
                    <div
                        key={key}
                        role="group"
                        aria-label={
                            groups.length > 1
                                ? t(`tasks.helper_group.${key}`)
                                : undefined
                        }
                    >
                        {groups.length > 1 && (
                            <p className="pt-2 text-small text-muted">
                                {t(`tasks.helper_group.${key}`)}
                            </p>
                        )}
                        {people.map(({ id, display_name }) => (
                            <Tick
                                key={id}
                                name="helpers[]"
                                value={String(id)}
                                label={display_name}
                                checked={chosen.includes(id)}
                                onCheckedChange={(isChosen) =>
                                    setChosen((all) =>
                                        isChosen
                                            ? [...all, id]
                                            : all.filter((each) => each !== id),
                                    )
                                }
                            />
                        ))}
                    </div>
                ))}
            </div>
            <div id="helpers-error">
                <InputError message={error} />
            </div>
        </fieldset>
    );
}
