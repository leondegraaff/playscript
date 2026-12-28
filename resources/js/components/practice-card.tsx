import { Music } from 'lucide-react';
import type { ReactNode, Ref } from 'react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { sourceLabel } from '@/lib/practice';
import { clock } from '@/lib/recording';
import { cn } from '@/lib/utils';
import type { PracticeCard as Card } from '@/types';

function Text({ parts }: Pick<Card, 'parts'>) {
    return (
        <p className="break-words whitespace-pre-line">
            {parts.map(({ text, is_direction }, index) =>
                is_direction ? (
                    <em key={index} className="text-(--mark-direction)">
                        {text}
                    </em>
                ) : (
                    <span key={index}>{text}</span>
                ),
            )}
        </p>
    );
}

function Head({ name, note }: { name: string; note?: ReactNode }) {
    return (
        <div className="flex items-baseline justify-between gap-2">
            <p className="font-bold tracking-wide">{name}</p>
            {note && (
                <p className="text-right text-caption text-muted">{note}</p>
            )}
        </div>
    );
}

const nameOf = ({ line }: Card) =>
    line?.is_mine
        ? t('practice.you', { name: line.speaker.toUpperCase() })
        : (line?.speaker.toUpperCase() ?? '');

/** One paragraph, as the chosen mode shows it. */
export default function PracticeCard({
    card,
    isCurrent = false,
    isSounding = false,
    isHidden = false,
    isCue = false,
    isMissing = false,
    hasSources = false,
    hint,
    onShow,
    onSkip,
    ref,
}: {
    card: Card;
    isCurrent?: boolean;
    isSounding?: boolean;
    /** An own line the player still has to say. */
    isHidden?: boolean;
    /** Only the last words. */
    isCue?: boolean;
    /** The recording was gone when it had to sound. */
    isMissing?: boolean;
    hasSources?: boolean;
    hint?: string;
    onShow?: () => void;
    /** Past the music. */
    onSkip?: () => void;
    ref?: Ref<HTMLElement>;
}) {
    const { line, music } = card;

    if (music) {
        return (
            <article
                ref={ref}
                className={cn(
                    'flex scroll-my-4 items-center gap-3 rounded-md border bg-surface px-3.5 py-3',
                    isCurrent && 'border-2 border-green-bright',
                )}
            >
                <span
                    aria-hidden="true"
                    className="flex size-9 shrink-0 items-center justify-center rounded-sm bg-tint text-green-text"
                >
                    <Music className="size-4.5" />
                </span>
                <div className="min-w-0 flex-1">
                    <p className="font-bold break-words">
                        {t('practice.music', { title: music.title })}
                    </p>
                    <p className="text-small text-muted">
                        {isMissing
                            ? t('practice.music_missing')
                            : [
                                  t('practice.of_band'),
                                  music.duration_ms !== null &&
                                      clock(music.duration_ms),
                              ]
                                  .filter(Boolean)
                                  .join(' · ')}
                    </p>
                </div>
                {onSkip && (
                    <Button variant="outline" onClick={onSkip}>
                        {t('practice.skip')}
                    </Button>
                )}
            </article>
        );
    }

    if (!line) {
        return (
            <p
                ref={ref as Ref<HTMLParagraphElement>}
                className={cn(
                    'scroll-my-4 break-words whitespace-pre-line',
                    card.type === 'heading' && 'pt-2 font-bold',
                    card.type === 'direction' &&
                        'text-(--mark-direction) italic',
                    card.type === 'free' && 'text-muted',
                    isCurrent && 'border-l-4 border-green-bright pl-3',
                )}
            >
                {card.parts.map(({ text }) => text).join('')}
            </p>
        );
    }

    if (isHidden) {
        return (
            <button
                ref={ref as Ref<HTMLButtonElement>}
                type="button"
                disabled={!onShow}
                onClick={onShow}
                className={cn(
                    'min-h-13 scroll-my-4 rounded-md border-2 border-dashed bg-surface px-3.5 py-2.5 text-left',
                    isCurrent && 'border-green-bright',
                )}
            >
                <span className="block font-bold tracking-wide">
                    {t('practice.your_text', {
                        name: line.speaker.toUpperCase(),
                    })}
                </span>
                {hint && <span className="block text-muted">{hint}</span>}
            </button>
        );
    }

    const source = sourceLabel(card, isMissing);

    return (
        <article
            ref={ref}
            className={cn(
                'scroll-my-4 rounded-md border px-3.5 py-3',
                line.is_mine ? 'border-tint bg-tint' : 'bg-surface',
                isCurrent && 'border-2 border-green-bright',
            )}
        >
            <Head
                name={nameOf(card)}
                note={
                    isSounding && hasSources
                        ? t('practice.sounding', {
                              source:
                                  source.charAt(0).toLowerCase() +
                                  source.slice(1),
                          })
                        : hasSources && source
                }
            />
            {isCue ? (
                <p className="break-words">{line.cue}</p>
            ) : (
                <Text parts={card.parts} />
            )}
            {hasSources && !isCue && line.awaited && (
                <p className="mt-1 text-caption text-muted">
                    {line.changed_in === null
                        ? t('practice.awaited', { name: line.awaited })
                        : t('practice.awaited_since', {
                              number: line.changed_in,
                              name: line.awaited,
                          })}
                </p>
            )}
        </article>
    );
}
