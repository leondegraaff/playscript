import type { Relation, RelationKind } from '@/types';

/** As App\Enums\RelationKind. */
export const relationKinds: RelationKind[] = [
    'family',
    'love',
    'friendship',
    'work',
    'conflict',
    'other',
];

/** Percent of the width and of the height. */
export type Spot = [x: number, y: number];
export type Spots = Record<number, Spot>;

export type Point = { x: number; y: number };

/** What it is at one moment of the play. */
export const atMoment = (
    relation: Relation,
    isEnd: boolean,
): { kind: RelationKind; label: string } => ({
    kind: (isEnd && relation.end_kind) || relation.kind,
    label: (isEnd && relation.end_label) || relation.label,
});

export const changes = ({ end_kind: kind, end_label: label }: Relation) =>
    kind !== null || label !== null;

export const otherOf = ({ a, b }: { a: number; b: number }, id: number) =>
    a === id ? b : a;

/** Above this the web starts with only those who have a relation. */
export const MANY = 20;

export function peopleInWeb<Person extends { id: number }>(
    people: Person[],
    relations: { a: number; b: number }[],
    showsAll: boolean,
): Person[] {
    if (showsAll || people.length <= MANY) {
        return people;
    }

    const related = new Set(relations.flatMap(({ a, b }) => [a, b]));

    return people.filter(({ id }) => related.has(id));
}

const STEPS = 300;
const EDGE = { x: 10, y: 12 };

/**
 * Where everyone stands: who has a relation close by, the others apart. There
 * is no chance in it, so the same relations give the same web.
 */
export function arrange(
    ids: number[],
    links: { a: number; b: number }[],
    /** The width for a height of one. */
    aspect: number,
): Spots {
    const count = ids.length;

    if (count === 0) {
        return {};
    }

    const place = new Map(ids.map((id, index) => [id, index]));
    const edges = links.flatMap(({ a, b }) => {
        const [from, to] = [place.get(a), place.get(b)];

        return from === undefined || to === undefined ? [] : [[from, to]];
    });
    const points = ids.map((_, index) => {
        const angle = (index / count) * 2 * Math.PI - Math.PI / 2;

        return {
            x: (Math.cos(angle) * aspect) / 2,
            y: Math.sin(angle) / 2,
        };
    });
    const ideal = Math.sqrt(aspect / count);
    // Who is with everybody would otherwise pull them all into one heap.
    const degrees = ids.map(
        (_, index) => edges.filter((edge) => edge.includes(index)).length,
    );

    for (let step = 0; step < STEPS; step++) {
        const pushes = points.map(() => ({ x: 0, y: 0 }));
        const push = (
            from: number,
            to: number,
            force: (d: number) => number,
        ) => {
            const dx = points[from].x - points[to].x;
            const dy = points[from].y - points[to].y;
            const distance = Math.max(Math.hypot(dx, dy), 0.001);
            const size = force(distance) / distance;
            pushes[from].x += dx * size;
            pushes[from].y += dy * size;
            pushes[to].x -= dx * size;
            pushes[to].y -= dy * size;
        };

        for (let i = 0; i < count; i++) {
            for (let j = i + 1; j < count; j++) {
                push(i, j, (distance) => ideal ** 2 / distance);
            }
        }

        for (const [from, to] of edges) {
            push(
                from,
                to,
                (distance) =>
                    (-(distance ** 2) / ideal) *
                    (2 / (degrees[from] + degrees[to])),
            );
        }

        const most = 0.15 * (1 - step / STEPS);
        points.forEach((point, index) => {
            // A little to the middle, so that nobody drifts off alone.
            const x = pushes[index].x - point.x * ideal;
            const y = pushes[index].y - point.y * ideal;
            const size = Math.max(Math.hypot(x, y), 0.001);
            point.x += (x / size) * Math.min(size, most);
            point.y += (y / size) * Math.min(size, most);
        });
    }

    const scale = (values: number[], edge: number) => {
        const [low, high] = [Math.min(...values), Math.max(...values)];

        return (value: number) =>
            high - low < 0.01
                ? 50
                : edge + ((value - low) / (high - low)) * (100 - 2 * edge);
    };
    const toX = scale(
        points.map(({ x }) => x),
        EDGE.x,
    );
    const toY = scale(
        points.map(({ y }) => y),
        EDGE.y,
    );

    const spots = points.map(({ x, y }): Spot => [toX(x), toY(y)]);
    spread(spots, aspect);

    return Object.fromEntries(
        ids.map((id, index): [number, Spot] => [id, spots[index]]),
    );
}

/** Of the height: a face with a name below it. */
const APART = 0.17;

/** Moves whoever is too close to another, within the edges. */
function spread(spots: Spot[], aspect: number) {
    const least = 100 * Math.min(APART, 0.8 * Math.sqrt(aspect / spots.length));
    const within = (value: number, edge: number) =>
        Math.min(100 - edge, Math.max(edge, value));

    for (let step = 0; step < STEPS; step++) {
        let isApart = true;

        spots.forEach((one, index) => {
            for (const two of spots.slice(index + 1)) {
                const dx = (one[0] - two[0]) * aspect;
                const dy = one[1] - two[1];
                const distance = Math.max(Math.hypot(dx, dy), 0.001);

                if (distance >= least) {
                    continue;
                }

                isApart = false;
                const part = (least - distance) / 2 / distance;
                one[0] = within(one[0] + (dx * part) / aspect, EDGE.x);
                one[1] = within(one[1] + dy * part, EDGE.y);
                two[0] = within(two[0] - (dx * part) / aspect, EDGE.x);
                two[1] = within(two[1] - dy * part, EDGE.y);
            }
        });

        if (isApart) {
            return;
        }
    }
}

/** One in the middle and the others around it, the first ones at the sides. */
export function around(id: number, others: number[]): Spots {
    const start = others.length > 2 ? -Math.PI / 2 : Math.PI;

    return Object.fromEntries([
        [id, [50, 50]],
        ...others.map((other, index): [number, Spot] => {
            const angle = (index / others.length) * 2 * Math.PI + start;

            return [
                other,
                [50 + Math.cos(angle) * 38, 48 + Math.sin(angle) * 34],
            ];
        }),
    ]) as Spots;
}

/**
 * The line of a kind: each has its own shape, so that nobody needs the
 * colour. Family is two lines.
 */
export function strokes(
    kind: RelationKind | null,
    from: Point,
    to: Point,
): string[] {
    const [dx, dy] = [to.x - from.x, to.y - from.y];
    const length = Math.hypot(dx, dy) || 1;
    const at = (along: number, aside = 0) =>
        [
            from.x + (dx * along - dy * aside) / length,
            from.y + (dy * along + dx * aside) / length,
        ]
            .map((value) => value.toFixed(1))
            .join(' ');

    switch (kind) {
        case 'family':
            return [-3, 3].map(
                (aside) => `M${at(0, aside)}L${at(length, aside)}`,
            );
        case 'conflict': {
            const points = [];

            for (let along = 8, side = 1; along < length - 4; along += 8) {
                points.push(`L${at(along, 5 * side)}`);
                side = -side;
            }

            return [`M${at(0)}${points.join('')}L${at(length)}`];
        }
        case 'love': {
            const waves = Math.max(2, Math.round(length / 26));
            const wave = length / waves;

            return [
                `M${at(0)}${Array.from(
                    { length: waves },
                    (_, index) =>
                        `Q${at((index + 0.5) * wave, index % 2 ? -9 : 9)} ${at((index + 1) * wave)}`,
                ).join('')}`,
            ];
        }
        default:
            return [`M${at(0)}L${at(length)}`];
    }
}

/** More lines between the same two run next to each other. */
export function aside(
    from: Point,
    to: Point,
    index: number,
    count: number,
): [Point, Point] {
    const [dx, dy] = [to.x - from.x, to.y - from.y];
    const length = Math.hypot(dx, dy) || 1;
    const shift = (index - (count - 1) / 2) * 18;
    const move = ({ x, y }: Point) => ({
        x: x - (dy / length) * shift,
        y: y + (dx / length) * shift,
    });

    return [move(from), move(to)];
}

type Box = { x: number; y: number; width: number; height: number };

const overlap = (one: Box, two: Box) =>
    Math.abs(one.x - two.x) * 2 < one.width + two.width &&
    Math.abs(one.y - two.y) * 2 < one.height + two.height;

const WORD = { letter: 6.8, edge: 22, height: 24 };
const FACE = { width: 76, height: 78 };
const TRIES = [0.5, 0.42, 0.58, 0.34, 0.66, 0.26, 0.74];

/**
 * Where the words go on their lines, without covering a face or each other.
 * What does not fit is only in the list.
 */
export function placeWords(
    lines: { from: Point; to: Point; text: string }[],
    faces: Point[],
    size: { width: number; height: number },
): (Point | null)[] {
    const taken: Box[] = faces.map((face) => ({
        x: face.x,
        y: face.y + 10,
        ...FACE,
    }));

    return lines.map(({ from, to, text }) => {
        const width = text.length * WORD.letter + WORD.edge;

        for (const part of TRIES) {
            const box = {
                x: from.x + (to.x - from.x) * part,
                y: from.y + (to.y - from.y) * part,
                width,
                height: WORD.height,
            };

            if (
                box.x - width / 2 > 0 &&
                box.x + width / 2 < size.width &&
                !taken.some((other) => overlap(box, other))
            ) {
                taken.push(box);

                return { x: box.x, y: box.y };
            }
        }

        return null;
    });
}

/** Where someone dragged them to, on this device. */
export function readSpots(kept: string | null): Spots {
    try {
        const spots: unknown = JSON.parse(kept ?? '{}');

        return Object.fromEntries(
            Object.entries(spots ?? {}).filter(
                ([, spot]) =>
                    Array.isArray(spot) &&
                    spot.length === 2 &&
                    spot.every((value) => Number.isFinite(value)),
            ),
        ) as Spots;
    } catch {
        return {};
    }
}
