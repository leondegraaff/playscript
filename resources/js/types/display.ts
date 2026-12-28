import type { Idea, IdeaReply, IdeaStack } from './production';

export type DisplayView = 'ideas' | 'plan' | 'cast';

/** What the remote chose. */
type Chosen = {
    view: DisplayView;
    /** From 0. */
    page: number;
    page_count: number;
};

/** What a large screen shows, as the screen itself knows it. */
export type DisplayState = Chosen & {
    title: string;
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

/** On the pages. It can be of the view before, for a moment. */
export type DisplayContent =
    | ({ view: 'ideas' } & DisplayIdeas)
    | { view: 'plan' }
    | { view: 'cast' };
