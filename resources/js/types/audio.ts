import type { RecordingGroup, RecordingLine, SceneRef } from '@/types';

/** Someone with a part, as the director sees them. */
export type AudioPlayer = {
    id: number;
    name: string;
    roles: string[];
    groups: string[];
};

export type RecordingPlayer = AudioPlayer & {
    counts: Record<RecordingGroup, number>;
};

export type PractisingPlayer = AudioPlayer & {
    /** Where this player speaks. */
    scene_ids: number[];
    practised: Record<string, { count: number; last_on: string }>;
};

export type ReviewLine = {
    text: string;
    changed_in: number | null;
    recording: NonNullable<RecordingLine['recording']>;
};

/** One player, one scene. */
export type ChosenPlayer = {
    member_id: number;
    scene_id: number | null;
    scenes: SceneRef[];
    lines: ReviewLine[];
};

/** A number in the running order. */
export type MusicRow = {
    id: number;
    title: string;
    place: { at: 'before' | 'in' | 'after'; number: string } | null;
    /** Along with the voices when practising. */
    plays: boolean;
    is_processing: boolean;
    /** Nothing could be made of the last file. */
    has_failed: boolean;
    recording: {
        tag: string | null;
        duration_ms: number | null;
        by: string | null;
        uploaded_at: string | null;
    } | null;
};
