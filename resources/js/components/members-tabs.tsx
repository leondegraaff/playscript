import TabNav from '@/components/tab-nav';
import { t } from '@/lib/i18n';
import { index as applications } from '@/routes/productions/applications';
import { index as members } from '@/routes/productions/members';

/** Who is in, and who asked to be. */
export default function MembersTabs({
    production,
    waiting,
}: {
    production: string;
    waiting: number;
}) {
    return (
        <TabNav
            label={t('members.title')}
            tabs={[
                {
                    label: t('members.tab'),
                    href: members(production),
                    isExact: true,
                },
                {
                    label:
                        waiting > 0
                            ? t('applications.tab_count', { count: waiting })
                            : t('applications.title'),
                    href: applications(production),
                },
            ]}
        />
    );
}
