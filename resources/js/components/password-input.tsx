import { Eye, EyeOff } from 'lucide-react';
import type { ComponentProps } from 'react';
import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';

export default function PasswordInput(
    props: Omit<ComponentProps<'input'>, 'type' | 'className'>,
) {
    const [visible, setVisible] = useState(false);
    const Icon = visible ? EyeOff : Eye;

    return (
        <div className="relative">
            <Input
                type={visible ? 'text' : 'password'}
                className="pr-12"
                {...props}
            />
            <button
                type="button"
                onClick={() => setVisible(!visible)}
                className="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-md text-muted hover:text-ink"
                aria-label={t(
                    visible ? 'field.hide_password' : 'field.show_password',
                )}
            >
                <Icon className="size-4" aria-hidden="true" />
            </button>
        </div>
    );
}
