import { t } from '@/lib/i18n';
import type { Department, Role } from '@/types';

export const roles: Role[] = [
    'admin',
    'director',
    'writer',
    'department',
    'actor',
];

export const departments: Department[] = [
    'tech',
    'set',
    'props',
    'band',
    'wardrobe',
];

/** A department member is known by the department, not by the word. */
export function roleLabel({
    role,
    department,
}: {
    role: Role;
    department: Department | null;
}): string {
    return department ? t(`department.${department}`) : t(`role.${role}`);
}
