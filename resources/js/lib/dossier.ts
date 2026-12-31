import { t } from '@/lib/i18n';
import type { DossierContent, DossierKind, DossierPart } from '@/types';

/** In the order of the page, as App\Enums\DossierPart. */
export const dossierKinds: DossierKind[] = [
    'intro',
    'traits',
    'background',
    'life',
    'drive',
    'arc',
    'voice',
    'appearance',
    'habits',
    'beliefs',
    'facts',
    'secret',
    'custom',
];

export const kindName = (kind: DossierKind, name: string) =>
    t(`dossier.part.${kind}`, { name });

export const partName = (part: DossierPart, name: string) =>
    part.title ?? kindName(part.kind, name);

/** What can still be added: each once, and any number of own headings. */
export const missingKinds = (parts: DossierPart[]): DossierKind[] =>
    dossierKinds.filter(
        (kind) =>
            kind === 'custom' || !parts.some((part) => part.kind === kind),
    );

/** What sharing the dossier would show. A secret stays one. */
export const shareable = (parts: DossierPart[]): DossierPart[] =>
    parts.filter((part) => part.is_shared === false && part.kind !== 'secret');

/** To begin with. The names are ready to be filled in. */
export function emptyContent(kind: DossierKind): DossierContent {
    switch (kind) {
        case 'intro':
            return {
                facts: [
                    t('dossier.age'),
                    t('dossier.job'),
                    t('dossier.born'),
                    t('dossier.lives'),
                ].map((name) => ({ name, value: null })),
            };
        case 'life':
            return { moments: [{ when: null, what: null, is_secret: false }] };
        default:
            return {};
    }
}

/** The same part as it is now: someone else may have made or removed it. */
export const findPart = (
    parts: DossierPart[],
    { kind, id }: { kind: DossierKind; id?: number },
): DossierPart | undefined =>
    parts.find((part) =>
        kind === 'custom'
            ? id !== undefined && part.id === id
            : part.kind === kind,
    );

export function moved<Row>(rows: Row[], from: number, to: number): Row[] {
    const next = [...rows];
    next.splice(to, 0, ...next.splice(from, 1));

    return next;
}

/** 'Zorgzaam, koppig' at once is two. */
export const splitTraits = (text: string): string[] =>
    text
        .split(',')
        .map((trait) => trait.trim())
        .filter(Boolean);
