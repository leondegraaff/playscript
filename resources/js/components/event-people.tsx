import AnswerBadge from '@/components/answer-badge';
import { t } from '@/lib/i18n';
import { partLabel } from '@/lib/planning';
import type { AskedMember } from '@/types';

/** How many of these people can come, and who is an exception. */
export default function EventPeople({
    title = t('planning.availability'),
    people,
}: {
    title?: string;
    people: AskedMember[];
}) {
    const seen = people.filter(({ answer }) => answer !== null);
    const able = seen.filter(
        ({ answer }) =>
            answer?.status === 'yes' || answer?.status === 'partial',
    ).length;
    const exceptions = seen.filter(({ answer }) => answer?.status !== 'yes');

    return (
        <section className="grid content-start gap-3 rounded-lg border bg-surface p-4">
            <h2>
                <span className="block text-caption font-semibold tracking-wide text-muted uppercase">
                    {title}
                </span>
                <span className="block text-lg font-bold">
                    {seen.length === 0
                        ? t('event.no_people')
                        : t('event.can_come', {
                              count: able,
                              total: seen.length,
                          })}
                </span>
            </h2>
            {seen.length > 0 && (
                <div className="h-1.5 overflow-hidden rounded-pill bg-soft">
                    <div
                        className="h-full bg-green-bright"
                        style={{ width: `${(able / seen.length) * 100}%` }}
                    />
                </div>
            )}
            {exceptions.length > 0 && (
                <ul className="max-h-120 divide-y-1 divide-soft overflow-y-auto">
                    {exceptions.map((member) => (
                        <li
                            key={member.id}
                            className="flex items-center justify-between gap-3 py-2"
                        >
                            <div className="min-w-0">
                                <p className="font-semibold">{member.name}</p>
                                <p className="text-small text-muted">
                                    {partLabel(member)}
                                </p>
                            </div>
                            {member.answer && (
                                <AnswerBadge answer={member.answer} />
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
