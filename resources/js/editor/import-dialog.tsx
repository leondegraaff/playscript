import type { PastedScript } from './scenes';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { t } from '@/lib/i18n';

/** Shows which scenes are in the pasted text, before anything happens. */
export default function ImportDialog({
    script,
    isBusy,
    onSplit,
    onKeep,
    onClose,
}: {
    script: PastedScript | null;
    isBusy: boolean;
    onSplit: () => void;
    /** Everything in this scene, as with other text. */
    onKeep: () => void;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={script !== null}
            onOpenChange={(isOpen) => !isOpen && !isBusy && onClose()}
        >
            <DialogContent
                aria-describedby={undefined}
                className="flex max-h-[calc(100dvh-2rem)] flex-col"
            >
                <DialogTitle>
                    {script?.scenes.length === 1
                        ? t('import.title_one')
                        : t('import.title', {
                              count: script?.scenes.length ?? 0,
                          })}
                </DialogTitle>
                <ul
                    tabIndex={0}
                    aria-label={t('print.which')}
                    className="min-h-0 divide-y-1 divide-soft overflow-y-auto rounded-md border"
                >
                    {script?.scenes.map(({ number, title, blocks }) => (
                        <li
                            key={number}
                            className="flex justify-between gap-4 px-3 py-2"
                        >
                            <span className="min-w-0 break-words">
                                {[t('import.scene', { number }), title]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </span>
                            <span className="shrink-0 text-muted">
                                {blocks.length === 1
                                    ? t('editor.paragraphs_one')
                                    : t('editor.paragraphs_many', {
                                          count: blocks.length,
                                      })}
                            </span>
                        </li>
                    ))}
                </ul>
                <div className="flex flex-wrap gap-2">
                    <Button disabled={isBusy} onClick={onSplit}>
                        {t('import.split')}
                    </Button>
                    <Button
                        variant="outline"
                        disabled={isBusy}
                        onClick={onKeep}
                    >
                        {t('import.keep')}
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
