/** A pile on a large screen, or as much of it as fits in one column. */
export type Column<T> = {
    key: string;
    name: string;
    /** Of the whole pile. */
    count: number;
    /** The pile began in the column before. */
    isContinued: boolean;
    items: T[];
};

export type Pile<T> = Pick<Column<T>, 'key' | 'name' | 'items'>;

/**
 * Nothing scrolls on a large screen: what does not fit under each other goes
 * on in the next column.
 */
export function fillColumns<T>(
    piles: Pile<T>[],
    heightOf: (item: T) => number,
    room: number,
    gap: number,
): Column<T>[] {
    return piles.flatMap(({ key, name, items }) => {
        const parts: T[][] = [[]];
        let used = 0;

        for (const item of items) {
            const height = heightOf(item);
            const part = parts[parts.length - 1];

            if (part.length > 0 && used + gap + height > room) {
                parts.push([item]);
                used = height;
            } else {
                used += (part.length > 0 ? gap : 0) + height;
                part.push(item);
            }
        }

        return parts.map((part, index) => ({
            key: `${key}-${index}`,
            name,
            count: items.length,
            isContinued: index > 0,
            items: part,
        }));
    });
}

/** At least one page, also when it is empty. */
export function inPages<T>(items: T[], size: number): T[][] {
    const pages: T[][] = [];

    for (let from = 0; from < Math.max(1, items.length); from += size) {
        pages.push(items.slice(from, from + size));
    }

    return pages;
}
