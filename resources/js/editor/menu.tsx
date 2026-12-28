import { CheckIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { useRef } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export type MenuItem = {
    key?: string | number;
    label: string;
    onSelect: () => void;
    disabled?: boolean;
    /** Present for a choice: shows which one holds now. */
    isCurrent?: boolean;
    /** The cursor goes back to the text. */
    toText?: boolean;
};

/** A button with a list of actions or choices. */
export default function Menu({
    trigger,
    label,
    className,
    items,
    disabled,
    focusText,
}: {
    trigger: ReactNode;
    label?: string;
    className: string;
    items: MenuItem[];
    disabled?: boolean;
    focusText: () => void;
}) {
    const goesToText = useRef(false);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                aria-label={label}
                disabled={disabled}
                className={className}
            >
                {trigger}
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="start"
                className="max-h-80 overflow-y-auto"
                onCloseAutoFocus={(event) => {
                    if (goesToText.current) {
                        event.preventDefault();
                        goesToText.current = false;
                        focusText();
                    }
                }}
            >
                {items.map((item) => (
                    <DropdownMenuItem
                        key={item.key ?? item.label}
                        disabled={item.disabled}
                        aria-current={item.isCurrent}
                        onSelect={() => {
                            goesToText.current = item.toText ?? false;
                            item.onSelect();
                        }}
                    >
                        {item.label}
                        {item.isCurrent && (
                            <CheckIcon className="ml-auto" aria-hidden="true" />
                        )}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
