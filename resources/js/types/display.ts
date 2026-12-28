import type {
    Idea,
    IdeaReply,
    IdeaStack,
    PlanCharacter,
    PlanMusic,
    PlanScene,
} from './production';

export type DisplayView = 'ideas' | 'plan' | 'cast';

/** What the remote chose. */
type Chosen = {
    view: DisplayView;
    /** From 0. */
    page: number;
    page_count: number;
    /** The idea or the scene that fills the screen. */
    focus_id: number | null;
    is_dark: boolean;
    is_hidden: boolean;
};

/** What a large screen shows, as the screen itself knows it. */
export type DisplayState = Chosen & {
    /** Null when the screen is hidden. */
    title: string | null;
    /** Only when there are more screens. */
    code: string | null;
};

/** A large screen, as the phone of a writer knows it. */
export type LinkedDisplay = Chosen & {
    id: number;
    code: string;
    linked_by: string;
    /** Of the clock; a link lasts half a day at most. */
    linked_at: string;
};

export type DisplayIdea = Pick<
    Idea,
    'id' | 'text' | 'url' | 'photo' | 'stack_id' | 'author'
> & {
    replies: Pick<IdeaReply, 'id' | 'author' | 'body'>[];
};

export type DisplayIdeas = { stacks: IdeaStack[]; ideas: DisplayIdea[] };

export type DisplayScene = Omit<
    PlanScene,
    'is_in_use' | 'planned_minutes' | 'ideas'
>;

export type DisplayPlan = {
    rows: { id: number; scene: DisplayScene | null; music: PlanMusic | null }[];
    duration: { seconds: number; unknown: number };
    characters: PlanCharacter[];
};

/** On the pages. It can be of the view before, for a moment. */
export type DisplayContent =
    | ({ view: 'ideas' } & DisplayIdeas)
    | ({ view: 'plan' | 'cast' } & DisplayPlan);
