import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

/** Who gets to see it. */
export default function ShareChoice({
    isShared,
    onChange,
}: {
    isShared: boolean;
    onChange: (isShared: boolean) => void;
}) {
    return (
        <div
            role="group"
            aria-label={t('dossier.who_sees')}
            className="flex flex-wrap gap-2"
        >
            {[false, true].map((shared) => (
                <Button
                    key={String(shared)}
                    type="button"
                    variant={isShared === shared ? 'chosen' : 'outline'}
                    aria-pressed={isShared === shared}
                    className="px-3"
                    onClick={() => onChange(shared)}
                >
                    {t(shared ? 'dossier.everyone' : 'dossier.writers')}
                </Button>
            ))}
        </div>
    );
}
