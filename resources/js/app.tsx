import { createInertiaApp, router } from '@inertiajs/react';
import { toast } from 'sonner';
import { Toaster } from '@/components/ui/sonner';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { t } from '@/lib/i18n';

const appName = import.meta.env.VITE_APP_NAME || 'PlayScript';

router.on('networkError', () => {
    toast.error(t('common.no_connection'));

    return false;
});

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            case name.startsWith('display/'):
            case name === 'productions/scene':
            case name === 'productions/practice/scene':
            case name === 'productions/recording/scene':
            case name === 'productions/departments/follow':
                return [];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <>
                {app}
                <Toaster />
            </>
        );
    },
    progress: {
        color: 'var(--color-green-bright)',
    },
});
