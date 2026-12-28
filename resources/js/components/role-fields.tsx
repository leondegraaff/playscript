import { useState } from 'react';
import InputError from '@/components/input-error';
import Tick from '@/components/tick';
import { t } from '@/lib/i18n';
import { departments, roles } from '@/lib/members';
import type { CustomRole, Department, Does } from '@/types';

/** What someone does: any number of things, and per department its head. */
export default function RoleFields({
    chosen,
    customRoles,
    error,
}: {
    /** What is ticked at first. */
    chosen: Does;
    customRoles: CustomRole[];
    error?: string;
}) {
    const [inside, setInside] = useState<Department[]>(chosen.departments);

    return (
        <fieldset aria-describedby="roles-error">
            <legend className="mb-1 font-semibold">{t('members.does')}</legend>
            {roles.map((role) => (
                <Tick
                    key={role}
                    name="roles[]"
                    value={role}
                    label={t(`role.${role}`)}
                    defaultChecked={chosen.does.includes(role)}
                />
            ))}
            {departments.map((department) => (
                <div key={department} className="grid grid-cols-2 gap-4">
                    <Tick
                        name="departments[]"
                        value={department}
                        label={t(`department.${department}`)}
                        checked={inside.includes(department)}
                        onCheckedChange={(isChosen) =>
                            setInside((all) =>
                                isChosen
                                    ? [...all, department]
                                    : all.filter((each) => each !== department),
                            )
                        }
                    />
                    {inside.includes(department) && (
                        <Tick
                            name="heads[]"
                            value={department}
                            label={t('field.department_head')}
                            about={` ${t(`department.${department}`)}`}
                            defaultChecked={chosen.heads.includes(department)}
                        />
                    )}
                </div>
            ))}
            {customRoles.map(({ id, name }) => (
                <Tick
                    key={id}
                    name="custom[]"
                    value={String(id)}
                    label={name}
                    defaultChecked={chosen.custom.some(
                        (custom) => custom.id === id,
                    )}
                />
            ))}
            <div id="roles-error">
                <InputError message={error} />
            </div>
        </fieldset>
    );
}
