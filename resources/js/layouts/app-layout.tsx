import type { InertiaLinkProps } from '@inertiajs/react';
import { Link, usePage } from '@inertiajs/react';
import { BookOpen, Heart, Share2 } from 'lucide-react';
import type { ReactNode } from 'react';
import Brand from '@/components/brand';
import {
    AccountMenuItems,
    ProductionMenuItems,
} from '@/components/navigation-menus';
import { useShare } from '@/components/share-button';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useAccountAppearance } from '@/hooks/use-appearance';
import { useIsCurrentUrl } from '@/hooks/use-current-url';
import { useOffline } from '@/hooks/use-offline';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { script, show } from '@/routes/productions';
import { index as audio, music } from '@/routes/productions/audio';
import { index as characters } from '@/routes/productions/characters';
import { index as departments } from '@/routes/productions/departments';
import { mine as myLooks } from '@/routes/productions/looks';
import { mine as myTasks } from '@/routes/productions/tasks';
import { show as showInventory } from '@/routes/inventories';
import { show as startInventory } from '@/routes/productions/inventory';
import { index as members } from '@/routes/productions/members';
import { schedule } from '@/routes/productions/planning';
import { index as practice } from '@/routes/productions/practice';
import { index as print } from '@/routes/productions/print';
import { index as recording } from '@/routes/productions/recording';
import { index as revisions } from '@/routes/productions/revisions';
import { open as openScript } from '@/routes/productions/script';

type Item = {
    label: string;
    mobileLabel?: string;
    /** On a phone in the menu 'Meer' instead of in the bar. */
    isExtra?: boolean;
    /** Stays marked on the tabs under this page. */
    hasPagesBelow?: boolean;
    /** Another page of the same part of the tool. */
    also?: Item['href'];
    /** The page they are under, when the link leads to one of them. */
    top?: Item['href'];
    href: NonNullable<InertiaLinkProps['href']>;
};

const tabClass =
    'flex min-h-15 flex-1 items-center justify-center border-t-3 border-transparent text-caption -outline-offset-2';

export default function AppLayout({ children }: { children: ReactNode }) {
    const { auth, currentProduction, donationUrl, manualUrl, name, website } =
        usePage().props;
    const share = useShare();
    const shareTool = () => void share({ title: name, url: website });
    const isCurrentUrl = useIsCurrentUrl();
    const isCurrent = ({ href, top, also, hasPagesBelow }: Item) =>
        isCurrentUrl(top ?? href, hasPagesBelow) ||
        (also !== undefined && isCurrentUrl(also, true));
    useAccountAppearance();
    useOffline();

    const items: Item[] = [];

    if (currentProduction) {
        const { slug, can, inventory_id: inventory } = currentProduction;

        items.push(
            {
                label: t('nav.dashboard'),
                mobileLabel: t('nav.start'),
                href: show(slug),
            },
            {
                label: t('nav.script'),
                href: can.edit_script ? openScript(slug) : script(slug),
                top: script(slug),
                hasPagesBelow: can.edit_script,
            },
            ...(can.practice
                ? [
                      {
                          label: t('practice.title'),
                          href: practice(slug),
                          hasPagesBelow: true,
                      },
                  ]
                : []),
            {
                label: t('nav.characters'),
                href: characters(slug),
                isExtra: can.practice,
                hasPagesBelow: true,
            },
            {
                label: t('planning.title'),
                mobileLabel: t('planning.schedule'),
                href: schedule(slug),
                hasPagesBelow: true,
            },
        );

        items.push({
            label: t('departments.title'),
            href: departments(slug),
            isExtra: true,
            hasPagesBelow: true,
        });

        if (inventory !== null || can.arrange_work) {
            items.push({
                label: t('inventory.title'),
                href:
                    inventory === null
                        ? startInventory(slug)
                        : showInventory(inventory),
                also: startInventory(slug),
                isExtra: true,
                hasPagesBelow: true,
            });
        }

        items.push({
            label: t('tasks.mine'),
            href: myTasks(slug),
            isExtra: true,
        });

        if (can.own_looks) {
            items.push({
                label: t('looks.mine'),
                href: myLooks(slug),
                isExtra: true,
                hasPagesBelow: true,
            });
        }

        if (can.record) {
            items.push({
                label: t('recording.title'),
                href: recording(slug),
                isExtra: true,
            });
        }

        if (can.manage_music) {
            items.push({
                label: t('audio.title'),
                href: can.review_recordings ? audio(slug) : music(slug),
                isExtra: true,
                hasPagesBelow: true,
            });
        }

        items.push({
            label: t('revision.title'),
            href: revisions(slug),
            isExtra: true,
        });
        items.push({
            label: t('print.title'),
            href: print(slug),
            isExtra: true,
        });

        if (can.manage_members) {
            items.push({
                label: t('nav.members'),
                href: members(slug),
                isExtra: true,
                hasPagesBelow: true,
            });
        }
    }

    return (
        <div className="flex min-h-svh">
            <a
                href="#content"
                className="sr-only rounded-md bg-surface px-4 py-3 focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50"
            >
                {t('nav.skip')}
            </a>

            <aside className="sticky top-0 hidden h-svh w-55 shrink-0 flex-col gap-6 overflow-y-auto border-r bg-surface px-4 py-6 md:flex">
                <div className="flex flex-col gap-3">
                    <Brand className="px-1" />
                    <DropdownMenu>
                        <DropdownMenuTrigger className="min-h-11 rounded-md border bg-ground px-3 py-2 text-left">
                            <span className="block truncate">
                                {currentProduction?.name ??
                                    t('productions.title')}
                            </span>
                            <span className="block text-caption text-muted">
                                {t('nav.switch_production')}
                            </span>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" className="w-56">
                            <ProductionMenuItems />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>

                <nav aria-label={t('nav.main')} className="flex flex-col gap-1">
                    {items.map((item) => (
                        <Link
                            key={item.label}
                            href={item.href}
                            aria-current={isCurrent(item) ? 'page' : undefined}
                            className={cn(
                                'flex min-h-11 items-center rounded-md px-3 text-[15px]',
                                isCurrent(item)
                                    ? 'bg-slate font-semibold text-on-slate'
                                    : 'hover:bg-soft',
                            )}
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>

                <div className="mt-auto flex flex-col gap-2">
                    <Button variant="outline" asChild>
                        <a
                            href={manualUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <BookOpen aria-hidden="true" />
                            {t('nav.manual')}
                        </a>
                    </Button>
                    <Button variant="outline" onClick={shareTool}>
                        <Share2 aria-hidden="true" />
                        {t('nav.share', { name })}
                    </Button>
                    <Button variant="outline" asChild>
                        <a
                            href={donationUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <Heart aria-hidden="true" />
                            {t('nav.donate')}
                        </a>
                    </Button>
                    <DropdownMenu>
                        <DropdownMenuTrigger className="min-h-11 truncate rounded-md px-3 text-left hover:bg-soft">
                            {auth.user?.name}
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" className="w-56">
                            <AccountMenuItems />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </aside>

            <main
                id="content"
                tabIndex={-1}
                className="mx-auto flex w-full max-w-6xl min-w-0 flex-col gap-4 px-4 pt-5 pb-24 outline-none md:px-8 md:pb-8"
            >
                {children}
            </main>

            <nav
                aria-label={t('nav.main')}
                className="fixed inset-x-0 bottom-0 z-40 flex border-t bg-surface pb-[env(safe-area-inset-bottom)] md:hidden"
            >
                {items
                    .filter(({ isExtra }) => !isExtra)
                    .map((item) => (
                        <Link
                            key={item.label}
                            href={item.href}
                            aria-current={isCurrent(item) ? 'page' : undefined}
                            className={cn(
                                tabClass,
                                isCurrent(item) && 'border-slate font-bold',
                            )}
                        >
                            {item.mobileLabel ?? item.label}
                        </Link>
                    ))}
                <DropdownMenu>
                    <DropdownMenuTrigger className={tabClass}>
                        {t('nav.more')}
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-64">
                        {items
                            .filter(({ isExtra }) => isExtra)
                            .map(({ label, href }) => (
                                <DropdownMenuItem key={label} asChild>
                                    <Link href={href}>{label}</Link>
                                </DropdownMenuItem>
                            ))}
                        {currentProduction && <DropdownMenuSeparator />}
                        <ProductionMenuItems />
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <a
                                href={manualUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {t('nav.manual')}
                            </a>
                        </DropdownMenuItem>
                        <DropdownMenuItem onSelect={shareTool}>
                            {t('nav.share', { name })}
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            <a
                                href={donationUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {t('nav.donate')}
                            </a>
                        </DropdownMenuItem>
                        <AccountMenuItems />
                    </DropdownMenuContent>
                </DropdownMenu>
            </nav>
        </div>
    );
}
