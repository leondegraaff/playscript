import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { duration, seconds } from '@/lib/duration';

/** Typed as '2:05', sent in seconds. What is no duration is refused there. */
export default function DurationInput({
    name,
    value,
}: {
    name: string;
    value?: number | null;
}) {
    const [text, setText] = useState(value == null ? '' : duration(value));

    return (
        <>
            <Input
                id={name}
                placeholder="0:00"
                value={text}
                onChange={({ target }) => setText(target.value)}
            />
            <input
                type="hidden"
                name={name}
                value={text.trim() === '' ? '' : (seconds(text) ?? text)}
            />
        </>
    );
}
