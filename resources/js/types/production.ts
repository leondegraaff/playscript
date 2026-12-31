import type { Language } from '@/lib/i18n';
export type Role = 'admin' | 'director' | 'writer' | 'actor';

export type Department = 'tech' | 'set' | 'props' | 'band' | 'wardrobe';

export type AnnotationKind =
    | 'entrance'
    | 'prop'
    | 'set'
    | 'light'
    | 'sound'
    | 'music'
    | 'question';

/** What a mark can point at, besides characters. */
export type Subjects = Partial<
    Record<AnnotationKind, { id: number; name: string }[]>
>;

/** What follows from the text of a scene. */
export type SceneSummary = {
    on_stage: string[];
    unknown: string[];
    props: { id: number | null; name: string; mentions: number }[];
    set: string[];
    light: string[];
    sound: string[];
    music: string[];
    free: number;
};

/** How a scene starts. */
export type SceneStart = {
    set: { element: string; state: string }[];
    light: string | null;
    music: string | null;
};

type CommentEntry = {
    id: number;
    author: string;
    body: string;
    created_at: string;
};

export type Comment = CommentEntry & {
    block_uid: string;
    quote: string | null;
    quote_start: number | null;
    /** The mark of the question it is about. */
    mark_id: string | null;
    department: Department | null;
    /** What it was made into. */
    task_id: number | null;
    resolved: boolean;
    replies: CommentEntry[];
};

export type Revision = {
    number: number;
    summary: string;
    author: string;
    created_at: string;
};

/** A scene as the writers plan it, whether or not it has text. */
export type PlanScene = {
    id: number;
    /** Empty as long as the scene is planned. */
    number: string | null;
    title: string;
    setting: string | null;
    summary: string | null;
    status: SceneStatus | 'planned';
    /** Holds text or work of others, so it cannot be planned again. */
    is_in_use: boolean;
    planned_minutes: number | null;
    /** The best there is: measured, by the text, or as planned. */
    seconds: number | null;
    /** The characters that the writers want in it. */
    planned: number[];
    /** The characters that the text puts in it; null without text. */
    in_text: number[] | null;
    ideas: Pick<Idea, 'id' | 'text' | 'url'>[];
};

export type PlanCharacter = { id: number; name: string };

export type PlanMusic = { id: number; title: string; seconds: number | null };

export type PlanRow = {
    id: number;
    scene: PlanScene | null;
    music: PlanMusic | null;
};

export type IdeaStack = { id: number; name: string };

export type IdeaReply = {
    id: number;
    author: string;
    body: string;
    is_mine: boolean;
    can_remove: boolean;
};

/** Words, a link, a photo, or some of those. */
export type Idea = {
    id: number;
    text: string | null;
    url: string | null;
    /** Changes with every new photo. */
    photo: string | null;
    /** Null when it is new, or put aside. */
    stack_id: number | null;
    is_parked: boolean;
    /** Gone when the member is. */
    author: string | null;
    can_remove: boolean;
    uses: IdeaUse[];
    replies: IdeaReply[];
};

export type IdeaThing = 'scene' | 'character' | 'prop';

/** What an idea became, or the scene it hangs on. */
export type IdeaUse = {
    id: number;
    type: IdeaThing;
    thing_id: number;
    name: string;
    is_planned: boolean;
    /** Made from the idea, and nobody did anything with it. */
    can_undo: boolean;
};

export type IdeaScene = { id: number; number: string | null; title: string };

export type SceneRef = { id: number; number: string; title: string };

export type ProductionSummary = {
    slug: string;
    name: string;
    title: string | null;
};

export type CurrentProduction = ProductionSummary & {
    /** Of the script. Not on pages that a device kept from before. */
    language?: Language;
    member: {
        display_name: string;
    } & Does;
    /** The one it uses, for whoever may look around in it. */
    inventory_id: number | null;
    /** The day the production was closed. */
    closed_on: string | null;
    /** Cancellations this member still has to handle. */
    open_cancellations: number;
    can: {
        edit_script: boolean;
        create_revision: boolean;
        manage_members: boolean;
        practice: boolean;
        /** Has lines to record. */
        record: boolean;
        review_recordings: boolean;
        manage_music: boolean;
        /** The looks of everyone; a player sees the own ones. */
        see_looks: boolean;
        own_looks: boolean;
        close: boolean;
        plan: boolean;
        /** Choosing from the inventory, collecting and bringing back. */
        use_inventory: boolean;
        arrange_work: boolean;
        oversee_planning: boolean;
        /** The kinds of marks this member may place. */
        annotate: AnnotationKind[];
        /** The departments whose lists this member may change. */
        manage: Department[];
        see_costs: Department[];
    };
};

/** What someone does in the production: one thing or several. */
export type Does = {
    does: Role[];
    departments: Department[];
    /** The departments someone leads. */
    heads: Department[];
    /** What only this production has. */
    custom: CustomRole[];
};

/** Something to do that a production named itself, such as the canteen. */
export type CustomRole = { id: number; name: string };

/** 'actor', 'department:set' or 'custom:3', to choose from. */
export type Job = { key: string; label: string };

export type PartSize = 'large' | 'small' | 'any';

/** Someone who asked to take part. */
export type Applicant = {
    id: number;
    name: string;
    email: string;
    /** The keys of what was chosen. */
    choices: string[];
    part_size: PartSize | null;
    note: string | null;
};

/** The one link for the whole group. */
export type JoinLink = {
    url: string;
    until: string;
    is_open: boolean;
    options: string[];
    qr: { size: number; path: string };
};

export type Member = Does & {
    id: number;
    display_name: string;
    email: string | null;
    has_account: boolean;
    invite_url: string | null;
    /** What was asked for before, by key. */
    asked: string[];
};

export type CharacterKind = 'lead' | 'supporting' | 'group';

/** As in config/voices.php. */
export type ServerVoice =
    | 'man'
    | 'man_low'
    | 'man_high'
    | 'man_deep'
    | 'woman'
    | 'woman_low'
    | 'woman_high'
    | 'woman_bright';

export type Character = {
    id: number;
    name: string;
    kind: CharacterKind;
    /** The voice of the server; empty until it is needed. */
    voice: ServerVoice | null;
    aliases: string[];
    castings: { generation_id: number | null; member_id: number }[];
};

export type Generation = {
    id: number;
    letter: string;
    label: string | null;
};

/** A generation where only its letter matters. */
export type Letter = Pick<Generation, 'id' | 'letter'>;

export type SceneStatus = 'sketch' | 'written' | 'processed';

export type ScenePart = { id: number; title: string };

export type Scene = {
    id: number;
    number: string;
    title: string;
    setting: string | null;
    status: SceneStatus;
    generations: Letter[];
    parts: ScenePart[];
};

export type MusicItem = {
    id: number;
    title: string;
    /** How long it takes, if known. */
    seconds: number | null;
    /** The recording says how long it takes. */
    has_recording: boolean;
};

/** A row holds either a scene or a music item. */
export type RunningOrderRow = {
    id: number;
    scene: Scene | null;
    music: MusicItem | null;
};

/** One role on the page with the casting. */
export type CastingRole = {
    key: string;
    name: string;
    /** On paper. */
    member_id: number | null;
    /** The whole evening, with where this role is. */
    scenes: { label: string; is_planned: boolean; is_in: boolean }[];
    scene_count: number;
    lines: number;
};

/** On how many dates someone can come. */
export type DateCount = {
    yes: number;
    maybe: number;
    partial: number;
    /** Not answered yet. */
    open: number;
    total: number;
};

export type Candidate = {
    id: number;
    name: string;
    wish: PartSize | null;
    note: string | null;
    /** Null without a round; without a reply there are no numbers. */
    reply: 'given' | 'none' | 'not_asked' | null;
    rehearsals: DateCount | null;
    performances: DateCount | null;
    /** In the scene where it is the least; empty when nobody replied. */
    together: {
        scene: string;
        count: number;
        was: number;
        unknown: number;
    } | null;
    has: string[];
    has_scenes: number;
    clashes: { scene: string; roles: string[] }[];
};

export type DossierKind =
    | 'intro'
    | 'traits'
    | 'background'
    | 'life'
    | 'drive'
    | 'arc'
    | 'voice'
    | 'appearance'
    | 'habits'
    | 'beliefs'
    | 'facts'
    | 'secret'
    | 'custom';

export type DossierFact = { name: string | null; value: string | null };

export type DossierMoment = {
    when: string | null;
    what: string | null;
    /** Only told to whoever writes. */
    is_secret?: boolean;
};

/** As App\Support\PartContent; each kind has some of these. */
export type DossierContent = {
    text?: string | null;
    facts?: DossierFact[];
    traits?: string[];
    moments?: DossierMoment[];
    wants?: string | null;
    stops?: string | null;
    fears?: string | null;
    start?: string | null;
    end?: string | null;
    quote?: string | null;
};

export type DossierPart = {
    kind: DossierKind;
    /** Of a heading of one's own. */
    title: string | null;
    content: DossierContent;
    /** The rest is only there for whoever writes. */
    id?: number;
    is_shared?: boolean;
    version?: number;
};

export type DossierCharacter = {
    id: number;
    name: string;
    kind: CharacterKind;
    aliases: string[];
    /** In one sentence. */
    summary: string | null;
    /** Where to read it. */
    portrait: string | null;
    /** Only for whoever can remove it. */
    has_dossier?: boolean;
};

export type DossierImage = {
    url: string;
    caption: string | null;
    /** The rest is only there for whoever writes. */
    id?: number;
    is_shared?: boolean;
    is_portrait?: boolean;
};

/** What follows from the script and the other lists. */
export type DossierPlay = {
    /** In the order of the evening. */
    scenes: {
        id: number;
        number: string | null;
        title: string;
        is_in: boolean;
        /** By the plan and not by the text; only for whoever writes. */
        is_planned?: boolean;
        is_started?: boolean;
    }[];
    text: { lines: number; seconds: number };
    together: { name: string; count: number }[];
    props: string[];
    players: { name: string; generation: string | null }[];
    looks: { id: number; name: string; player: string }[];
    ideas: { id: number; text: string | null; url: string | null }[];
};

export type DossierNotes = {
    /** Of whoever reads this. */
    own: string | null;
    can_write: boolean;
    /** Of the others, only for the director. */
    players: { name: string; body: string }[];
};

export type DossierPerson = Pick<
    DossierCharacter,
    'id' | 'name' | 'kind' | 'summary' | 'portrait'
>;

export type RelationKind =
    | 'family'
    | 'love'
    | 'friendship'
    | 'work'
    | 'conflict'
    | 'other';

export type Relation = {
    /** Two characters, by id. */
    a: number;
    b: number;
    kind: RelationKind;
    label: string;
    /** At the end of the play; null when nothing changes. */
    end_kind: RelationKind | null;
    end_label: string | null;
    /** Only for whoever writes. */
    id?: number;
    is_shared?: boolean;
};

export type StagePair = { a: number; b: number; count: number };

export type DossierCard = DossierCharacter & {
    traits: string[];
    parts: number;
    players: string[];
};
