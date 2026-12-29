import type { ReactNode } from 'react';
import CheckMark from '@/components/check-mark';
import { cn } from '@/lib/utils';

export type PickRow = {
    key: number;
    title: string;
    /** The heading it stands under. */
    place: string;
    /** Period, name, what stands out. */
    about?: ReactNode;
    date?: ReactNode;
};

/** Tasks to be added, per group, each to be left out. */
export default function TaskPicker({
    rows,
    chosen,
    onChange,
}: {
    rows: PickRow[];
    chosen: number[];
    onChange: (chosen: number[]) => void;
}) {
    const places = [...new Set(rows.map(({ place }) => place))];
    const toggle = (keys: number[], isOn: boolean) =>
        onChange(
            isOn
                ? [...new Set([...chosen, ...keys])]
                : chosen.filter((key) => !keys.includes(key)),
        );

    return places.map((place) => {
        const own = rows.filter((row) => row.place === place);
        const keys = own.map(({ key }) => key);
        const count = keys.filter((key) => chosen.includes(key)).length;
        const isAll = count === keys.length;

        return (
            <section key={place} aria-label={place}>
                <h2>
                    <button
                        type="button"
                        role="checkbox"
                        aria-checked={
                            isAll ? true : count > 0 ? 'mixed' : false
                        }
                        onClick={() => toggle(keys, !isAll)}
                        className="flex min-h-11 items-center gap-3 px-3 text-left"
                    >
                        <CheckMark isChecked={isAll} />
                        <span className="font-serif text-lg font-semibold break-words">
                            {place}
                        </span>
                        <span className="text-small text-muted">
                            {count}/{keys.length}
                        </span>
                    </button>
                </h2>
                <ul className="divide-y-1 divide-soft rounded-md border bg-surface">
                    {own.map(({ key, title, about, date }) => {
                        const isChecked = chosen.includes(key);

                        return (
                            <li key={key}>
                                <button
                                    type="button"
                                    role="checkbox"
                                    aria-checked={isChecked}
                                    onClick={() => toggle([key], !isChecked)}
                                    className="grid min-h-14 w-full grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3 gap-y-1 px-3 py-2 text-left -outline-offset-2 sm:grid-cols-[auto_minmax(0,1fr)_auto]"
                                >
                                    <CheckMark isChecked={isChecked} />
                                    <span
                                        className={cn(
                                            'min-w-0 break-words',
                                            !isChecked && 'text-muted',
                                        )}
                                    >
                                        <span className="font-semibold">
                                            {title}
                                        </span>
                                        {about && (
                                            <span className="block text-caption text-muted">
                                                {about}
                                            </span>
                                        )}
                                    </span>
                                    {date && (
                                        <span className="text-small max-sm:col-start-2">
                                            {date}
                                        </span>
                                    )}
                                </button>
                            </li>
                        );
                    })}
                </ul>
            </section>
        );
    });
}
