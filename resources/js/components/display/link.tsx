import { Link } from '@inertiajs/react';
import { Monitor } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { index } from '@/routes/productions/displays';

/** To the remote of the large screen. */
export default function DisplayLink({ production }: { production: string }) {
    return (
        <Button variant="outline" asChild>
            <Link href={index(production)}>
                <Monitor aria-hidden="true" />
                {t('display.title')}
            </Link>
        </Button>
    );
}
