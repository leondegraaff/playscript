import { Head } from '@inertiajs/react';
import AppearancePicker from '@/components/appearance-picker';
import LanguageSelect from '@/components/language-select';
import Panel from '@/components/panel';
import { t } from '@/lib/i18n';

export default function Appearance() {
    return (
        <>
            <Head title={t('settings.appearance')} />
            <Panel title={t('settings.appearance')}>
                <AppearancePicker />
            </Panel>
            <Panel title={t('settings.language')}>
                <LanguageSelect className="max-w-xs" />
            </Panel>
        </>
    );
}
