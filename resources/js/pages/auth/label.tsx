import { Head, setLayoutProps, usePage } from '@inertiajs/react';
import { Mail, Phone } from 'lucide-react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { home, login } from '@/routes';

/** What somebody without access sees of a label: whose it is. */
export default function Label({
    owner: { name, phone, email },
}: {
    owner: { name: string | null; phone: string | null; email: string | null };
}) {
    const { user } = usePage().props.auth;
    const title = name
        ? t('label.owned_by', { name })
        : t('label.owner_unknown');

    setLayoutProps({ title });

    return (
        <>
            <Head title={title} />
            <div className="flex flex-col gap-3">
                {phone && (
                    <Button asChild>
                        <a href={`tel:${phone.replace(/[^\d+]/g, '')}`}>
                            <Phone aria-hidden="true" />
                            {phone}
                        </a>
                    </Button>
                )}
                {email && (
                    <Button variant="outline" asChild>
                        <a href={`mailto:${email}`} className="break-all">
                            <Mail aria-hidden="true" />
                            {email}
                        </a>
                    </Button>
                )}
                <TextLink href={user ? home() : login()}>
                    {t(user ? 'common.continue' : 'auth.log_in')}
                </TextLink>
            </div>
        </>
    );
}
