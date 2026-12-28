import { Input } from '@/components/ui/input';

/** Saves when it is left or on enter. Escape brings the old value back. */
export default function SavedInput({
    value,
    suggestions,
    onSave,
    ...props
}: {
    value: string;
    placeholder?: string;
    suggestions?: string[];
    disabled?: boolean;
    inputMode?: 'numeric';
    'aria-label'?: string;
    onSave: (value: string) => void;
}) {
    const list = suggestions?.length
        ? `list-${props['aria-label']}`
        : undefined;

    return (
        <>
            <Input
                {...props}
                key={value}
                defaultValue={value}
                maxLength={255}
                list={list}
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
                        event.currentTarget.blur();
                    }
                }}
            />
            {list && (
                <datalist id={list}>
                    {suggestions!.map((suggestion) => (
                        <option key={suggestion} value={suggestion} />
                    ))}
                </datalist>
            )}
        </>
    );
}
