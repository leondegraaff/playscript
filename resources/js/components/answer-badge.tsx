import { answerLabel } from '@/lib/planning';
import { cn } from '@/lib/utils';
import type { Answer } from '@/types';

/** Yes is plain text, so that the exceptions stand out. */
export default function AnswerBadge({ answer }: { answer: Answer }) {
    return (
        <span
            className={cn(
                'inline-block rounded-sm whitespace-nowrap',
                answer.status === 'no' &&
                    'bg-negative-bg px-2 py-0.5 font-semibold text-negative-fg',
                (answer.status === 'maybe' || answer.status === 'partial') &&
                    'border px-2 py-0.5',
                answer.status === 'none' && 'text-muted',
            )}
        >
            {answerLabel(answer)}
        </span>
    );
}
