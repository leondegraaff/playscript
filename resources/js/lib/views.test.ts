import { describe, expect, it } from 'vite-plus/test';
import type { Department, Role } from '@/types';
import type { CastRole } from './views';
import type { OwnRole } from './views';
import { defaultView, isOwnLine, isView, ownRoles } from './views';

const role = (
    character_id: number,
    generation_id: number | null,
    is_mine = false,
): CastRole => ({
    key: [character_id, generation_id].filter(Boolean).join('-'),
    character_id,
    generation_id,
    name: 'x',
    player: null,
    is_mine,
});
const roles = [
    role(1, 10),
    role(1, 11, true),
    role(2, null, true),
    role(3, 12, true),
];
const [a, b] = [
    { id: 10, letter: 'A' },
    { id: 11, letter: 'B' },
];

const ids = (own: OwnRole[]) => own.map(({ character_id }) => character_id);

describe('views', () => {
    it('shows a player every role, in the scenes of that generation', () => {
        expect(ids(ownRoles('mine', roles, [b]))).toEqual([1, 2]);
        expect(ids(ownRoles('mine', roles, [a]))).toEqual([2]);
        expect(ids(ownRoles('mine', roles, []))).toEqual([1, 2, 3]);
    });

    it('shows one chosen role', () => {
        expect(ids(ownRoles('role:1-10', roles, [a, b]))).toEqual([1]);
        expect(ids(ownRoles('role:1-10', roles, [b]))).toEqual([]);
        expect(ids(ownRoles('tech', roles, [a, b]))).toEqual([]);
    });

    it('leaves the lines of the other generation alone', () => {
        const own = ownRoles('role:1-10', roles, [a, b]);

        expect(isOwnLine(own, 1, 10)).toBe(true);
        expect(isOwnLine(own, 1, 11)).toBe(false);
        expect(isOwnLine(own, 1, null)).toBe(true);
        expect(isOwnLine(own, null, null)).toBe(false);
    });

    it('starts with the view of the role in the production', () => {
        const view = (
            does: Role[],
            departments: Department[] = [],
            own = roles,
        ) => defaultView({ display_name: 'x', does, departments }, own);

        expect(view(['actor'])).toBe('mine');
        expect(view(['actor'], [], [])).toBe('all');
        expect(view(['writer'])).toBe('all');
        expect(view([], ['set'])).toBe('set');
        expect(view([], ['band'])).toBe('all');
        // Several at once.
        expect(view(['writer', 'actor'], ['set'])).toBe('all');
        expect(view(['actor'], ['set'])).toBe('mine');
        expect(view(['actor'], ['set'], [])).toBe('set');
        expect(view([], ['band', 'props'])).toBe('props');
    });

    it('forgets a view that no longer exists', () => {
        expect(isView('role:1-10', roles)).toBe(true);
        expect(isView('role:9', roles)).toBe(false);
        expect(isView('mine', [])).toBe(false);
        expect(isView(null, roles)).toBe(false);
    });
});
