import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

/** What a checkbox looks like; the button around it is the checkbox. */
export default function CheckMark({ isChecked }: { isChecked: boolean }) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'flex size-7 shrink-0 items-center justify-center rounded-md border',
                isChecked && 'border-slate bg-slate text-on-slate',
            )}
        >
            {isChecked && <Check className="size-4" strokeWidth={3} />}
        </span>
    );
}
