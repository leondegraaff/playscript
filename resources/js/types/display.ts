export type DisplayView = 'ideas' | 'plan' | 'cast';

/** What a large screen shows, as the screen itself knows it. */
export type DisplayState = {
    title: string;
    view: DisplayView;
};

/** A large screen, as the phone of a writer knows it. */
export type LinkedDisplay = {
    id: number;
    code: string;
    linked_by: string;
    /** Of the clock; a link lasts half a day at most. */
    linked_at: string;
};
