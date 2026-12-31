import { router } from '@inertiajs/react';
import { Ellipsis } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import CharacterDialog from '@/components/character-dialog';
import ConfirmDialog from '@/components/confirm-dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { destroy } from '@/routes/productions/characters';
import type { DossierCharacter } from '@/types';

/** Renaming and removing, for whoever writes. */
export default function CharacterMenu({
    production,
    character,
    className,
}: {
    production: string;
    character: DossierCharacter;
    className?: string;
}) {
    const [open, setOpen] = useState<'edit' | 'remove' | null>(null);
    const { id, name, has_dossier: hasDossier } = character;
    const close = () => setOpen(null);

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger
                    aria-label={t('common.actions_for', { name })}
                    className={cn(
                        'flex size-11 shrink-0 items-center justify-center rounded-md -outline-offset-2 hover:bg-soft',
                        className,
                    )}
                >
                    <Ellipsis className="size-4" aria-hidden="true" />
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem onSelect={() => setOpen('edit')}>
                        {t('common.edit')}
                    </DropdownMenuItem>
                    <DropdownMenuItem onSelect={() => setOpen('remove')}>
                        {t('common.remove')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            {open === 'edit' && (
                <CharacterDialog
                    production={production}
                    character={character}
                    onClose={close}
                />
            )}
            <ConfirmDialog
                open={open === 'remove'}
                onOpenChange={close}
                title={t('characters.remove_title', { name })}
                description={t(
                    hasDossier
                        ? 'dossier.remove_character'
                        : 'common.irreversible',
                )}
                onConfirm={() =>
                    router.delete(destroy({ production, character: id }), {
                        preserveScroll: true,
                        onError: (errors) =>
                            toast.error(
                                Object.values(errors)[0] ??
                                    t('common.something_went_wrong'),
                            ),
                    })
                }
            />
        </>
    );
}
