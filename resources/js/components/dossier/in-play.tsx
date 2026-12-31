import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PartCard from '@/components/dossier/part-card';
import TextLink from '@/components/text-link';
import { t } from '@/lib/i18n';
import { shortUrl } from '@/lib/ideas';
import { minutes } from '@/lib/scene-plan';
import { cn } from '@/lib/utils';
import { index as ideasIndex } from '@/routes/productions/ideas';
import { show as showLook } from '@/routes/productions/looks';
import { index as plan } from '@/routes/productions/plan';
import { show as showScene } from '@/routes/productions/scenes';
import type { DossierPlay } from '@/types';

type Row = { label: string; value: ReactNode };

/** What the script says about a character. */
export function InPlay({
    production,
    play: { scenes, text, together },
}: {
    production: string;
    play: DossierPlay;
}) {
    if (scenes.length === 0) {
        return null;
    }

    return (
        <PartCard title={t('dossier.in_play')}>
            <ol className="grid grid-cols-[repeat(auto-fill,minmax(2.75rem,1fr))] gap-1">
                {scenes.map((scene) => (
                    <SceneBox
                        key={scene.id}
                        production={production}
                        scene={scene}
                    />
                ))}
            </ol>
            <Rows
                rows={[
                    ...(text.lines > 0
                        ? [
                              {
                                  label: t('dossier.lines'),
                                  value: [
                                      text.lines === 1
                                          ? t('speakers.lines_one')
                                          : t('speakers.lines_many', {
                                                count: text.lines,
                                            }),
                                      t('scene_plan.count_minutes', {
                                          count: minutes(text.seconds),
                                      }),
                                  ].join(' · '),
                              },
                          ]
                        : []),
                    ...(together.length > 0
                        ? [
                              {
                                  label: t('dossier.together'),
                                  value: together
                                      .map(
                                          ({ name, count }) =>
                                              `${name} (${count})`,
                                      )
                                      .join(', '),
                              },
                          ]
                        : []),
                ]}
            />
        </PartCard>
    );
}

/** Filled when the character is in it, open when that is only the plan. */
function SceneBox({
    production,
    scene: {
        id,
        number,
        title,
        is_in: isIn,
        is_planned: isPlanned,
        is_started: isStarted = true,
    },
}: {
    production: string;
    scene: DossierPlay['scenes'][number];
}) {
    const name = number ? t('editor.scene', { number, title }) : title;
    const className =
        'grid min-h-11 place-items-center overflow-hidden rounded-sm px-0.5 text-small';

    return (
        <li>
            {isIn ? (
                <Link
                    href={
                        isStarted
                            ? showScene({ production, scene: id })
                            : `${plan.url(production)}#scene-${id}`
                    }
                    title={name}
                    aria-label={
                        isPlanned
                            ? `${name}, ${t('scene_status.planned')}`
                            : name
                    }
                    className={cn(
                        className,
                        'font-semibold',
                        isPlanned
                            ? 'border-2 border-dashed border-muted'
                            : 'bg-slate text-on-slate',
                    )}
                >
                    {number ?? '·'}
                </Link>
            ) : (
                <span
                    title={name}
                    className={cn(className, 'bg-soft text-muted')}
                >
                    <span aria-hidden="true">{number ?? '·'}</span>
                    <span className="sr-only">
                        {t('dossier.not_in', { scene: name })}
                    </span>
                </span>
            )}
        </li>
    );
}

/** What other lists have of a character. */
export function Belongs({
    production,
    play: { players, looks, props, ideas },
}: {
    production: string;
    play: DossierPlay;
}) {
    const rows: Row[] = [
        {
            label: t('dossier.players'),
            value:
                players
                    .map(({ name, generation }) =>
                        generation ? `${name} (${generation})` : name,
                    )
                    .join(', ') || t('dossier.no_player'),
        },
        ...(looks.length > 0
            ? [
                  {
                      label: t('dossier.looks'),
                      value: (
                          <Links
                              links={looks.map(({ id, name, player }) => ({
                                  key: id,
                                  href: showLook.url({ production, look: id }),
                                  text: `${name} (${player})`,
                              }))}
                          />
                      ),
                  },
              ]
            : []),
        ...(props.length > 0
            ? [{ label: t('props.title'), value: props.join(', ') }]
            : []),
        ...(ideas.length > 0
            ? [
                  {
                      label: t('ideas.title'),
                      value: (
                          <Links
                              links={ideas.map(({ id, text, url }) => ({
                                  key: id,
                                  href: `${ideasIndex.url(production)}#idea-${id}`,
                                  text:
                                      text ||
                                      (url ? shortUrl(url) : t('ideas.photo')),
                              }))}
                          />
                      ),
                  },
              ]
            : []),
    ];

    return (
        <PartCard title={t('dossier.belongs')}>
            <Rows rows={rows} />
        </PartCard>
    );
}

function Rows({ rows }: { rows: Row[] }) {
    return (
        rows.length > 0 && (
            <dl className="divide-y-1 divide-soft">
                {rows.map(({ label, value }) => (
                    <div
                        key={label}
                        className="flex items-baseline justify-between gap-4 py-2"
                    >
                        <dt className="shrink-0 text-muted">{label}</dt>
                        <dd className="min-w-0 text-right break-words">
                            {value}
                        </dd>
                    </div>
                ))}
            </dl>
        )
    );
}

function Links({
    links,
}: {
    links: { key: number; href: string; text: string }[];
}) {
    return (
        <ul>
            {links.map(({ key, href, text }) => (
                <li key={key}>
                    <TextLink
                        href={href}
                        className="line-clamp-2 min-h-11 content-center md:min-h-0"
                    >
                        {text}
                    </TextLink>
                </li>
            ))}
        </ul>
    );
}
