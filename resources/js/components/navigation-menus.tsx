import { Link, router, usePage } from '@inertiajs/react';
import { Check } from 'lucide-react';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { t } from '@/lib/i18n';
import { clearAll } from '@/lib/offline';
import { logout } from '@/routes';
import { edit as notifications } from '@/routes/notifications';
import { create, index, show } from '@/routes/productions';
import { edit } from '@/routes/profile';

export function ProductionMenuItems() {
    const { auth, productions, currentProduction } = usePage().props;

    return (
        <>
            {productions.map(({ slug, name }) => (
                <DropdownMenuItem key={slug} asChild>
                    <Link href={show(slug)}>
                        <span className="truncate">{name}</span>
                        {slug === currentProduction?.slug && (
                            <Check className="ml-auto" aria-hidden="true" />
                        )}
                    </Link>
                </DropdownMenuItem>
            ))}
            {productions.length > 0 && <DropdownMenuSeparator />}
            <DropdownMenuItem asChild>
                <Link href={index()}>{t('nav.all_productions')}</Link>
            </DropdownMenuItem>
            {auth.user?.can_create_productions && (
                <DropdownMenuItem asChild>
                    <Link href={create()}>{t('productions.new')}</Link>
                </DropdownMenuItem>
            )}
        </>
    );
}

export function AccountMenuItems() {
    return (
        <>
            <DropdownMenuItem asChild>
                <Link href={notifications()}>{t('notifications.title')}</Link>
            </DropdownMenuItem>
            <DropdownMenuItem asChild>
                <Link href={edit()}>{t('nav.settings')}</Link>
            </DropdownMenuItem>
            <DropdownMenuItem asChild>
                <Link
                    href={logout()}
                    as="button"
                    className="w-full"
                    onClick={() => {
                        router.flushAll();
                        void clearAll();
                    }}
                    data-test="logout-button"
                >
                    {t('nav.log_out')}
                </Link>
            </DropdownMenuItem>
        </>
    );
}
