import { ArrowRight, Lock } from 'lucide-react';
import type { TranslationKey } from '@/lib/i18n';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { DossierPart } from '@/types';

/** The words of a part, whatever kind it is. */
export default function PartBody({
    part: { kind, content },
}: {
    part: DossierPart;
}) {
    const text = content.text && (
        <p className="max-w-[66ch] text-[15px] leading-relaxed break-words whitespace-pre-line">
            {content.text}
        </p>
    );

    switch (kind) {
        case 'intro':
            return (
                <>
                    {text}
                    <Facts facts={content.facts ?? []} />
                </>
            );
        case 'traits':
            return (
                <>
                    <Traits traits={content.traits ?? []} />
                    {text}
                </>
            );
        case 'life':
            return (
                <ol className="ml-1.5 border-l-2 border-muted">
                    {content.moments?.map(
                        ({ when, what, is_secret: isSecret }, index) => (
                            <li
                                key={index}
                                className={cn(
                                    'relative grid gap-x-3 py-1.5 pl-5 text-[15px] before:absolute before:top-3 before:-left-[7px] before:size-3 before:rounded-full before:border-2 before:border-muted before:bg-surface sm:grid-cols-[7rem_1fr]',
                                    isSecret && 'text-muted',
                                )}
                            >
                                <span className="font-semibold break-words">
                                    {when}
                                </span>
                                <span className="min-w-0 break-words whitespace-pre-line sm:col-start-2">
                                    {isSecret && (
                                        <Lock
                                            className="mr-1.5 inline size-3.5"
                                            role="img"
                                            aria-label={t('dossier.hidden')}
                                        />
                                    )}
                                    {what}
                                </span>
                            </li>
                        ),
                    )}
                </ol>
            );
        case 'drive':
            return (
                <dl className="grid gap-4 md:grid-cols-3">
                    <Term label="dossier.wants" text={content.wants} />
                    <Term label="dossier.stops" text={content.stops} />
                    <Term label="dossier.fears" text={content.fears} />
                </dl>
            );
        case 'arc':
            return (
                <dl className="grid items-center gap-2.5 sm:grid-cols-[1fr_auto_1fr]">
                    <Term label="dossier.start" text={content.start} isBoxed />
                    {content.start && content.end && (
                        <ArrowRight
                            className="mx-auto size-5 rotate-90 sm:rotate-0"
                            aria-hidden="true"
                        />
                    )}
                    <Term label="dossier.end" text={content.end} isBoxed />
                </dl>
            );
        case 'voice':
            return (
                <>
                    {content.quote && (
                        <p className="border-l-3 border-muted pl-3 font-serif text-[17px] font-semibold break-words">
                            {content.quote}
                        </p>
                    )}
                    {text}
                </>
            );
        default:
            return text;
    }
}

export function Facts({
    facts,
}: {
    facts: NonNullable<DossierPart['content']['facts']>;
}) {
    return (
        facts.length > 0 && (
            <dl className="flex flex-wrap gap-x-7 gap-y-2">
                {facts.map(({ name, value }, index) => (
                    <div key={index} className="min-w-0">
                        <dt className="text-caption text-muted">{name}</dt>
                        <dd className="font-semibold break-words">{value}</dd>
                    </div>
                ))}
            </dl>
        )
    );
}

export function Traits({ traits }: { traits: string[] }) {
    return (
        traits.length > 0 && (
            <ul className="flex flex-wrap gap-2">
                {traits.map((trait) => (
                    <li
                        key={trait}
                        className="rounded-sm border bg-paper px-2.5 py-0.5 break-words"
                    >
                        {trait}
                    </li>
                ))}
            </ul>
        )
    );
}

function Term({
    label,
    text,
    isBoxed = false,
}: {
    label: TranslationKey;
    text: string | null | undefined;
    isBoxed?: boolean;
}) {
    return (
        text && (
            <div
                className={cn(
                    'min-w-0',
                    isBoxed &&
                        'rounded-md border border-soft bg-paper px-3 py-2.5',
                )}
            >
                <dt className="text-caption text-muted">{t(label)}</dt>
                <dd className="break-words whitespace-pre-line">{text}</dd>
            </div>
        )
    );
}
