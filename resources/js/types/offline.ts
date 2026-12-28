import type {
    PracticeCard,
    PracticeSettings,
    PracticeSpeech,
} from './practice';
import type { SceneRef } from './production';

/** What the server has of a scene, to download. */
export type OfflineScene = SceneRef & {
    /** Changes with everything that is seen or heard. */
    version: string;
    /** In bytes. */
    size: number;
    /** How many characters have a file; the browser says the others. */
    voices: number;
    has_music: boolean;
};

export type OfflineBundle = OfflineScene & {
    files: { url: string; size: number }[];
    /** Of the page itself. */
    url: string;
    props: {
        scene: SceneRef;
        memberId: number;
        revision: number | null;
        roles: string[];
        cards: PracticeCard[];
        speech: PracticeSpeech;
        settings: PracticeSettings;
    };
};

/** What is on this device. */
export type StoredScene = Pick<OfflineScene, 'id' | 'version' | 'size'> & {
    production: string;
    revision: number | null;
};

export type OfflineSettings = {
    wifi_only: boolean;
    /** Fetches a newer version by itself. */
    is_automatic: boolean;
};
