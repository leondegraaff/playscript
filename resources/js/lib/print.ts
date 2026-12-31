import { t } from '@/lib/i18n';
import type { SceneRef } from '@/types';

export const printDocuments = [
    'full',
    'script',
    'tech',
    'props',
    'props-compact',
    'changeovers',
    'cues',
    'lookbook',
    'wardrobe',
    'costume-changes',
    'makeup',
    'scene-plan',
    'dossier',
] as const;

export const isAboutLooks = (document: string) =>
    ['lookbook', 'wardrobe', 'costume-changes', 'makeup'].includes(document);

/** What can be printed of one scene. */
export const sceneDocuments = printDocuments.filter(
    (document) =>
        !isAboutLooks(document) &&
        document !== 'scene-plan' &&
        document !== 'dossier',
);

export type PrintDocument = (typeof printDocuments)[number];

export type PrintOptions = {
    role?: string;
    scene?: string | number;
    /** Also the scenes without the role. */
    whole?: 1;
    revision?: string | number;
    /** Of which evening. */
    event?: string | number;
    /** Whose looks. */
    player?: string | number;
    /** Whose dossier. */
    character?: string | number;
    /** Also what the players do not know. */
    hidden?: 1;
};

export const sceneLabel = ({ number, title }: SceneRef) =>
    t('editor.scene', { number, title });
