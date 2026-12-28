import { Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import type { ShowDay } from '@/types';

/** For which evening. */
export default function ShowDaySelect({
    days,
    value,
    onChange,
}: {
    days: ShowDay[];
    value: number;
    onChange: (id: number) => void;
}) {
    return (
        <Select
            aria-label={t('checks.event')}
            value={value}
            onChange={({ target }) => onChange(Number(target.value))}
            className="sm:w-auto sm:self-start"
        >
            {days.map(({ id, date, label }) => (
                <option key={id} value={id}>
                    {dayLabel(date)} · {label}
                </option>
            ))}
        </Select>
    );
}
