import { Pencil } from 'lucide-react';
import type { ReactNode } from 'react';
import HiddenPill from '@/components/dossier/hidden-pill';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** A block of the dossier; dashed when the players do not know of it. */
export default function PartCard({
    title,
    isHidden = false,
    onEdit,
    action,
    children,
}: {
    title: string;
    isHidden?: boolean;
    onEdit?: () => void;
    action?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section
            className={cn(
                'grid min-w-0 gap-2.5 rounded-lg border p-4',
                isHidden ? 'border-dashed bg-paper' : 'bg-surface',
            )}
        >
            <div className="flex items-center gap-2">
                <div className="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1">
                    <h2 className="font-serif text-lg font-semibold break-words">
                        {title}
                    </h2>
                    {isHidden && <HiddenPill />}
                </div>
                {onEdit && (
                    <Button
                        variant="ghost"
                        size="icon"
                        className="-my-2.5 -mr-2.5"
                        title={t('common.edit')}
                        aria-label={t('common.edit_name', { name: title })}
                        onClick={onEdit}
                    >
                        <Pencil aria-hidden="true" />
                    </Button>
                )}
                {action}
            </div>
            {children}
        </section>
    );
}
