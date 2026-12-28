import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import PageHeader from '@/components/page-header';
import Pill from '@/components/pill';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { t } from '@/lib/i18n';
import {
    canStore,
    clearAll,
    download,
    knowsConnection,
    mayDownload,
    readSettings,
    saveSettings,
    TooLittleSpace,
    useOfflineState,
} from '@/lib/offline';
import { megabytes } from '@/lib/utils';
import type { OfflineScene, OfflineSettings, StoredScene } from '@/types';

export default function OfflinePractice({
    revision,
    scenes,
}: {
    revision: number | null;
    scenes: OfflineScene[];
}) {
    const { currentProduction, auth } = usePage().props;
    const { stored, busy } = useOfflineState();
    const [settings, setSettings] = useState(readSettings);

    if (!currentProduction || !auth.user) {
        return null;
    }

    const { slug, member } = currentProduction;
    const user = auth.user.id;
    const mine = (stored ?? []).filter(({ production }) => production === slug);

    const change = (part: Partial<OfflineSettings>) => {
        const next = { ...settings, ...part };
        setSettings(next);
        saveSettings(next);
    };

    const fetchScene = (id: number) => {
        if (!mayDownload(settings)) {
            toast.error(t('offline.no_wifi'));

            return;
        }

        download(user, slug, id).catch((error: unknown) => {
            toast.error(
                t(
                    error instanceof TooLittleSpace
                        ? 'offline.no_space'
                        : 'offline.failed',
                ),
            );
        });
    };

    return (
        <>
            <Head title={t('offline.title')} />
            <div className="mx-auto flex w-full max-w-xl flex-col gap-3">
                <PageHeader
                    title={t('offline.title')}
                    subtitle={[
                        member.display_name,
                        t(
                            scenes.length === 1
                                ? 'offline.scenes_one'
                                : 'offline.scenes_many',
                            { count: scenes.length },
                        ),
                    ].join(' · ')}
                />
                {!canStore() ? (
                    <p className="text-muted">{t('offline.not_possible')}</p>
                ) : (
                    <>
                        <section className="flex items-center justify-between gap-3 rounded-lg border bg-surface p-4">
                            <div>
                                <p className="text-lg font-bold">
                                    {t('offline.in_use', {
                                        size: megabytes(
                                            (stored ?? []).reduce(
                                                (sum, { size }) => sum + size,
                                                0,
                                            ),
                                        ),
                                    })}
                                </p>
                                <p className="text-small text-muted">
                                    {t('offline.scenes_of', {
                                        count: mine.length,
                                        total: scenes.length,
                                    })}
                                </p>
                            </div>
                            <Button
                                variant="outline"
                                disabled={
                                    !stored?.length &&
                                    Object.keys(busy).length === 0
                                }
                                onClick={() => void clearAll()}
                            >
                                {t('offline.clear')}
                            </Button>
                        </section>
                        {scenes.length === 0 && (
                            <p className="text-muted">{t('practice.none')}</p>
                        )}
                        <ul className="grid gap-2.5">
                            {scenes.map((scene) => (
                                <Row
                                    key={scene.id}
                                    scene={scene}
                                    revision={revision}
                                    stored={mine.find(
                                        ({ id }) => id === scene.id,
                                    )}
                                    isKnown={stored !== null}
                                    progress={busy[scene.id]}
                                    onDownload={() => fetchScene(scene.id)}
                                />
                            ))}
                        </ul>
                        <div className="divide-y-1 divide-soft rounded-lg border bg-surface px-4 py-1">
                            {knowsConnection() && (
                                <Setting
                                    label={t('offline.wifi_only')}
                                    checked={settings.wifi_only}
                                    onChange={(wifi_only) =>
                                        change({ wifi_only })
                                    }
                                />
                            )}
                            <Setting
                                label={t('offline.automatic')}
                                checked={settings.is_automatic}
                                onChange={(is_automatic) =>
                                    change({ is_automatic })
                                }
                            />
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

function Setting({
    label,
    checked,
    onChange,
}: {
    label: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
}) {
    return (
        <div className="flex min-h-14 items-center justify-between gap-3">
            <span aria-hidden="true" className="font-semibold">
                {label}
            </span>
            <Switch
                label={label}
                checked={checked}
                onCheckedChange={onChange}
            />
        </div>
    );
}

function Row({
    scene,
    revision,
    stored,
    isKnown,
    progress,
    onDownload,
}: {
    scene: OfflineScene;
    revision: number | null;
    stored: StoredScene | undefined;
    /** Whether the browser told what it has. */
    isKnown: boolean;
    progress: number | undefined;
    onDownload: () => void;
}) {
    const title = `${t('common.scene', { number: scene.number })} · ${scene.title}`;
    const isOld = stored !== undefined && stored.version !== scene.version;
    const facts = isOld
        ? [
              revision !== null && revision !== stored.revision
                  ? t('offline.updated_in', { number: revision })
                  : t('offline.updated'),
          ]
        : [
              scene.voices > 0 &&
                  t(
                      scene.voices === 1
                          ? 'offline.voices_one'
                          : 'offline.voices_many',
                      { count: scene.voices },
                  ),
              scene.has_music && t('offline.with_music'),
          ];

    return (
        <li className="flex min-h-16 items-center gap-3 rounded-lg border bg-surface px-4 py-3">
            <div className="min-w-0 flex-1">
                <p className="font-semibold break-words">{title}</p>
                <p className="text-small text-muted">
                    {[megabytes(scene.size), ...facts]
                        .filter(Boolean)
                        .join(' · ')}
                </p>
            </div>
            <span role="status">
                {progress !== undefined ? (
                    <Pill tone="quiet">
                        {t('offline.busy', {
                            count: Math.round(progress * 100),
                        })}
                    </Pill>
                ) : (
                    stored &&
                    !isOld && (
                        <Pill tone="positive">{t('offline.on_device')}</Pill>
                    )
                )}
            </span>
            {isKnown && progress === undefined && (!stored || isOld) && (
                <Button variant="outline" onClick={onDownload}>
                    {t(isOld ? 'offline.update' : 'offline.download')}
                    <span className="sr-only">: {title}</span>
                </Button>
            )}
        </li>
    );
}
