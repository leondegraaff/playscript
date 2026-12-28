export type RecordingGroup = 'done' | 'todo' | 'again' | 'rejected';

/** A line of the player who looks. */
export type RecordingLine = {
    id: number;
    role: string;
    text: { text: string; is_direction: boolean }[];
    /** Of the words, so that nobody records a text that just changed. */
    hash: string;
    cue: { speaker: string; text: string } | null;
    group: RecordingGroup;
    changed_in: number | null;
    recording: {
        id: number;
        status: 'processing' | 'ok' | 'failed' | 'stale' | 'rejected';
        duration_ms: number | null;
        director_note: string | null;
        /** Null as long as there is nothing to hear yet. */
        tag: string | null;
    } | null;
};
