import type { ComponentProps } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

/** A box to tick in a form, with room for a finger. */
export default function Tick({
    name,
    value,
    label,
    about,
    ...props
}: {
    name: string;
    value: string;
    label: string;
    /** What the label is about, for who does not see the row. */
    about?: string;
} & ComponentProps<typeof Checkbox>) {
    const id = `${name}-${value}`;

    return (
        <div className="flex min-h-11 items-center gap-3">
            <Checkbox id={id} name={name} value={value} {...props} />
            <Label htmlFor={id}>
                {label}
                {about && <span className="sr-only">{about}</span>}
            </Label>
        </div>
    );
}
