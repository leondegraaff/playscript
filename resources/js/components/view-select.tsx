import { useState } from 'react';
import { Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import type { CastRole, View } from '@/lib/views';
import { defaultView, isView } from '@/lib/views';
import type { CurrentProduction } from '@/types';

/** The chosen view, kept in this browser for each production. */
export function useView(
    { slug, member }: CurrentProduction,
    roles: CastRole[],
): [View, (view: View) => void] {
    const key = `view:${slug}`;
    const [view, setView] = useState<View>(() => {
        const kept = window.localStorage.getItem(key);

        return isView(kept, roles) ? kept : defaultView(member, roles);
    });

    return [
        isView(view, roles) ? view : defaultView(member, roles),
        (next) => {
            window.localStorage.setItem(key, next);
            setView(next);
        },
    ];
}

export const roleName = ({
    name,
    player,
}: Pick<CastRole, 'name' | 'player'>): string =>
    player ? `${name} (${player})` : name;

export default function ViewSelect({
    view,
    roles,
    onChange,
    className,
}: {
    view: View;
    roles: CastRole[];
    onChange: (view: View) => void;
    className?: string;
}) {
    return (
        <Select
            aria-label={t('view.title')}
            value={view}
            onChange={({ target }) => {
                if (isView(target.value, roles)) {
                    onChange(target.value);
                }
            }}
            className={className}
        >
            <optgroup label={t('view.title')}>
                <option value="all">{t('view.all')}</option>
                {roles.some(({ is_mine }) => is_mine) && (
                    <option value="mine">{t('view.mine')}</option>
                )}
                {(['tech', 'set', 'props'] as const).map((department) => (
                    <option key={department} value={department}>
                        {t(`department.${department}`)}
                    </option>
                ))}
            </optgroup>
            {roles.length > 0 && (
                <optgroup label={t('view.roles')}>
                    {roles.map((role) => (
                        <option key={role.key} value={`role:${role.key}`}>
                            {roleName(role)}
                        </option>
                    ))}
                </optgroup>
            )}
        </Select>
    );
}
