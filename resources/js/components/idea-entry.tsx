import { Camera } from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import { PhotoInput, smallPhoto } from '@/components/photo';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/input';
import { t } from '@/lib/i18n';

/** Enter puts it on the board and the field is ready for the next one. */
export default function IdeaEntry({
    text,
    onChange,
    onAdd,
}: {
    text: string;
    onChange: (text: string) => void;
    onAdd: (text: string, photo?: File) => void;
}) {
    const field = useRef<HTMLTextAreaElement>(null);
    const [isBusy, setIsBusy] = useState(false);

    const add = () => {
        if (text.trim()) {
            onAdd(text.trim());
            onChange('');
        }

        field.current?.focus();
    };

    const addPhoto = async (file: File) => {
        setIsBusy(true);

        try {
            onAdd(text.trim(), await smallPhoto(file));
            onChange('');
        } catch {
            toast.error(t('photo.failed'));
        }

        setIsBusy(false);
    };

    return (
        <form
            className="flex flex-wrap items-start gap-2.5"
            onSubmit={(event) => {
                event.preventDefault();
                add();
            }}
        >
            <Textarea
                ref={field}
                rows={1}
                aria-label={t('ideas.new')}
                placeholder={t('ideas.new')}
                enterKeyHint="send"
                maxLength={5000}
                value={text}
                onChange={({ target }) => onChange(target.value)}
                onKeyDown={(event) => {
                    if (
                        event.key === 'Enter' &&
                        !event.shiftKey &&
                        !event.nativeEvent.isComposing
                    ) {
                        event.preventDefault();
                        add();
                    }
                }}
                className="field-sizing-content w-auto flex-1 resize-none bg-paper"
            />
            <Button
                variant="outline"
                size="icon"
                asChild
                className="cursor-pointer has-focus-visible:outline-2 has-disabled:pointer-events-none has-disabled:opacity-50"
            >
                <label title={t('photo.add')}>
                    <Camera aria-hidden="true" />
                    <span className="sr-only">{t('photo.add')}</span>
                    <PhotoInput
                        isBusy={isBusy}
                        onChoose={(file) => void addPhoto(file)}
                    />
                </label>
            </Button>
            <Button className="max-md:w-full">{t('common.add')}</Button>
        </form>
    );
}
