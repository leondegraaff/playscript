import { t } from '@/lib/i18n';
import { departments } from '@/lib/members';
import { addDays } from '@/lib/planning';
import type { Department } from '@/types';

/**
 * Tasks that were copied from a spreadsheet. Everything happens here; the
 * server only gets what was ticked.
 */

export const MOST_ROWS = 300;
export const MOST_TITLE = 100;

export const columnKinds = [
    'skip',
    'title',
    'group',
    'period',
    'due_date',
    'owner',
    'instructions',
    'previous_note',
] as const;
export type ColumnKind = (typeof columnKinds)[number];

/** Several columns can go in these, under each other. */
const repeatable: ColumnKind[] = ['skip', 'instructions', 'previous_note'];

export type Column = {
    index: number;
    header: string;
    /** The first thing that is in it. */
    sample: string;
    kind: ColumnKind;
};

export type Sheet = { columns: Column[]; rows: string[][] };

const clean = (text: string) => text.replace(/\s+/g, ' ').trim();
export const keyOf = (text: string) => clean(text).toLocaleLowerCase();

/** Cells with a tab or a line break in them stand between quotes. */
export function parseCells(text: string): string[][] {
    const rows: string[][] = [[]];
    let cell = '';
    let isQuoted = false;

    for (let i = 0; i < text.length; i++) {
        const char = text[i];

        if (isQuoted) {
            if (char !== '"') {
                cell += char;
            } else if (text[i + 1] === '"') {
                cell += '"';
                i++;
            } else {
                isQuoted = false;
            }
        } else if (char === '"' && cell === '') {
            isQuoted = true;
        } else if (char === '\t' || char === '\n') {
            rows.at(-1)!.push(cell.trim());
            cell = '';

            if (char === '\n') {
                rows.push([]);
            }
        } else if (char !== '\r') {
            cell += char;
        }
    }

    rows.at(-1)!.push(cell.trim());

    return rows.filter((row) => row.some(Boolean));
}

const words: [ColumnKind, RegExp][] = [
    [
        'title',
        /^(taak|taken|wat|klus|actie|to ?do|omschrijving|onderwerp|tasks?|what|jobs?|actions?|description|subject|aufgaben?|beschreibung|t[âa]ches?|quoi|tareas?|qu[ée]|descripci[óo]n|compit[oi]|attivit[àa]|cosa|descrizione)$/,
    ],
    [
        'group',
        /^(groep|afdeling|categorie|onderdeel|commissie|team|group|department|category|committee|gruppe|abteilung|kategorie|bereich|groupe|d[ée]partement|p[ôo]le|cat[ée]gorie|[ée]quipe|grupo|departamento|equipo|categor[íi]a|gruppo|reparto|squadra)$/,
    ],
    [
        'period',
        /^(periode|fase|period|phase|zeitraum|p[ée]riode|periodo|per[íi]odo|fase)$/,
    ],
    [
        'due_date',
        /^(deadline|datum|klaar op|voor wanneer|wanneer|uiterlijk|date|due( date| by)?|ready by|by when|when|datum|f[äa]llig( am)?|frist|wann|bis wann|fertig bis|[ée]ch[ée]ance|date limite|quand|pour quand|fecha( l[íi]mite)?|plazo|cu[áa]ndo|data|scadenza|quando|entro)$/,
    ],
    [
        'owner',
        /^(wie|door wie|naam|eigenaar|verantwoordelijke?|who|by whom|name|owner|responsible|assigned to|wer|zust[äa]ndig|verantwortliche?r?|qui|nom|responsable|qui[ée]n|nombre|chi|nome|responsabile)$/,
    ],
    [
        'instructions',
        /^(uitleg|toelichting|hoe|instructies?|werkwijze|explanation|how|how to|instructions?|details|anleitung|erkl[äa]rung|wie|consignes?|explications?|comment|instrucciones|explicaci[óo]n|c[óo]mo|istruzioni|spiegazione|come)$/,
    ],
    [
        'previous_note',
        /^(notities?|opmerking(en)?|notes?|remarks?|comments?|notiz(en)?|bemerkung(en)?|anmerkung(en)?|remarques?|notas?|observaci[óo]n(es)?|osservazion[ei])\b|\b(notities?|opmerking(en)?|notes?|remarks?|comments?|notiz(en)?|bemerkung(en)?|anmerkung(en)?|remarques?|notas?|observaci[óo]n(es)?|osservazion[ei])$/,
    ],
];

const kindOf = (header: string): ColumnKind =>
    words.find(([, pattern]) => pattern.test(keyOf(header)))?.[0] ?? 'skip';

export function readSheet(text: string): Sheet {
    const all = parseCells(text);
    const width = Math.max(0, ...all.map((row) => row.length));
    // A sheet can begin with a title of its own.
    const head = all.findIndex((row) => {
        const known = row.map(kindOf).filter((kind) => kind !== 'skip');

        return known.length > 1 || known.includes('title');
    });
    const rows = all.slice(head + 1);
    const seen = new Set<ColumnKind>();
    const columns = Array.from({ length: width }, (_, index): Column => {
        const header = clean(all[head]?.[index] ?? '');
        const kind = kindOf(header);
        const isTaken = seen.has(kind) && !repeatable.includes(kind);
        seen.add(kind);

        return {
            index,
            header,
            sample: clean(rows.find((row) => row[index])?.[index] ?? ''),
            kind: isTaken ? 'skip' : kind,
        };
    }).filter(({ sample }) => sample !== '');

    // The column with the tasks often has nothing above it.
    if (!seen.has('title')) {
        const first =
            columns.length === 1
                ? columns[0]
                : head >= 0
                  ? columns.find(({ header }) => header === '')
                  : undefined;

        if (first) {
            first.kind = 'title';
        }
    }

    return { columns, rows };
}

/** Of most kinds there is one; the other column lets go. */
export const choose = (
    columns: Column[],
    index: number,
    kind: ColumnKind,
): Column[] =>
    columns.map((column) =>
        column.index === index
            ? { ...column, kind }
            : column.kind === kind && !repeatable.includes(kind)
              ? { ...column, kind: 'skip' }
              : column,
    );

/** How a month begins, in each of the languages. */
const months = [
    /^(jan|jän|ene|gen)/,
    /^(feb|fév|fev)/,
    /^(mrt|maa|mar|mär|mae)/,
    /^(apr|avr|abr)/,
    /^(mei|may|mai|mag)/,
    /^(jun|juin|giu)/,
    /^(jul|juil|lug)/,
    /^(aug|aoû|aou|ago)/,
    /^(sep|set)/,
    /^(okt|oct|ott)/,
    /^nov/,
    /^(dec|dez|déc|dic)/,
];
const monthOf = (name: string) =>
    1 + months.findIndex((month) => month.test(name));

/**
 * '12-3-2027', '12/3', 'za 12 maart' or '2027-03-12', the day first. Without a
 * year it is the one in the season that leads to the premiere. Null when it
 * is no date.
 */
export function readDate(text: string, season: string): string | null {
    const typed = clean(text).toLowerCase();
    const iso = /^(\d{4})-(\d{1,2})-(\d{1,2})$/.exec(typed);
    const [, d, m, y] =
        /^(?:\p{L}{2,10}\.?,? )?(\d{1,2})(?:er|º|°)?(?:[-/.] ?| )(?:de )?(\d{1,2}|\p{L}{3,10})\.?(?:[-/. ] ?(?:de )?(\d{4}|\d{2}))?$/u.exec(
            typed,
        ) ?? [];
    const day = Number(iso?.[3] ?? d);
    const month = Number(iso?.[2]) || Number(m) || monthOf(m ?? '');
    const inYear = (year: number) => {
        const date = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        const real = new Date(`${date}T00:00:00Z`);

        // 31 februari is geen dag.
        return !Number.isNaN(real.getTime()) &&
            real.toISOString().slice(0, 10) === date
            ? date
            : null;
    };

    if (!iso && !d) {
        return null;
    }

    if (iso || y) {
        return inYear(Number(iso?.[1] ?? (y.length === 2 ? `20${y}` : y)));
    }

    const from = addDays(season, -300);
    const year = Number(from.slice(0, 4));

    return (
        [inYear(year), inYear(year + 1)].find(
            (date) => date !== null && date >= from,
        ) ?? null
    );
}

export type PastedTask = {
    key: number;
    title: string;
    department: Department | null;
    group: string | null;
    period: string | null;
    due_date: string | null;
    /** What stands there and is not a date. */
    unread: string | null;
    owner_member_id: number | null;
    owner: string | null;
    instructions: string | null;
    previous_note: string | null;
};

/** Only a number is no name. */
const periodName = (text: string) =>
    /^\d+$/.test(text)
        ? t('tasks.paste.period_number', { number: text })
        : text.slice(0, 50);

export function readTasks(
    { columns, rows }: Sheet,
    members: { id: number; display_name: string }[],
    season: string,
): PastedTask[] {
    const of = (kind: ColumnKind) => columns.filter((c) => c.kind === kind);
    const title = of('title')[0]?.index;

    if (title === undefined) {
        return [];
    }

    const text = (row: string[], kind: ColumnKind) =>
        of(kind)
            .map(({ index }) => row[index] ?? '')
            .filter(Boolean)
            .join('\n');
    // A name on a line of its own is the group of what stands below it.
    const isAlone = (row?: string[]) =>
        columns.length > 1 &&
        Boolean(row?.[title]) &&
        row!.filter(Boolean).length === 1;
    const tasks: PastedTask[] = [];
    let heading: string | null = null;

    rows.forEach((row, key) => {
        const next = rows[key + 1];

        if (isAlone(row) && next && !isAlone(next)) {
            heading = clean(row[title]).slice(0, 50);

            return;
        }

        const name = clean(row[title] ?? '');

        if (name === '') {
            return;
        }

        const place = clean(text(row, 'group')).slice(0, 50) || heading;
        const department =
            departments.find(
                (each) =>
                    place && keyOf(t(`department.${each}`)) === keyOf(place),
            ) ?? null;
        const due = clean(text(row, 'due_date'));
        const date = due ? readDate(due, season) : null;
        const owner = clean(text(row, 'owner'));
        const same = members.filter(
            ({ display_name }) => keyOf(display_name) === keyOf(owner),
        );
        const member = owner && same.length === 1 ? same[0] : null;

        tasks.push({
            key,
            // Nothing of a long one gets lost.
            title: name.slice(0, MOST_TITLE),
            instructions:
                [name.length > MOST_TITLE && name, text(row, 'instructions')]
                    .filter(Boolean)
                    .join('\n') || null,
            department,
            group: department ? null : place,
            period: periodName(clean(text(row, 'period'))) || null,
            due_date: date,
            unread: due && !date ? due : null,
            owner_member_id: member?.id ?? null,
            owner: member?.display_name ?? (owner || null),
            previous_note: text(row, 'previous_note') || null,
        });
    });

    return tasks;
}
