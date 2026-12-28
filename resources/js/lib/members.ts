import { t } from '@/lib/i18n';
import type { Department, Does, Role } from '@/types';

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
