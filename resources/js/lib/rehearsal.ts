import { inText, t } from '@/lib/i18n';
import type {
    MissingPlayer,
    ScenePick,
    SceneReadiness,
    SceneSuggestion,
} from '@/types';

/** '4.0.2', as the server names a pick. */
export const pickKey = (pick: Omit<ScenePick, 'start_time'>) =>
    [pick.scene_id, pick.scene_part_id ?? 0, pick.generation_id ?? 0].join('.');

/** '4.0.0@19:30,1.0.0@20:15' */
export const picksQuery = (picks: ScenePick[]) =>
    picks.map((pick) => `${pickKey(pick)}@${pick.start_time}`).join(',');

const minutes = (time: string) => {
    const [hours = 0, rest = 0] = time.split(':').map(Number);

    return hours * 60 + rest;
};

const clock = (total: number) =>
    [Math.floor(total / 60), total % 60]
        .map((part) => String(part).padStart(2, '0'))
        .join(':');

/**
 * Divides the evening over scenes, on the quarter. Who can only start later
 * comes later.
 */
export function divideEvening<Scene extends { from: string | null }>(
    start: string,
    end: string,
    scenes: Scene[],
): { scene: Scene; start_time: string }[] {
    const length = (minutes(end) - minutes(start)) / Math.max(scenes.length, 1);

    return [...scenes]
        .sort((a, b) => (a.from ?? '').localeCompare(b.from ?? ''))
        .map((scene, index) => {
            const even =
                minutes(start) + Math.floor((index * length) / 15) * 15;

            return {
                scene,
                start_time: clock(
                    Math.max(even, scene.from ? minutes(scene.from) : 0),
                ),
            };
        });
}

/** Three quarters after the last scene, as long as that is before the end. */
export function nextStart(
    picks: ScenePick[],
    start: string,
    end: string,
): string {
    const last = picks
        .map(({ start_time }) => start_time)
        .sort()
        .at(-1);

    if (!last) {
        return start;
    }

    const next = minutes(last) + 45;

    return next < minutes(end) ? clock(next) : last;
}

function missingLabel({ name, roles, answer }: MissingPlayer): string {
    if (name === null) {
        return t('readiness.uncast', { role: roles.join(', ') });
    }

    if (answer?.status === 'maybe' || answer?.status === 'none') {
        return t(`readiness.${answer.status}`, { name });
    }

    return answer?.status === 'partial'
        ? t('readiness.partial', {
              name,
              time: [
                  answer.from && t('answer.from', { time: answer.from }),
                  answer.until && t('answer.until', { time: answer.until }),
              ]
                  .filter((text) => typeof text === 'string')
                  .map(inText)
                  .join(', '),
          })
        : name;
}

export function readinessLabel(readiness: SceneReadiness): string {
    const { missing, from, until } = readiness;

    if (readiness.total === 0) {
        return t('readiness.nobody');
    }

    if (missing.length > 0) {
        return t('readiness.missing', {
            names: missing.map(missingLabel).join(', '),
        });
    }

    if (from && until) {
        return t('readiness.between', { from, until });
    }

    if (from) {
        return t('readiness.from', { time: from });
    }

    return until
        ? t('readiness.until', { time: until })
        : t('readiness.complete');
}

/** '2 spelers extra, zelfde decor' */
export const suggestionLabel = ({ extra, same_set }: SceneSuggestion) =>
    [
        extra === 0
            ? t('suggestion.no_extra')
            : extra === 1
              ? t('suggestion.extra_one')
              : t('suggestion.extra_many', { count: extra }),
        same_set && t('suggestion.same_set'),
    ]
        .filter(Boolean)
        .join(', ');
