import type { BlockType } from '@/editor/schema';

export type PracticeMode = 'read' | 'listen' | 'partner' | 'cue';

/** A paragraph of the scene, or a number; without `line` nobody says it. */
export type PracticeCard = {
    uid: string;
    type: BlockType | 'music';
    parts: { text: string; is_direction: boolean }[];
    /** What a voice says. */
    spoken: string;
    line?: {
        speaker: string;
        is_mine: boolean;
        cue: string;
        changed_in: number | null;
        /** Whose recording of the changed text is still to come. */
        awaited: string | null;
        recording: { id: number; by: string; tag: string | null } | null;
    };
    /** A number with a recording of the band. */
    music?: {
        id: number;
        title: string;
        duration_ms: number | null;
        tag: string | null;
    };
};

export type PracticeSettings = {
    read_directions: boolean;
    play_music: boolean;
    auto_advance: boolean;
    tempo: number;
};

/** What the voice of the server says, per paragraph. */
export type PracticeSpeech = {
    clips: Record<string, { id: number; tag: string }>;
    /** Else the server is still at work. */
    is_complete: boolean;
};
