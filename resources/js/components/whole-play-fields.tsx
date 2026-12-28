import { Plus, X } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import type { EventFormData } from '@/lib/event-form';
import { inGroups } from '@/lib/event-form';
import { t } from '@/lib/i18n';
import type {
    AskedMember,
    CalledGroup,
    EventMoment,
    GroupOption,
} from '@/types';

type Props = {
    data: EventFormData;
    errors: Partial<Record<string, string>>;
    onChange: (data: Partial<EventFormData>) => void;
};

/** Every group with the time it has to be there. */
export function CalledGroups({
    title = t('event.groups'),
    data,
    errors,
    groups,
    people,
    onChange,
}: Props & { title?: string; groups: GroupOption[]; people: AskedMember[] }) {
    const change = (index: number, value: Partial<CalledGroup>) =>
        onChange({
            groups: data.groups.map((group, each) =>
                each === index ? { ...group, ...value } : group,
            ),
        });
    const left = groups.filter(
        ({ key }) => !data.groups.some((group) => group.key === key),
    );

    return (
        <fieldset className="grid min-w-0 gap-2">
            <legend className="mb-2 font-bold">{title}</legend>
            <ul className="divide-y-1 divide-soft">
                {data.groups.map((group, index) => {
                    const label =
                        groups.find(({ key }) => key === group.key)?.label ??
                        group.key;

                    return (
                        <li
                            key={group.key}
                            className="flex flex-wrap items-center gap-x-3 gap-y-2 py-2"
                        >
                            <span className="w-36 font-semibold">
                                {label}
                                <span className="font-normal text-muted">
                                    {` · ${inGroups(people, [group.key]).length}`}
                                </span>
                            </span>
                            <Input
                                type="time"
                                aria-label={`${label}: ${t('event.call_time')}`}
                                className="w-32"
                                value={group.call_time ?? data.start_time}
                                onChange={({ target }) =>
                                    change(index, {
                                        call_time: target.value || null,
                                    })
                                }
                            />
                            <Input
                                aria-label={`${label}: ${t('event.note')}`}
                                placeholder={t('event.note')}
                                className="min-w-32 flex-1"
                                maxLength={255}
                                value={group.note ?? ''}
                                onChange={({ target }) =>
                                    change(index, { note: target.value })
                                }
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label={t('event.remove_group', {
                                    group: label,
                                })}
                                onClick={() =>
                                    onChange({
                                        groups: data.groups.filter(
                                            ({ key }) => key !== group.key,
                                        ),
                                    })
                                }
                            >
                                <X aria-hidden="true" />
                            </Button>
                            <InputError
                                message={errors[`groups.${index}.call_time`]}
                            />
                        </li>
                    );
                })}
            </ul>
            {left.length > 0 && (
                <Select
                    aria-label={t('event.add_group')}
                    className="w-auto justify-self-start"
                    value=""
                    onChange={({ target }) =>
                        onChange({
                            groups: [
                                ...data.groups,
                                {
                                    key: target.value,
                                    call_time: null,
                                    note: null,
                                },
                            ],
                        })
                    }
                >
                    <option value="" disabled>
                        {t('event.add_group')}
                    </option>
                    {left.map(({ key, label }) => (
                        <option key={key} value={key}>
                            {label}
                        </option>
                    ))}
                </Select>
            )}
            <InputError message={errors.groups} />
        </fieldset>
    );
}

/** The moments of the evening that belong to no group. */
export function Moments({ data, errors, onChange }: Props) {
    const change = (index: number, value: Partial<EventMoment>) =>
        onChange({
            moments: data.moments.map((moment, each) =>
                each === index ? { ...moment, ...value } : moment,
            ),
        });

    return (
        <fieldset className="grid min-w-0 gap-2">
            <legend className="mb-2 font-bold">{t('event.moments')}</legend>
            {data.moments.length > 0 && (
                <ul className="divide-y-1 divide-soft">
                    {data.moments.map((moment, index) => (
                        <li
                            key={index}
                            className="flex flex-wrap items-center gap-x-3 gap-y-2 py-2"
                        >
                            <Input
                                type="time"
                                aria-label={t('event.moment_time')}
                                className="w-32"
                                value={moment.time}
                                required
                                onChange={({ target }) =>
                                    change(index, { time: target.value })
                                }
                            />
                            <Input
                                aria-label={t('event.moment_title')}
                                placeholder={t('event.moment_title')}
                                className="min-w-32 flex-1"
                                maxLength={255}
                                value={moment.title}
                                required
                                onChange={({ target }) =>
                                    change(index, { title: target.value })
                                }
                            />
                            <Input
                                aria-label={t('event.note')}
                                placeholder={t('event.note')}
                                className="min-w-32 flex-1"
                                maxLength={255}
                                value={moment.note ?? ''}
                                onChange={({ target }) =>
                                    change(index, { note: target.value })
                                }
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label={t('event.remove_moment')}
                                onClick={() =>
                                    onChange({
                                        moments: data.moments.filter(
                                            (_, each) => each !== index,
                                        ),
                                    })
                                }
                            >
                                <X aria-hidden="true" />
                            </Button>
                            <InputError
                                message={
                                    errors[`moments.${index}.time`] ??
                                    errors[`moments.${index}.title`]
                                }
                            />
                        </li>
                    ))}
                </ul>
            )}
            <Button
                type="button"
                variant="outline"
                className="justify-self-start"
                onClick={() =>
                    onChange({
                        moments: [
                            ...data.moments,
                            { time: '', title: '', note: null },
                        ],
                    })
                }
            >
                <Plus aria-hidden="true" />
                {t('event.add_moment')}
            </Button>
        </fieldset>
    );
}
