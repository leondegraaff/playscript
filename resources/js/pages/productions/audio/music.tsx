import { router, usePage, usePoll } from '@inertiajs/react';
import { Play, Square, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import AudioPage from '@/components/audio-page';
import ConfirmDialog from '@/components/confirm-dialog';
import Pill from '@/components/pill';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { useSound } from '@/hooks/use-sound';
import { formatMoment } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { clock } from '@/lib/recording';
import { cn } from '@/lib/utils';
import {
    destroy,
    show,
    store,
    update,
} from '@/routes/productions/music/recording';
import type { MusicRow } from '@/types';

const failed = () => {
    toast.error(t('common.something_went_wrong'));
};

/** By name as well: some systems do not know the kinds. */
const KINDS = 'audio/*,.mp3,.m4a,.wav,.flac,.ogg,.aac';

const placeOf = ({ place }: MusicRow) =>
    place && t(`audio.place_${place.at}`, { number: place.number });

export default function AudioMusic({
    maxMegabytes,
    items,
}: {
    maxMegabytes: number;
    items: MusicRow[];
}) {
    const slug = usePage().props.currentProduction?.slug;
    const sound = useSound(failed);
    const [playing, setPlaying] = useState<number | null>(null);
    const isProcessing = items.some(({ is_processing }) => is_processing);
    const { start, stop } = usePoll(
        3000,
        { only: ['items'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (isProcessing) {
            start();
        }

        return stop;
    }, [isProcessing, start, stop]);

    if (slug === undefined) {
        return null;
    }

    const toggle = ({ id, recording }: MusicRow) => {
        if (sound.isPlaying && playing === id) {
            sound.stop();
        } else if (recording) {
            setPlaying(id);
            sound.play(
                show.url(
                    { production: slug, musicItem: id },
                    { query: { v: recording.tag } },
                ),
            );
        }
    };

    return (
        <AudioPage
            title={t('audio.music')}
            subtitle={
                items.length === 0
                    ? null
                    : t('audio.with_recording', {
                          count: items.filter(({ recording }) => recording)
                              .length,
                          total: items.length,
                      })
            }
        >
            {items.length === 0 ? (
                <p className="text-muted">{t('audio.no_music')}</p>
            ) : (
                <div className="rounded-lg border bg-surface">
                    <table className="w-full text-left max-md:block">
                        <thead className="max-md:sr-only">
                            <tr className="border-b-1 border-soft text-caption text-muted">
                                {[
                                    t('audio.number'),
                                    t('audio.place'),
                                    t('audio.recording'),
                                    t('audio.plays'),
                                    t('audio.actions'),
                                ].map((label, index) => (
                                    <th
                                        key={label}
                                        scope="col"
                                        className="px-4 py-3"
                                    >
                                        <span
                                            className={cn(
                                                index === 4 && 'sr-only',
                                            )}
                                        >
                                            {label}
                                        </span>
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y-1 divide-soft max-md:block">
                            {items.map((item) => (
                                <Row
                                    key={item.id}
                                    slug={slug}
                                    item={item}
                                    maxMegabytes={maxMegabytes}
                                    isPlaying={
                                        sound.isPlaying && playing === item.id
                                    }
                                    onToggle={() => toggle(item)}
                                    onChange={sound.stop}
                                />
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </AudioPage>
    );
}

function Row({
    slug,
    item,
    maxMegabytes,
    isPlaying,
    onToggle,
    onChange,
}: {
    slug: string;
    item: MusicRow;
    maxMegabytes: number;
    isPlaying: boolean;
    onToggle: () => void;
    /** The recording is about to go. */
    onChange: () => void;
}) {
    const [progress, setProgress] = useState<number | null>(null);
    const { id, title, recording, plays, is_processing, has_failed } = item;
    const place = { production: slug, musicItem: id };
    const isBusy = progress !== null;

    const upload = (audio: File) => {
        if (audio.size > maxMegabytes * 1024 * 1024) {
            toast.error(t('audio.too_large', { count: maxMegabytes }));

            return;
        }

        router.post(
            store.url(place),
            { audio },
            {
                forceFormData: true,
                preserveScroll: true,
                preserveState: true,
                showProgress: false,
                onStart: () => setProgress(0),
                onProgress: (event) => setProgress(event?.percentage ?? 0),
                onFinish: () => setProgress(null),
                onError: (errors) => {
                    toast.error(
                        Object.values(errors)[0] ??
                            t('common.something_went_wrong'),
                    );
                },
                onNetworkError: () => {
                    toast.error(t('audio.upload_failed'));

                    return false;
                },
            },
        );
    };

    return (
        <tr className="max-md:grid max-md:grid-cols-[minmax(0,1fr)_auto] max-md:items-center max-md:gap-x-3 max-md:gap-y-2 max-md:px-4 max-md:py-3">
            <th
                scope="row"
                className="font-semibold break-words md:px-4 md:py-3"
            >
                {title}
            </th>
            <td className="text-muted max-md:text-right md:px-4">
                {placeOf(item)}
            </td>
            <td
                className={cn(
                    'md:px-4 md:py-2',
                    recording && 'max-md:col-span-2',
                )}
            >
                <div className="flex min-h-11 flex-wrap items-center gap-x-3 gap-y-1">
                    {recording && (
                        <>
                            <Button
                                variant="chosen"
                                size="icon"
                                className="rounded-full"
                                aria-label={t(
                                    isPlaying ? 'audio.stop' : 'audio.play',
                                    { text: title },
                                )}
                                onClick={onToggle}
                            >
                                {isPlaying ? (
                                    <Square aria-hidden="true" />
                                ) : (
                                    <Play aria-hidden="true" />
                                )}
                            </Button>
                            {recording.duration_ms !== null && (
                                <span>{clock(recording.duration_ms)}</span>
                            )}
                            <span className="text-small text-muted">
                                {[
                                    recording.by,
                                    recording.uploaded_at &&
                                        formatMoment(recording.uploaded_at),
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </span>
                        </>
                    )}
                    <span role="status">
                        {isBusy ? (
                            <Pill tone="quiet">
                                {t('audio.uploading', { count: progress })}
                            </Pill>
                        ) : is_processing ? (
                            <Pill tone="quiet">{t('audio.processing')}</Pill>
                        ) : has_failed ? (
                            <Pill tone="negative">{t('audio.unusable')}</Pill>
                        ) : (
                            !recording && (
                                <span className="text-muted">
                                    {t('audio.no_recording')}
                                </span>
                            )
                        )}
                    </span>
                </div>
            </td>
            <td className={cn('md:px-4', !recording && 'max-md:hidden')}>
                {recording && (
                    <span className="flex items-center gap-2">
                        <Switch
                            label={`${t('audio.plays')}: ${title}`}
                            checked={plays}
                            onCheckedChange={(plays) =>
                                router.put(
                                    update(place),
                                    { plays },
                                    { preserveScroll: true, onError: failed },
                                )
                            }
                        />
                        <span aria-hidden="true" className="md:hidden">
                            {t('audio.plays')}
                        </span>
                    </span>
                )}
            </td>
            <td className="md:px-4">
                <div className="flex items-center justify-end gap-1">
                    <Button
                        asChild
                        variant="outline"
                        className={cn(
                            'cursor-pointer has-focus-visible:outline-2',
                            isBusy && 'pointer-events-none opacity-50',
                        )}
                    >
                        <label>
                            {t(recording ? 'audio.replace' : 'audio.upload')}
                            <span className="sr-only">: {title}</span>
                            <input
                                type="file"
                                accept={KINDS}
                                className="sr-only"
                                disabled={isBusy}
                                onChange={({ target }) => {
                                    const file = target.files?.[0];
                                    target.value = '';

                                    if (file) {
                                        upload(file);
                                    }
                                }}
                            />
                        </label>
                    </Button>
                    {recording && (
                        <ConfirmDialog
                            title={t('audio.remove_recording', { title })}
                            description={t('common.irreversible')}
                            onConfirm={() => {
                                onChange();
                                router.delete(destroy(place), {
                                    preserveScroll: true,
                                    onError: failed,
                                });
                            }}
                        >
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={t('audio.remove_recording', {
                                    title,
                                })}
                            >
                                <Trash2 aria-hidden="true" />
                            </Button>
                        </ConfirmDialog>
                    )}
                </div>
            </td>
        </tr>
    );
}
