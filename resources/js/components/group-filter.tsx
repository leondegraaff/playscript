import { Button } from '@/components/ui/button';

/** One group of people out of a row. */
export default function GroupFilter({
    groups,
    chosen,
    onChoose,
}: {
    groups: { key: string; label: string }[];
    chosen: string;
    onChoose: (key: string) => void;
}) {
    return groups.map(({ key, label }) => (
        <Button
            key={key}
            variant={chosen === key ? 'chosen' : 'outline'}
            aria-pressed={chosen === key}
            className="px-3"
            onClick={() => onChoose(key)}
        >
            {label}
        </Button>
    ));
}
