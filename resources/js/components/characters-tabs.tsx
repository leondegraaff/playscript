import TabNav from '@/components/tab-nav';
import { t } from '@/lib/i18n';
import { index as casting } from '@/routes/productions/casting';
import { index as characters } from '@/routes/productions/characters';

/** Only for whoever decides about the roles. */
export default function CharactersTabs({ production }: { production: string }) {
    return (
        <TabNav
            label={t('characters.title')}
            tabs={[
                {
                    label: t('characters.list'),
                    href: characters(production),
                    isExact: true,
                },
                { label: t('casting.title'), href: casting(production) },
            ]}
        />
    );
}
