/** Less than this is a wrong tap, not a scene. */
const SHORTEST = 5;

/** What one device knows while it clocks a run-through. Times are in ms. */
export type ClockState = {
    /** The place in the evening. */
    step: number;
    /** When it last started to run; null while it stands still. */
    startedAt: number | null;
    /** What it ran before that, in this step. */
    before: number;
    /** What was clocked, in seconds by the key of the step. */
    times: Record<string, number>;
};

export const start = (step: number, now: number): ClockState => ({
    step,
    startedAt: now,
    before: 0,
    times: {},
});

/** By the time of day, so a screen that slept does not matter. */
export const elapsed = ({ startedAt, before }: ClockState, now: number) =>
    before + (startedAt === null ? 0 : Math.max(0, now - startedAt));

/** Notes the time of this step and goes on with the next one. */
export function next(
    state: ClockState,
    keys: string[],
    now: number,
): ClockState {
    const seconds = Math.round(elapsed(state, now) / 1000);
    const times =
        seconds < SHORTEST
            ? state.times
            : { ...state.times, [keys[state.step]!]: seconds };

    return { step: state.step + 1, startedAt: now, before: 0, times };
}

/** The last tap was too early: the step before goes on as if it never was. */
export function back(
    state: ClockState,
    keys: string[],
    now: number,
): ClockState {
    const step = Math.max(0, state.step - 1);
    const { [keys[step]!]: seconds = 0, ...times } = state.times;

    return {
        step,
        startedAt: now,
        before: seconds * 1000 + elapsed(state, now),
        times,
    };
}

export const pause = (state: ClockState, now: number): ClockState => ({
    ...state,
    startedAt: null,
    before: elapsed(state, now),
});

export const resume = (state: ClockState, now: number): ClockState => ({
    ...state,
    startedAt: now,
});
