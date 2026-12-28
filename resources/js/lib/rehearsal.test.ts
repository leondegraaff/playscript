import { expect, it } from 'vite-plus/test';
import {
    divideEvening,
    nextStart,
    picksQuery,
    readinessLabel,
    suggestionLabel,
} from '@/lib/rehearsal';
import type { SceneReadiness } from '@/types';

const pick = (scene_id: number, start_time: string) => ({
    scene_id,
    scene_part_id: null,
    generation_id: null,
    start_time,
});

const ready = (with_: Partial<SceneReadiness> = {}): SceneReadiness => ({
    total: 4,
    available: 4,
    missing: [],
    from: null,
    until: null,
    ...with_,
});

it('puts who comes later at the end, on the quarter', () => {
    const [first, second] = [{ from: '20:00' }, { from: null }];

    expect(divideEvening('19:30', '21:30', [first, second])).toEqual([
        { scene: second, start_time: '19:30' },
        { scene: first, start_time: '20:30' },
    ]);
    expect(
        divideEvening('19:30', '21:30', [second, second, second]).map(
            ({ start_time }) => start_time,
        ),
    ).toEqual(['19:30', '20:00', '20:45']);
});

it('never starts a scene before it is complete', () => {
    expect(
        divideEvening('19:30', '21:30', [{ from: '20:00' }])[0]?.start_time,
    ).toBe('20:00');
});

it('starts the next scene three quarters later, within the evening', () => {
    expect(nextStart([], '19:30', '21:30')).toBe('19:30');
    expect(nextStart([pick(4, '19:30')], '19:30', '21:30')).toBe('20:15');
    expect(nextStart([pick(4, '21:00')], '19:30', '21:30')).toBe('21:00');
});

it('names the picks for the server', () => {
    expect(
        picksQuery([
            pick(4, '19:30'),
            { ...pick(1, '20:15'), generation_id: 2 },
        ]),
    ).toBe('4.0.0@19:30,1.0.2@20:15');
});

it('tells whether a scene can be done', () => {
    expect(readinessLabel(ready({ total: 0 }))).toBe('Nog niemand in de tekst');
    expect(readinessLabel(ready())).toBe('Compleet');
    expect(readinessLabel(ready({ from: '20:00' }))).toBe(
        'Compleet vanaf 20:00',
    );
    expect(
        readinessLabel(
            ready({
                missing: [
                    {
                        member_id: 1,
                        name: 'Jurre',
                        roles: ['Vader'],
                        answer: { status: 'no', from: null, until: null },
                    },
                    {
                        member_id: 2,
                        name: 'Freya',
                        roles: ['Klant'],
                        answer: { status: 'none', from: null, until: null },
                    },
                    {
                        member_id: null,
                        name: null,
                        roles: ['Dries'],
                        answer: null,
                    },
                ],
            }),
        ),
    ).toBe('Mist Jurre, Freya (geen reactie), Dries (niet bezet)');
});

it('tells why a scene fits', () => {
    const suggestion = {
        scene_id: 1,
        number: '1',
        title: '',
        shared: 4,
        from: null,
    };

    expect(suggestionLabel({ ...suggestion, extra: 3, same_set: true })).toBe(
        '3 spelers extra, zelfde decor',
    );
    expect(suggestionLabel({ ...suggestion, extra: 0, same_set: false })).toBe(
        'Zelfde spelers',
    );
});
