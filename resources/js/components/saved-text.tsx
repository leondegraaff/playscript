import { Textarea } from '@/components/ui/input';
import { cn } from '@/lib/utils';

/**
 * A few words that are saved when they are left or on enter. Escape brings the
 * old ones back.
 */
export default function SavedText({
    value,
    className,
    onSave,
    ...props
}: {
    value: string;
    placeholder?: string;
    maxLength?: number;
    className?: string;
    'aria-label': string;
    onSave: (value: string) => void;
}) {
    return (
        <Textarea
            {...props}
            key={value}
            rows={1}
            defaultValue={value}
            className={cn('field-sizing-content resize-none', className)}
            onBlur={({ target }) => {
                if (target.value.trim() !== value) {
                    onSave(target.value.trim());
                }
            }}
            onKeyDown={(event) => {
                if (event.key === 'Escape') {
                    event.currentTarget.value = value;
                }

                if (event.key === 'Enter' || event.key === 'Escape') {
                    event.preventDefault();
                    event.currentTarget.blur();
                }
            }}
        />
    );
}
