export type DayPart = 'whole' | 'first_half' | 'second_half';

/** The places of a build day. */
export type Signup = {
    needed: number | null;
    deadline: string | null;
    tasks: { id: number; title: string; url: string | null }[];
    helpers: { id: number; name: string; part: string | null }[];
    parts: { key: DayPart; label: string }[];
    own_part: DayPart | null;
    can_sign_up: boolean;
    can_withdraw: boolean;
};

/** The times of a fitting; without a name one is free. */
export type Fitting = {
    minutes: number;
    bring_along: string | null;
    can_choose: boolean;
    can_assign: boolean;
    slots: {
        id: number;
        start_time: string;
        name: string | null;
        is_own: boolean;
    }[];
    /** Who has no time yet, for whoever divides them. */
    waiting: { id: number; name: string }[];
};
