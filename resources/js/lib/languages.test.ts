import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { sceneHeading } from '@/editor/scenes';
import { readDate, readSheet } from '@/lib/task-paste';

/* What works in each language, whatever the reader reads. */

const season = '2027-04-17';

describe('a sheet in another language', () => {
    it.each([
        ['Sa., 20. März 2027', '2027-03-20'],
        ['10. Dezember', '2026-12-10'],
        ['samedi 1er août 2026', '2026-08-01'],
        ['5 juin 2026', '2026-06-05'],
        ['5 juillet 2026', '2026-07-05'],
        ['miércoles 10 de noviembre de 2026', '2026-11-10'],
        ['3 de enero', '2027-01-03'],
        ['ven 12 marzo', '2027-03-12'],
        ['1º ottobre 2026', '2026-10-01'],
        ['4 gennaio', '2027-01-04'],
        ['9 blabla', null],
    ])('reads %s', (text, date) => {
        expect(readDate(text, season)).toBe(date);
    });

    it.each([
        'Aufgabe\tAbteilung\tFrist\tWer\tAnleitung',
        'Tâche\tPôle\tÉchéance\tQui\tConsignes',
        'Tarea\tDepartamento\tFecha límite\tQuién\tInstrucciones',
        'Attività\tReparto\tScadenza\tChi\tIstruzioni',
    ])('knows the columns of %s', (header) => {
        const { columns } = readSheet(`${header}\na\tb\tc\td\te`);

        expect(columns.map(({ kind }) => kind)).toEqual([
            'title',
            'group',
            'due_date',
            'owner',
            'instructions',
        ]);
    });
});

it.each(['Szene 3', 'Scène 3', 'Escena 3', 'Scena 3', 'Scene 3'])(
    'recognises %s as a heading',
    (heading) => {
        expect(sceneHeading(heading, true)).toMatchObject({ number: '3' });
    },
);

describe('German', () => {
    afterEach(() => vi.resetModules());

    it('keeps the capital of a noun halfway a sentence', async () => {
        const { inText } = await import('@/lib/i18n');
        expect(inText('Opname')).toBe('opname');

        vi.resetModules();
        vi.stubGlobal('interfaceTexts', { language: 'de', texts: {} });
        const german = await import('@/lib/i18n');
        expect(german.inText('Aufnahme')).toBe('Aufnahme');
        expect(german.decimal(2.5)).toBe('2,5');
    });
});
