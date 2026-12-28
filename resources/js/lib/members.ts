import { t } from '@/lib/i18n';
import type { CustomRole, Department, Does, Role } from '@/types';

export const roles: Role[] = ['admin', 'director', 'writer', 'actor'];

export const departments: Department[] = [
    'tech',
    'set',
    'props',
    'band',
    'wardrobe',
];

/** 'Schrijver, Decor'. A department is known by its name. */
export const roleLabel = ({ does, departments, custom }: Omit<Does, 'heads'>) =>
    [
        ...does.map((role) => t(`role.${role}`)),
        ...departments.map((department) => t(`department.${department}`)),
        ...custom.map(({ name }) => name),
    ].join(', ');

/** What someone asked for, as the form of a member has it. */
export const doesOf = (keys: string[], customRoles: CustomRole[]): Does => ({
    does: roles.filter((role) => keys.includes(role)),
    departments: departments.filter((department) =>
        keys.includes(`department:${department}`),
    ),
    heads: [],
    custom: customRoles.filter(({ id }) => keys.includes(`custom:${id}`)),
});
