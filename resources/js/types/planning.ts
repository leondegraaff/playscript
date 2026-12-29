import type { Does } from './production';

export type EventKind =
    | 'rehearsal'
    | 'run_through'
    | 'dress_rehearsal'
    | 'performance'
    | 'build_day'
    | 'fitting';

export type AnswerStatus = 'yes' | 'maybe' | 'no' | 'partial' | 'none';

export type Answer = {
    status: AnswerStatus;
    from: string | null;
    until: string | null;
};

/** 'cast', 'generation:3' or 'department:band'. */
export type GroupOption = { key: string; label: string };

export type PlanningMember = Does & {
    id: number;
    name: string;
    roles: string[];
    groups: string[];
};

export type CandidateDate = {
    id: number;
    date: string;
    start_time: string;
    end_time: string;
    kind: EventKind | null;
};

export type EventStatus = 'draft' | 'published';

export type EventRow = {
    id: number;
    kind: EventKind;
    label: string;
    date: string;
    start_time: string;
    end_time: string;
    status: EventStatus;
    groups: string[];
    called: number;
    /** How long the list for the cleaning up is; only the director knows. */
    cleanup_jobs: number;
    cancelled: number;
    first_call: string | null;
    /** Taken and available, where people take a place themselves. */
    places: { taken: number; total: number | null } | null;
    group_keys: string[];
    /** Text for the group chat; a draft has none. */
    message: string | null;
    can_edit: boolean;
};

export type CalledGroup = {
    key: string;
    call_time: string | null;
    note: string | null;
};

export type EventMoment = { time: string; title: string; note: string | null };

/** Someone with their answer for the date in the form, if we may see it. */
export type AskedMember = PlanningMember & { answer: Answer | null };

export type OwnResponse = 'none' | 'coming' | 'cancelled';

/** Someone's own place at an event. */
export type OwnCall = {
    call_time: string;
    response: OwnResponse;
    reason: string | null;
    can_respond: boolean;
    /** Not after giving up a place that others can take. */
    can_come: boolean;
    /** 'Tot 15:00' or 'Tijdslot van 20 minuten'. */
    part: string | null;
};

export type EventSummary = {
    id: number;
    kind: EventKind;
    label: string;
    date: string;
    start_time: string;
    end_time: string;
    location: string | null;
};
