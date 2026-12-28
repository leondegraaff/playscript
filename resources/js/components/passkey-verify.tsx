import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { KeyRound } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { home } from '@/routes';

export default function PasskeyVerify({
    routes,
    label,
}: {
    routes?: { options: UrlMethodPair; submit: UrlMethodPair };
    label: string;
}) {
    const { verify, isLoading, error, isSupported } = usePasskeyVerify({
        ...(routes && {
            routes: {
                options: routes.options.url,
                submit: routes.submit.url,
            },
        }),
        onSuccess: (response) => {
            router.visit(response.redirect ?? home());
        },
    });

    if (!isSupported) {
        return null;
    }

    return (
        <div className="grid gap-2">
            <Button
                type="button"
                variant="outline"
                onClick={verify}
                disabled={isLoading}
            >
                <KeyRound aria-hidden="true" />
                {isLoading ? t('auth.busy') : label}
            </Button>
            <InputError message={error ?? undefined} />
        </div>
    );
}
