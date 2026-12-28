import type { Answer } from './planning';

/** A scene that is rehearsed, or one part or generation of it. */
export type ScenePick = {
    scene_id: number;
    scene_part_id: number | null;
    generation_id: number | null;
    start_time: string;
};

export type SceneOption = {
    id: number;
    number: string;
    title: string;
    parts: { id: number; title: string }[];
    generations: { id: number; letter: string }[];
};

/** Someone who is needed but not there; without a name nobody plays it. */
export type MissingPlayer = {
    member_id: number | null;
    name: string | null;
    roles: string[];
    answer: Answer | null;
};

export type SceneReadiness = {
    total: number;
    available: number;
    missing: MissingPlayer[];
    from: string | null;
    until: string | null;
};

export type SceneSuggestion = {
    scene_id: number;
    number: string;
    title: string;
    shared: number;
    extra: number;
    same_set: boolean;
    from: string | null;
};

/** The chosen scenes at their times, by the key of the pick. */
export type Evening = {
    scenes: Record<string, SceneReadiness>;
    calls: Record<number, string>;
    suggestions: SceneSuggestion[];
    band_from: string | null;
};

export type PlannableScene = SceneReadiness & {
    id: number;
    number: string;
    title: string;
    players: string[];
};

export type DatePlan = {
    id: number;
    scenes: PlannableScene[];
    suggestions: SceneSuggestion[];
};

export type Coverage = {
    unplanned: string[];
    mixed: {
        scene: string;
        generations: string;
        players: number;
        date: string | null;
    }[];
};
