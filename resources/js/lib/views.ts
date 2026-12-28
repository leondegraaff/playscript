import type { AnnotationKind, CurrentProduction, Role, Scene } from '@/types';

/** A character in one generation, or in all when it is not split. */
export type CastRole = {
    key: string;
    character_id: number;
    generation_id: number | null;
    name: string;
    player: string | null;
    is_mine: boolean;
};

export type OwnRole = Pick<CastRole, 'character_id' | 'generation_id'>;

/** What 'Bekijk als' offers. A role is known by its key. */
export type View = 'all' | 'mine' | 'tech' | 'set' | 'props' | `role:${string}`;

/** The marks that matter in a view. */
export function kindsIn(view: View): AnnotationKind[] {
    switch (view) {
        case 'all':
            return [
                'entrance',
                'prop',
                'set',
                'light',
                'sound',
                'music',
                'question',
            ];
        case 'tech':
            return ['light', 'sound', 'music'];
        case 'set':
            return ['set'];
        case 'props':
            return ['prop'];
        default:
            return ['entrance', 'prop'];
    }
}

/** Every role starts with the view that belongs to it. */
export function defaultView(
    { role, department }: CurrentProduction['member'],
    roles: CastRole[],
): View {
    if (role === 'department' && isView(department, roles)) {
        return department;
    }

    return (role satisfies Role) === 'actor' &&
        roles.some(({ is_mine }) => is_mine)
        ? 'mine'
        : 'all';
}

export function isView(value: string | null, roles: CastRole[]): value is View {
    return (
        value !== null &&
        (['all', 'tech', 'set', 'props'].includes(value) ||
            (value === 'mine' && roles.some(({ is_mine }) => is_mine)) ||
            roles.some(({ key }) => value === `role:${key}`))
    );
}

/**
 * The roles whose lines stand out in this scene. A scene or a role
 * without a generation is for everyone.
 */
export function ownRoles(
    view: View,
    roles: CastRole[],
    generations: Scene['generations'],
): OwnRole[] {
    return roles
        .filter(({ key, is_mine }) =>
            view === 'mine' ? is_mine : view === `role:${key}`,
        )
        .filter(
            ({ generation_id }) =>
                generation_id === null ||
                generations.length === 0 ||
                generations.some(({ id }) => id === generation_id),
        )
        .map(({ character_id, generation_id }) => ({
            character_id,
            generation_id,
        }));
}

/** Without a generation a line can be of everyone who plays the character. */
export const isOwnLine = (
    own: OwnRole[],
    characterId: number | null,
    generationId: number | null,
): boolean =>
    own.some(
        (role) =>
            role.character_id === characterId &&
            (role.generation_id === null ||
                generationId === null ||
                role.generation_id === generationId),
    );
