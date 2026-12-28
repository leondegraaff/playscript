import { Link, router } from '@inertiajs/react';
import { Ellipsis } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import type { OrderDialogState } from '@/components/running-order-dialog';
import RunningOrderDialog from '@/components/running-order-dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { t } from '@/lib/i18n';
import { move } from '@/lib/scenes';
import { cn } from '@/lib/utils';
import * as musicRoutes from '@/routes/productions/music';
import * as partRoutes from '@/routes/productions/parts';
import { update as updateOrder } from '@/routes/productions/running-order';
import * as sceneRoutes from '@/routes/productions/scenes';
import type { Generation, RunningOrderRow } from '@/types';

type Removal = { title: string; description: string; url: string };

const visit = {
    preserveScroll: true,
    preserveState: true,
    onError: (errors: Record<string, string>) =>
        toast.error(
            Object.values(errors)[0] ?? t('common.something_went_wrong'),
        ),
};

/**
 * The evening from start to end. Rows move by dragging or, with keyboard and
 * touch, from their menu.
 */
export default function RunningOrder({
    production,
    order,
    generations,
    canEdit,
    currentSceneId,
    showStatus = false,
}: {
    production: string;
    order: RunningOrderRow[];
    generations: Generation[];
    canEdit: boolean;
    currentSceneId?: number;
    showStatus?: boolean;
}) {
    const [dialog, setDialog] = useState<OrderDialogState | null>(null);
    const [removal, setRemoval] = useState<Removal | null>(null);
    const [dragged, setDragged] = useState<number | null>(null);
    const [target, setTarget] = useState<number | null>(null);

    const save = (rows: RunningOrderRow[]) =>
        router.put(
            updateOrder(production),
            {
                items: rows.map(({ id, scene }) => ({
                    id,
                    ...(scene && { parts: scene.parts.map((part) => part.id) }),
                })),
            },
            visit,
        );

    const moveRow = (from: number, to: number) => save(move(order, from, to));

    const movePart = (rowIndex: number, from: number, to: number) =>
        save(
            order.map((row, index) =>
                index === rowIndex && row.scene
                    ? {
                          ...row,
                          scene: {
                              ...row.scene,
                              parts: move(row.scene.parts, from, to),
                          },
                      }
                    : row,
            ),
        );

    return (
        <>
            <ol className="flex flex-col gap-0.5">
                {order.map((row, index) => {
                    const { id, scene, music } = row;
                    const title = scene?.title ?? music?.title ?? '';

                    const menu = canEdit && (
                        <RowMenu
                            name={title}
                            index={index}
                            count={order.length}
                            onMove={(to) => moveRow(index, to)}
                            onEdit={() =>
                                setDialog(
                                    scene
                                        ? { kind: 'scene', scene }
                                        : { kind: 'music', music: music! },
                                )
                            }
                            onAddPart={
                                scene
                                    ? () =>
                                          setDialog({
                                              kind: 'part',
                                              sceneId: scene.id,
                                          })
                                    : undefined
                            }
                            onRemove={() =>
                                setRemoval({
                                    title,
                                    description: t(
                                        scene
                                            ? 'order.remove_scene_warning'
                                            : 'common.irreversible',
                                    ),
                                    url: scene
                                        ? sceneRoutes.destroy.url({
                                              production,
                                              scene: scene.id,
                                          })
                                        : musicRoutes.destroy.url({
                                              production,
                                              musicItem: music!.id,
                                          }),
                                })
                            }
                        />
                    );

                    return (
                        <li
                            key={id}
                            draggable={canEdit}
                            onDragStart={(event) => {
                                event.dataTransfer.effectAllowed = 'move';
                                setDragged(index);
                            }}
                            onDragEnd={() => {
                                setDragged(null);
                                setTarget(null);
                            }}
                            onDragOver={(event) => {
                                if (dragged !== null) {
                                    event.preventDefault();
                                    setTarget(index);
                                }
                            }}
                            onDrop={(event) => {
                                event.preventDefault();

                                if (dragged !== null && dragged !== index) {
                                    moveRow(dragged, index);
                                }
                            }}
                            className={cn(
                                dragged === index && 'opacity-50',
                                target === index &&
                                    dragged !== index &&
                                    'rounded-sm outline-2 outline-green-bright',
                            )}
                        >
                            {scene ? (
                                <Row
                                    href={sceneRoutes.show.url({
                                        production,
                                        scene: scene.id,
                                    })}
                                    current={scene.id === currentSceneId}
                                    menu={menu}
                                    end={
                                        <>
                                            {showStatus && (
                                                <span className="text-small font-normal text-muted">
                                                    {t(
                                                        `scene_status.${scene.status}`,
                                                    )}
                                                </span>
                                            )}
                                            <span>
                                                {scene.generations
                                                    .map(({ letter }) => letter)
                                                    .join(' ')}
                                            </span>
                                        </>
                                    }
                                >
                                    {`${scene.number} · ${scene.title}`}
                                </Row>
                            ) : (
                                <Row
                                    menu={menu}
                                    className="pl-6 text-muted italic"
                                >
                                    {t('order.music', { title })}
                                </Row>
                            )}

                            {scene && scene.parts.length > 0 && (
                                <ol>
                                    {scene.parts.map((part, partIndex) => (
                                        <li key={part.id}>
                                            <Row
                                                href={`${sceneRoutes.show.url({ production, scene: scene.id })}#part-${part.id}`}
                                                className="pl-6"
                                                menu={
                                                    canEdit && (
                                                        <RowMenu
                                                            name={part.title}
                                                            index={partIndex}
                                                            count={
                                                                scene.parts
                                                                    .length
                                                            }
                                                            onMove={(to) =>
                                                                movePart(
                                                                    index,
                                                                    partIndex,
                                                                    to,
                                                                )
                                                            }
                                                            onEdit={() =>
                                                                setDialog({
                                                                    kind: 'part',
                                                                    sceneId:
                                                                        scene.id,
                                                                    part,
                                                                })
                                                            }
                                                            onRemove={() =>
                                                                setRemoval({
                                                                    title: part.title,
                                                                    description:
                                                                        t(
                                                                            'common.irreversible',
                                                                        ),
                                                                    url: partRoutes.destroy.url(
                                                                        {
                                                                            production,
                                                                            scene: scene.id,
                                                                            part: part.id,
                                                                        },
                                                                    ),
                                                                })
                                                            }
                                                        />
                                                    )
                                                }
                                            >
                                                {t('order.part', {
                                                    number: partIndex + 1,
                                                    title: part.title,
                                                })}
                                            </Row>
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </li>
                    );
                })}
            </ol>

            <RunningOrderDialog
                production={production}
                order={order}
                generations={generations}
                state={dialog}
                onClose={() => setDialog(null)}
            />
            <ConfirmDialog
                open={removal !== null}
                onOpenChange={() => setRemoval(null)}
                title={t('order.remove_title', { title: removal?.title ?? '' })}
                description={removal?.description ?? ''}
                onConfirm={() => removal && router.delete(removal.url, visit)}
            />
        </>
    );
}

function Row({
    href,
    current = false,
    end,
    menu,
    className,
    children,
}: {
    href?: string;
    current?: boolean;
    end?: ReactNode;
    menu: ReactNode;
    className?: string;
    children: ReactNode;
}) {
    const inner = cn(
        'flex min-h-11 min-w-0 flex-1 items-center gap-3 rounded-sm px-2',
        className,
    );
    const content = (
        <>
            <span className="min-w-0 flex-1 break-words">{children}</span>
            {end}
        </>
    );

    return (
        <div
            className={cn(
                'flex items-center rounded-sm',
                current ? 'bg-tint font-semibold' : 'hover:bg-soft',
            )}
        >
            {href ? (
                <Link
                    href={href}
                    draggable={false}
                    aria-current={current ? 'page' : undefined}
                    className={inner}
                >
                    {content}
                </Link>
            ) : (
                <div className={inner}>{content}</div>
            )}
            {menu}
        </div>
    );
}

function RowMenu({
    name,
    index,
    count,
    onMove,
    onEdit,
    onAddPart,
    onRemove,
}: {
    name: string;
    index: number;
    count: number;
    onMove: (to: number) => void;
    onEdit: () => void;
    onAddPart?: () => void;
    onRemove: () => void;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                aria-label={t('common.actions_for', { name })}
                className="flex size-11 shrink-0 items-center justify-center rounded-sm text-muted -outline-offset-2 hover:text-ink"
            >
                <Ellipsis className="size-4" aria-hidden="true" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem onSelect={onEdit}>
                    {t('common.edit')}
                </DropdownMenuItem>
                {onAddPart && (
                    <DropdownMenuItem onSelect={onAddPart}>
                        {t('order.add_part')}
                    </DropdownMenuItem>
                )}
                <DropdownMenuItem
                    disabled={index === 0}
                    onSelect={() => onMove(index - 1)}
                >
                    {t('common.move_up')}
                </DropdownMenuItem>
                <DropdownMenuItem
                    disabled={index === count - 1}
                    onSelect={() => onMove(index + 1)}
                >
                    {t('common.move_down')}
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={onRemove}>
                    {t('common.remove')}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
