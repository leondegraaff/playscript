import { usePage } from '@inertiajs/react';
import { useState } from 'react';

/**
 * Which one of a list is open. A link from elsewhere says so with `?open=`.
 */
export function useOpened<Item extends { id: number }>(items: Item[]) {
    const query = usePage().url.split('?')[1];
    const [id, setId] = useState<number | null>(
        () => Number(new URLSearchParams(query).get('open')) || null,
    );

    return {
        opened: items.find((item) => item.id === id) ?? null,
        open: setId,
        close: () => setId(null),
    };
}
