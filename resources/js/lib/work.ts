import type { TranslationKey } from '@/lib/i18n';
import { decimal, region, t } from '@/lib/i18n';
import type { Acquire, Work, WorkCard, WorkGroup, WorkKind } from '@/types';

export const statuses: Record<WorkKind, readonly string[]> = {
    prop: ['to_find', 'found', 'ordered', 'in_progress', 'ready'],
    element: ['todo', 'found', 'in_progress', 'ready'],
    item: ['to_find', 'found', 'ordered', 'in_progress', 'fitted', 'ready'],
    cue: ['open', 'in_progress', 'programmed'],
    task: ['todo', 'doing', 'done'],
};

/** How the server names each kind. */
export const workTypes: Record<WorkKind, string> = {
    prop: 'prop',
    element: 'set_element',
    item: 'look_item',
    cue: 'cue',
    task: 'task',
};

export const ways: Acquire[] = ['bring', 'borrow', 'buy', 'make'];

export const statusLabel = (kind: WorkKind, status: string) =>
    t(`work_status.${kind}.${status}` as TranslationKey);

const money = new Intl.NumberFormat(region, {
    style: 'currency',
    currency: 'EUR',
});

/** '€ 24,95' */
export const euro = (cents: number) => money.format(cents / 100);

/** '24,95' or '24.95', as in a field. */
export const amount = (cents: number | null | undefined) =>
    cents === null || cents === undefined
        ? ''
        : decimal((cents / 100).toFixed(2));

/**
 * What was typed in cents: '24,95', '24.95' or, with the thousands as in the
 * language of the reader, '1.024,95'. Null when it is not an amount.
 */
export function cents(text: string): number | null {
    const thousands = decimal('.') === '.' ? ',' : '.';
    const typed = text
        .replace(/[€£\s]/g, '')
        .replace(new RegExp(`\\${thousands}(?=\\d{3}(\\D|$))`, 'g'), '');
    const [, whole, part = ''] = /^(\d+)(?:[.,](\d{1,2}))?$/.exec(typed) ?? [];

    return whole === undefined
        ? null
        : Number(whole) * 100 + Number(part.padEnd(2, '0'));
}

/** What is still in the script counts, and how much of that is done. */
export function countOf(items: Work[]): { done: number; total: number } {
    const counted = items.filter(({ is_orphaned }) => !is_orphaned);

    return {
        done: counted.filter(({ group }) => group === 'done').length,
        total: counted.length,
    };
}

/** Of what this member may see; null when that is nothing at all. */
export function costOf(items: Work[]): number | null {
    const known = items.filter(({ cost_cents }) => cost_cents !== undefined);

    return known.length === 0
        ? null
        : known.reduce((sum, { cost_cents }) => sum + (cost_cents ?? 0), 0);
}

/** A look is fitted when everything of it is. */
export function lookStatus(items: Work[]): 'late' | WorkGroup {
    if (items.some(({ is_late }) => is_late)) {
        return 'late';
    }

    if (items.length > 0 && items.every(({ group }) => group === 'done')) {
        return 'done';
    }

    return items.every(({ group }) => group === 'todo') ? 'todo' : 'doing';
}

export type WorkFilter = 'all' | 'open' | 'done' | 'unowned';

export function matches(item: Work, filter: WorkFilter): boolean {
    switch (filter) {
        case 'all':
            return true;
        case 'open':
            return item.group !== 'done' && !item.is_orphaned;
        case 'done':
            return item.group === 'done' && !item.is_orphaned;
        case 'unowned':
            return (
                item.owner_member_id === null &&
                item.group !== 'done' &&
                !item.is_orphaned
            );
    }
}

export const contains = (name: string, search: string) =>
    name.toLocaleLowerCase().includes(search.trim().toLocaleLowerCase());

/** The kind that the server calls 'set_element'. */
export const kindOf = (type: WorkCard['type']): WorkKind =>
    (Object.keys(workTypes) as WorkKind[]).find(
        (kind) => workTypes[kind] === type,
    ) ?? 'task';
