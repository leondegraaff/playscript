import type { EditorState, Transaction } from '@tiptap/pm/state';
import type { EditorView } from '@tiptap/pm/view';
import { applyBlocks } from './apply';
import type { BlockData } from './blocks';
import { attrsOf, blocksOf } from './blocks';
import { currentBlock } from './commands';
import { postJson, RequestError } from './request';
import { setMeta } from './script-plugins';
import type { Speaker } from './speakers';
import type { ServerText, SyncState } from './sync';
import { changesSince, emptyState, isEmpty, merge } from './sync';
import { uid } from './uid';
import type { SceneSummary, Subjects } from '@/types';

export type SaveStatus = 'saved' | 'saving' | 'failed' | 'signed_out';

export type SceneText = ServerText & { locks: Record<string, string> };

export type Answer = SceneText & {
    refused: string[];
    speakers: Speaker[] | null;
    subjects: Subjects | null;
    summary: SceneSummary | null;
    comments_version: number;
};

/** Everything, only the marks of a department, or nothing. */
export type Access = 'edit' | 'annotate' | 'read';

const AFTER_TYPING = 700;
const AFTER_MOVING = 250;
const AFTER_FAILING = 5_000;
const IDLE = 30_000;

/**
 * Keeps one editor and the server equal. It asks every two seconds instead of
 * keeping a line open: that needs nothing but the web server itself.
 */
export class Connection {
    private readonly client = uid();
    private state: SyncState;
    private timer: ReturnType<typeof setTimeout> | undefined;
    private due = Infinity;
    private isBusy = false;
    private isStopped = false;
    private focus: string | null = null;
    private lastActive = Date.now();
    private status: SaveStatus = 'saved';

    constructor(
        private readonly view: EditorView,
        private readonly url: string,
        text: SceneText,
        private readonly access: Access,
        private readonly onStatus: (status: SaveStatus) => void,
        private readonly onAnswer: (answer: Answer) => void,
    ) {
        this.state = merge(emptyState, [], [], text, uid).state;
        document.addEventListener('visibilitychange', this.onVisibility);
        window.addEventListener('beforeunload', this.onUnload);
        this.schedule(0);
    }

    private get canEdit(): boolean {
        return this.access === 'edit';
    }

    /** Call after every transaction of the editor. */
    onTransaction(tr: Transaction): void {
        const isLocal = tr.getMeta('addToHistory') !== false;

        if ((tr.docChanged || tr.selectionSet) && isLocal) {
            this.lastActive = Date.now();
        }

        if (tr.docChanged && isLocal) {
            this.report(this.status === 'saved' ? 'saving' : this.status);
            this.schedule(AFTER_TYPING);
        } else if (this.currentFocus() !== this.focus) {
            this.schedule(AFTER_MOVING);
        }
    }

    hasUnsaved(): boolean {
        return (
            this.access !== 'read' &&
            !isEmpty(changesSince(this.state, this.local()))
        );
    }

    /** Whether leaving now could lose text. */
    isAtRisk(): boolean {
        return (
            this.hasUnsaved() &&
            (this.status === 'failed' ||
                this.status === 'signed_out' ||
                JSON.stringify(this.local()).length > 50_000)
        );
    }

    /** Sends what is left; the page does not wait for the answer. */
    stop(): void {
        if (this.isStopped) {
            return;
        }

        this.isStopped = true;
        clearTimeout(this.timer);
        document.removeEventListener('visibilitychange', this.onVisibility);
        window.removeEventListener('beforeunload', this.onUnload);

        if (this.focus || this.hasUnsaved()) {
            this.request(this.local(), null, true).catch(() => {});
        }
    }

    private readonly onVisibility = () => {
        this.schedule(document.hidden && this.isBusy ? AFTER_MOVING : 0);
    };

    private readonly onUnload = (event: BeforeUnloadEvent) => {
        if (this.isAtRisk()) {
            event.preventDefault();
        }

        // Going away releases the paragraph; staying takes it again.
        if (this.canEdit || this.hasUnsaved()) {
            this.request(this.local(), null, true).catch(() => {});
        }
    };

    private schedule(delay: number): void {
        const due = Date.now() + delay;

        if (this.isStopped || due >= this.due) {
            return;
        }

        clearTimeout(this.timer);
        this.due = due;
        this.timer = setTimeout(() => void this.sync(), delay);
    }

    private async sync(): Promise<void> {
        this.due = Infinity;

        // Changing the text breaks a letter that is still being composed.
        if (this.isBusy || this.view.composing) {
            this.schedule(AFTER_MOVING);

            return;
        }

        this.isBusy = true;
        const sent = this.local();
        const focus = this.currentFocus();

        try {
            const answer = await this.request(sent, focus);

            while (this.view.composing) {
                await new Promise((resolve) => setTimeout(resolve, 100));
            }

            if (this.isStopped) {
                return;
            }

            this.focus = focus;
            this.receive(sent, answer);
            this.isBusy = false;

            const isUnsaved = this.hasUnsaved();
            this.report(isUnsaved ? 'saving' : 'saved');
            this.schedule(isUnsaved ? AFTER_TYPING : this.pause());
        } catch (error) {
            this.isBusy = false;

            if (error instanceof RequestError && error.isSignedOut) {
                this.report('signed_out');
            } else if (!this.isStopped && this.hasUnsaved()) {
                this.report('failed');
            }

            this.schedule(AFTER_FAILING);
        }
    }

    private request(
        blocks: BlockData[],
        focus: string | null,
        keepalive = false,
    ): Promise<Answer> {
        return postJson<Answer>(
            this.url,
            {
                client: this.client,
                since: this.state.since,
                focus,
                ...(this.access === 'read'
                    ? {}
                    : changesSince(this.state, blocks)),
            },
            { keepalive },
        );
    }

    private receive(sent: BlockData[], answer: Answer): void {
        const { state, blocks, copies } = merge(
            this.state,
            sent,
            this.local(),
            answer,
            uid,
        );
        this.state = state;

        // Without the right to write, refused marks are gone; the words are not.
        const kept = this.canEdit
            ? blocks
            : blocks.filter(({ uid }) => copies.every(({ to }) => to !== uid));
        const tr = applyBlocks(
            this.view.state,
            kept,
            this.canEdit ? copies : [],
        );
        this.view.dispatch(
            setMeta(tr, {
                remote: true,
                locks: answer.locks,
                ...(answer.speakers ? { speakers: answer.speakers } : {}),
            }),
        );
        this.onAnswer(answer);
    }

    /** Without the empty paragraph a new scene opens with. */
    private local(): BlockData[] {
        const { doc } = this.view.state;
        const [first] = doc.children;

        return doc.childCount === 1 &&
            first.childCount === 0 &&
            attrsOf(first).type === 'free' &&
            !this.state.known.has(attrsOf(first).uid ?? '')
            ? []
            : blocksOf(doc);
    }

    private currentFocus(): string | null {
        const isActive =
            this.canEdit &&
            !document.hidden &&
            this.view.hasFocus() &&
            Date.now() - this.lastActive < IDLE;

        return isActive ? uidAtCursor(this.view.state) : null;
    }

    private pause(): number {
        if (document.hidden) {
            return 30_000;
        }

        return this.access === 'read' ? 10_000 : 2_000;
    }

    private report(status: SaveStatus): void {
        if (status !== this.status) {
            this.status = status;
            this.onStatus(status);
        }
    }
}

const uidAtCursor = (state: EditorState) =>
    attrsOf(currentBlock(state).node).uid;
