import { usePage } from '@inertiajs/react';
import TabNav from '@/components/tab-nav';
import { t } from '@/lib/i18n';
import { index as casting } from '@/routes/productions/casting';
import { cast, index as characters } from '@/routes/productions/characters';
import { index as relations } from '@/routes/productions/relations';

/** The last one is only for whoever decides about the roles. */
export default function CharactersTabs() {
    const { props, url } = usePage();
    const production = props.currentProduction;

    return (
        production && (
            <TabNav
                label={t('characters.title')}
                tabs={[
                    {
                        label: t('characters.dossiers'),
                        href: characters(production.slug),
                        // Its own pages end in a number, the other tabs do not.
                        isExact: !/\/characters\/\d+/.test(url),
                    },
                    {
                        label: t('characters.relations'),
                        href: relations(production.slug),
                    },
                    {
                        label: t('characters.cast'),
                        href: cast(production.slug),
                    },
                    ...(production.can.manage_members
                        ? [
                              {
                                  label: t('casting.title'),
                                  href: casting(production.slug),
                              },
                          ]
                        : []),
                ]}
            />
        )
    );
}
