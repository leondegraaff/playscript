import type { InventoryPiece } from './inventory';
import type { Department, SceneRef } from './production';

export type WorkKind = 'prop' | 'element' | 'item' | 'cue' | 'task';

export type WorkGroup = 'todo' | 'doing' | 'done';

/** How something gets here. */
export type Acquire = 'bring' | 'borrow' | 'buy' | 'make';

/** What everything that has to be done has in common. */
export type Work = {
    id: number;
    status: string;
    group: WorkGroup;
    is_late: boolean;
    /** No longer in the script. */
    is_orphaned: boolean;
    owner_member_id: number | null;
    owner: string | null;
    /** For whoever is looking to arrange. */
    is_mine: boolean;
    due_date: string | null;
    /** Its own day, or the end of its period. */
    deadline: string | null;
    note: string | null;
    /** Not there when this member may not know. */
    cost_cents?: number | null;
    can_edit: boolean;
    can_progress: boolean;
};

/** Any kind of work, as the board shows it. */
export type WorkCard = Work & {
    /** As the server names the kind. */
    type: 'prop' | 'set_element' | 'look_item' | 'cue' | 'task';
    title: string;
    department: Department | null;
    /** 'Scène 1 en 4' */
    scenes: string | null;
    /** Of a loose task only, as the fields below. */
    task_group_id?: number | null;
    task_group?: string | null;
    task_period_id?: number | null;
    /** In the production it was taken from, for whoever has it to do. */
    previous?: {
        owner: string | null;
        note: string | null;
        /** The same person here. */
        member_id: number | null;
    } | null;
    /** How it is done, every year the same. */
    instructions?: string | null;
    /** Of a loose task: who do it together with the owner. */
    helpers?: WorkOwner[];
    is_helper?: boolean;
    /** Also who helps, and not only the work itself. */
    can_manage?: boolean;
    /** Where it opens; the pages with tasks open those themselves. */
    url: string;
};

/** Tasks of a kind that no department has. */
export type TaskGroup = { id: number; name: string };

/** A part of the year. */
export type TaskPeriod = {
    id: number;
    name: string;
    start_date: string | null;
    end_date: string | null;
};

/** The first performance moved, and this could go along. */
export type PremiereChange = {
    from: string;
    to: string;
    deadlines: number;
    periods: number;
};

/** What both pages with tasks give the form. */
export type TaskLayout = {
    taskGroups: TaskGroup[];
    taskPeriods: TaskPeriod[];
};

export type WorkOwner = { id: number; display_name: string };

/** Someone who can help, with what makes them likely. */
export type HelperOption = WorkOwner & {
    departments: Department[];
    /** Asked for once. */
    wanted: Department[];
    custom: number[];
};

export type Prop = Work & {
    name: string;
    inventory: InventoryPiece[];
    location: string | null;
    acquire: Acquire | null;
    photo: string | null;
    uses: { scene: SceneRef; used_by: string[] }[];
};

export type ShowDay = {
    id: number;
    date: string;
    label: string;
    start_time: string;
};

/** One player in the make-up room. */
export type MakeupRow = {
    member_id: number;
    player: string;
    role: string;
    chair: number;
    position: number;
    duration_minutes: number;
    start: string;
    end: string;
    entrance: string | null;
    is_later: boolean;
    is_done: boolean;
    /** Minutes until they are needed; not for players. */
    margin?: number;
    is_tight?: boolean;
    is_roomy?: boolean;
};

export type CheckRound = 'preset' | 'during' | 'strike';

export type SetElement = Work & {
    name: string;
    inventory: InventoryPiece[];
    acquire: Acquire | null;
    photo: string | null;
    scenes: SceneRef[];
    /** Marked in the script, so it cannot be removed. */
    is_marked: boolean;
};

export type SetScene = SceneRef & {
    setting: string | null;
    states: Partial<
        Record<
            number,
            {
                state: string;
                changed_by: string | null;
                inherited: boolean;
                change_seconds: number | null;
            }
        >
    >;
    photo: string | null;
};

export type Changeover = {
    from: SceneRef;
    to: SceneRef;
    music: string[];
    changes: {
        element_id: number;
        element: string;
        was: string | null;
        becomes: string;
        by: string | null;
    }[];
    stays: string[];
    /** As long as the slowest piece takes, if known. */
    seconds: number | null;
    /** Takes longer than the script leaves for it. */
    is_tight: boolean;
};

/** What a task of a build day can be about. */
export type BuildDayWork = {
    key: string;
    label: string;
    type: 'set_element' | 'prop' | 'task';
};

export type CueKind = 'light' | 'sound';

export type CueRow = {
    id: number;
    /** 'L2a' */
    label: string;
    kind: CueKind;
    scene: SceneRef | null;
    moment: string | null;
    text: string;
};

export type Cue = Work &
    CueRow & {
        /** In the words of the department; without it the script speaks. */
        description: string | null;
        /** Null when it was added by hand. */
        script_text: string | null;
        can_remove: boolean;
    };

export type LookItem = Work & {
    name: string;
    inventory: InventoryPiece[];
    acquire: Acquire | null;
};

/** How one player looks in one role. */
export type Look = {
    id: number;
    /** 'Marilou A' */
    name: string;
    player: string;
    generation_id: number | null;
    description: string | null;
    makeup_note: string | null;
    makeup_minutes: number | null;
    /** 'Scène 8, deel 3', from the script. */
    scenes: string;
    can_add_photo: boolean;
    photos: { id: number; url: string; can_remove: boolean }[];
    items: LookItem[];
};

/** From one look to another; follows from the script. */
export type CostumeChange = {
    key: string;
    player: string;
    from: { id: number; name: string };
    to: { id: number; name: string };
    to_scene_id: number;
    to_scene_part_id: number | null;
    /** 'Scène 5 naar 6' */
    when: string;
    /** In seconds from the start of the evening, to sort by. */
    start: number;
    seconds: number;
    is_measured: boolean;
    is_tight: boolean;
    what: string | null;
    /** 'Mila, coulisse links' */
    help: string | null;
    helper_member_id: number | null;
    helper_location: string | null;
    no_help_needed: boolean;
};
