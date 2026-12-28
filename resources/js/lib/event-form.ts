import type {
    AskedMember,
    CalledGroup,
    Department,
    EventKind,
    EventMoment,
    EventStatus,
    ScenePick,
} from '@/types';

export type EventFormData = {
    kind: EventKind;
    title: string;
    date: string;
    start_time: string;
    end_time: string;
    location: string;
    address: string;
    contact_name: string;
    contact_phone: string;
    message: string;
    groups: CalledGroup[];
    moments: EventMoment[];
    scenes: ScenePick[];
    department: Department | '';
    helpers_needed: string;
    signup_deadline: string;
    /** `work` is what it is about, as 'prop:12'. */
    tasks: { title: string; work: string | null }[];
    slot_minutes: string;
    slot_assignment: 'self' | 'director';
    bring_along: string;
};

/** An event as the server has it. */
export type SavedEvent = Omit<
    EventFormData,
    | 'title'
    | 'location'
    | 'address'
    | 'contact_name'
    | 'contact_phone'
    | 'message'
    | 'scenes'
    | 'department'
    | 'helpers_needed'
    | 'signup_deadline'
    | 'slot_minutes'
    | 'slot_assignment'
    | 'bring_along'
> & {
    id: number;
    status: EventStatus;
    title: string | null;
    location: string | null;
    address: string | null;
    contact_name: string | null;
    contact_phone: string | null;
    message: string | null;
    department: Department | null;
    helpers_needed: number | null;
    signup_deadline: string | null;
    slot_minutes: number | null;
    slot_assignment: 'self' | 'director' | null;
    bring_along: string | null;
};

const crew = ['department:set', 'department:tech'];

/** Whom an event of a kind usually calls. */
const usual: Record<EventKind, string[]> = {
    rehearsal: [],
    run_through: [...crew, 'cast', 'department:band'],
    dress_rehearsal: [
        ...crew,
        'department:props',
        'department:wardrobe',
        'cast',
        'department:band',
    ],
    performance: [
        ...crew,
        'department:props',
        'department:wardrobe',
        'cast',
        'department:band',
    ],
    build_day: ['department:set'],
    fitting: ['cast'],
};

export const isWholePlay = (kind: EventKind) =>
    kind === 'run_through' ||
    kind === 'dress_rehearsal' ||
    kind === 'performance';

/** Whose event it usually is. */
export const usualDepartment = (kind: EventKind): Department =>
    kind === 'fitting' ? 'wardrobe' : 'set';

/** The times of a fitting; only whole ones fit. */
export function slotTimes(start: string, end: string, minutes: number) {
    const total = (time: string) => {
        const [hours = 0, rest = 0] = time.split(':').map(Number);

        return hours * 60 + rest;
    };
    const times: string[] = [];

    for (
        let time = total(start);
        minutes >= 5 && time + minutes <= total(end);
        time += minutes
    ) {
        times.push(
            [Math.floor(time / 60), time % 60]
                .map((part) => String(part).padStart(2, '0'))
                .join(':'),
        );
    }

    return times;
}

/** Only groups with someone in them. */
export const usualGroups = (
    kind: EventKind,
    people: AskedMember[],
): CalledGroup[] =>
    usual[kind]
        .filter((key) => people.some(({ groups }) => groups.includes(key)))
        .map((key) => ({ key, call_time: null, note: null }));

export const inGroups = (
    people: AskedMember[],
    keys: string[],
): AskedMember[] =>
    people.filter(({ groups }) => groups.some((key) => keys.includes(key)));
