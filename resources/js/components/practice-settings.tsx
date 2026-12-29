import { Play, Square } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Select } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { speakersOf } from '@/hooks/use-practice';
import { useScriptLanguage } from '@/hooks/use-script-language';
import { t } from '@/lib/i18n';
import { tempoLabel, tempos, voicesIn } from '@/lib/practice';
import { cn } from '@/lib/utils';
import { VoicePlayer } from '@/lib/voice';
import type { PracticeCard, PracticeSettings as Settings } from '@/types';

function Row({
    label,
    note,
    children,
}: {
    label: string;
    note?: string;
    children: ReactNode;
}) {
    return (
        <div className="flex min-h-14 items-center gap-3 border-soft py-1.5 not-last:border-b-1">
            <div className="min-w-0 flex-1">
                <p className="font-semibold break-words">{label}</p>
                {note && <p className="text-small text-muted">{note}</p>}
            </div>
            {children}
        </div>
    );
}

export default function PracticeSettings({
    cards,
    settings,
    start,
    urlOf,
    onChange,
    onStart,
}: {
    cards: PracticeCard[];
    settings: Settings;
    start: string | null;
    urlOf: (card: PracticeCard) => string | null;
    onChange: (settings: Partial<Settings>) => void;
    onStart: (uid: string | null) => void;
}) {
    const lines = cards.filter(({ line }) => line);
    const voices = voicesIn(cards);

    return (
        <div className="grid gap-4">
            <section className="rounded-md border bg-surface px-3.5 py-0.5">
                <Row label={t('practice.read_directions')}>
                    <Switch
                        label={t('practice.read_directions')}
                        checked={settings.read_directions}
                        onCheckedChange={(read_directions) =>
                            onChange({ read_directions })
                        }
                    />
                </Row>
                <Row label={t('practice.play_music')}>
                    <Switch
                        label={t('practice.play_music')}
                        checked={settings.play_music}
                        onCheckedChange={(play_music) =>
                            onChange({ play_music })
                        }
                    />
                </Row>
                <Row
                    label={t('practice.auto_advance')}
                    note={t('practice.auto_advance_after')}
                >
                    <Switch
                        label={t('practice.auto_advance')}
                        checked={settings.auto_advance}
                        onCheckedChange={(auto_advance) =>
                            onChange({ auto_advance })
                        }
                    />
                </Row>
                <Row label={t('practice.tempo')}>
                    <div
                        role="group"
                        aria-label={t('practice.tempo')}
                        className="flex overflow-hidden rounded-md border"
                    >
                        {tempos.map((tempo) => (
                            <button
                                key={tempo}
                                type="button"
                                aria-pressed={tempo === settings.tempo}
                                onClick={() => onChange({ tempo })}
                                className={cn(
                                    'min-h-11 min-w-13 px-2 -outline-offset-2',
                                    tempo === settings.tempo
                                        ? 'bg-slate font-semibold text-on-slate'
                                        : 'hover:bg-soft',
                                )}
                            >
                                {tempoLabel(tempo)}
                            </button>
                        ))}
                    </div>
                </Row>
                <Row label={t('practice.begin_at')}>
                    <Select
                        aria-label={t('practice.begin_at')}
                        className="w-48"
                        value={start ?? lines[0]?.uid}
                        onChange={({ target }) =>
                            onStart(
                                target.value === lines[0]?.uid
                                    ? null
                                    : target.value,
                            )
                        }
                    >
                        {lines.map(({ uid, line, spoken }, index) => (
                            <option key={uid} value={uid}>
                                {`${index + 1}. ${line!.speaker}: ${spoken.slice(0, 40)}`}
                            </option>
                        ))}
                    </Select>
                </Row>
            </section>
            {voices.length > 0 && (
                <section className="grid gap-2">
                    <h2 className="font-semibold">{t('practice.voices')}</h2>
                    <Voices
                        cards={cards}
                        voices={voices}
                        tempo={settings.tempo}
                        urlOf={urlOf}
                    />
                </section>
            )}
        </div>
    );
}

function Voices({
    cards,
    voices,
    tempo,
    urlOf,
}: {
    cards: PracticeCard[];
    voices: ReturnType<typeof voicesIn>;
    tempo: number;
    urlOf: (card: PracticeCard) => string | null;
}) {
    const language = useScriptLanguage();
    const [playing, setPlaying] = useState<string | null>(null);
    const player = useRef<VoicePlayer | null>(null);
    const stop = useRef<AbortController | null>(null);

    useEffect(
        () => () => {
            stop.current?.abort();
            player.current?.dispose();
        },
        [],
    );

    const toggle = (speaker: string, card: PracticeCard) => {
        stop.current?.abort();

        if (playing === speaker) {
            setPlaying(null);

            return;
        }

        const { signal } = (stop.current = new AbortController());
        player.current ??= new VoicePlayer(speakersOf(cards), language);
        player.current.unlock();
        setPlaying(speaker);
        void player.current
            .play(
                {
                    url: urlOf(card),
                    text: card.spoken,
                    speaker,
                    share: 1,
                    tempo,
                },
                signal,
            )
            .then(() => {
                if (!signal.aborted) {
                    setPlaying(null);
                }
            });
    };

    return (
        <div className="rounded-md border bg-surface px-3.5 py-0.5">
            {voices.map(({ speaker, label, card }) => (
                <Row key={speaker} label={speaker} note={label}>
                    <button
                        type="button"
                        aria-label={t(
                            playing === speaker
                                ? 'practice.stop_voice'
                                : 'practice.play_voice',
                            { name: speaker },
                        )}
                        onClick={() => toggle(speaker, card)}
                        className="flex size-11 shrink-0 items-center justify-center rounded-full bg-slate text-on-slate"
                    >
                        {playing === speaker ? (
                            <Square className="size-4 fill-current" />
                        ) : (
                            <Play className="size-4 fill-current" />
                        )}
                    </button>
                </Row>
            ))}
        </div>
    );
}
