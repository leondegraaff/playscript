import type { Department, HelperOption } from '@/types';

/**
 * Who can help, the likely ones first: those of the department, those who
 * once asked for it, and everyone else. Whoever owns the task is left out.
 */
export function helperGroups(
    options: HelperOption[],
    department: Department | null,
    owner: number | null,
): { key: 'inside' | 'asked' | 'others'; people: HelperOption[] }[] {
    const kindOf = ({ departments, wanted }: HelperOption) => {
        if (department === null) {
            return 'others';
        }

        return departments.includes(department)
            ? 'inside'
            : wanted.includes(department)
              ? 'asked'
              : 'others';
    };
    const people = options.filter(({ id }) => id !== owner);

    return (['inside', 'asked', 'others'] as const)
        .map((key) => ({
            key,
            people: people.filter((person) => kindOf(person) === key),
        }))
        .filter((group) => group.people.length > 0);
}
