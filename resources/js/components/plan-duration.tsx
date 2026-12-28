import { t } from '@/lib/i18n';
import { hours } from '@/lib/scene-plan';

/** Of the evening with its music, and the scenes that are not in it. */
export default function PlanDuration({
    duration: { seconds, unknown },
    className,
}: {
    duration: { seconds: number; unknown: number };
    className?: string;
}) {
    return (
        <p className={className}>
            {t('scene_plan.duration')}{' '}
            <strong className="font-semibold">{hours(seconds)}</strong>
            {unknown > 0 && (
                <span className="text-muted">
                    {` · ${
                        unknown === 1
                            ? t('scene_plan.unknown_one')
                            : t('scene_plan.unknown_many', { count: unknown })
                    }`}
                </span>
            )}
        </p>
    );
}
