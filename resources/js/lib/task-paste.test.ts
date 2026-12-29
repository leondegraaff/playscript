import { expect, test } from 'vitest';
import {
    choose,
    parseCells,
    readDate,
    readSheet,
    readTasks,
} from '@/lib/task-paste';

const members = [
    { id: 1, display_name: 'Anna' },
    { id: 2, display_name: 'Bas' },
    { id: 3, display_name: 'Bas' },
];
const season = '2027-04-16';
const sheet = [
    'Het overzicht\t\t\t\t\t\t',
    '\tFase\tDeadline\tWie\tStatus\tNotitie dit jaar\tKleur',
    'Toneel\t\t\t\t\t\t',
    'Leesavond prikken\t1\t12-10-2026\tanna\tklaar\t"Doodle\nwerkt ""best"""\trood',
    'Zaal\t2\t3 nov\tBas\t\t\t',
    'Kaartverkoop\t\t\t\t\t\t',
    'Affiches\t3\teind maart\tPim\t\t\t',
    'Decor\t\t\t\t\t\t',
    'Doek\tLaatste week\t\t\t\t\t',
].join('\r\n');

test('a sheet with groups, periods, breaks in cells and no heading above the tasks', () => {
    const read = readSheet(sheet);
    expect(read.columns.map(({ kind }) => kind)).toEqual([
        'title',
        'period',
        'due_date',
        'owner',
        'skip',
        'previous_note',
        'skip',
    ]);

    const tasks = readTasks(read, members, season);
    expect(
        tasks.map(({ title, group, department, period }) => [
            title,
            group ?? department,
            period,
        ]),
    ).toEqual([
        ['Leesavond prikken', 'Toneel', 'Periode 1'],
        ['Zaal', 'Toneel', 'Periode 2'],
        ['Affiches', 'Kaartverkoop', 'Periode 3'],
        ['Doek', 'set', 'Laatste week'],
    ]);
    expect(tasks[0]).toMatchObject({
        due_date: '2026-10-12',
        owner_member_id: 1,
        previous_note: 'Doodle\nwerkt "best"',
    });
    // Two of that name: nobody knows which.
    expect(tasks[1]).toMatchObject({
        due_date: '2026-11-03',
        owner_member_id: null,
        owner: 'Bas',
    });
    expect(tasks[2]).toMatchObject({
        due_date: null,
        unread: 'eind maart',
        owner: 'Pim',
    });
});

test('one column is a list of tasks', () => {
    expect(
        readTasks(readSheet('Bar\nGlazen\n'), [], season).map((e) => e.title),
    ).toEqual(['Bar', 'Glazen']);
});

test('without headings nothing is guessed', () => {
    const read = readSheet('Bar\tanna@example.com\nGlazen\t06');
    expect(read.columns.map(({ kind }) => kind)).toEqual(['skip', 'skip']);
    expect(readTasks(read, [], season)).toEqual([]);
    expect(
        readTasks(
            { ...read, columns: choose(read.columns, 0, 'title') },
            [],
            season,
        ),
    ).toHaveLength(2);
});

test('a line of its own with nothing below it is a task', () => {
    const read = readSheet('Taak\tWie\nToneel\t\nZaal\tPim\nBar\t');
    expect(
        readTasks(read, [], season).map(({ title, group }) => [title, group]),
    ).toEqual([
        ['Zaal', 'Toneel'],
        ['Bar', 'Toneel'],
    ]);
});

test('there is one column with tasks and there can be more with notes', () => {
    const { columns } = readSheet('Taak\tWie\tNotitie\nA\tB\tC');
    expect(choose(columns, 1, 'title').map(({ kind }) => kind)).toEqual([
        'skip',
        'title',
        'previous_note',
    ]);
    expect(choose(columns, 1, 'previous_note').map(({ kind }) => kind)).toEqual(
        ['title', 'previous_note', 'previous_note'],
    );
});

test('a long title keeps all its words', () => {
    const long = 'woord '.repeat(30).trim();
    const [task] = readTasks(readSheet(`Taak\n${long}`), [], season);
    expect(task.title).toHaveLength(100);
    expect(task.instructions).toBe(long);
});

test.each([
    ['12-3-2027', '2027-03-12'],
    ['12/03/27', '2027-03-12'],
    ['2027-03-12', '2027-03-12'],
    ['za 12 maart', '2027-03-12'],
    ['zaterdag 12 mrt. 2027', '2027-03-12'],
    ['1 okt', '2026-10-01'],
    ['17-4', '2027-04-17'],
    ['31-2-2027', null],
    ['week 12', null],
    ['eind mei', null],
    ['12', null],
    ['12 stuks', null],
])('%s', (text, date) => {
    expect(readDate(text, season)).toBe(date);
});

test('cells keep what is in them', () => {
    expect(parseCells('a\t"b\tc"\n5" buis\td')).toEqual([
        ['a', 'b\tc'],
        ['5" buis', 'd'],
    ]);
});
