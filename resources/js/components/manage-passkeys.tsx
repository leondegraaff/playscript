import { router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import ConfirmDialog from '@/components/confirm-dialog';
import Panel from '@/components/panel';
import PasskeyRegistration from '@/components/passkey-register';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import type { Passkey } from '@/types';

export type Props = {
    canManagePasskeys?: boolean;
    passkeys?: Passkey[];
};

export default function ManagePasskeys({
    canManagePasskeys = false,
    passkeys = [],
}: Props) {
    if (!canManagePasskeys) {
        return null;
    }

    return (
        <Panel title={t('passkeys.title')}>
            {passkeys.length === 0 ? (
                <p className="text-muted">{t('passkeys.empty')}</p>
            ) : (
                <ul className="divide-y-1 divide-soft rounded-md border">
                    {passkeys.map((passkey) => (
                        <PasskeyItem key={passkey.id} passkey={passkey} />
                    ))}
                </ul>
            )}
            <PasskeyRegistration onSuccess={() => router.reload()} />
        </Panel>
    );
}

function PasskeyItem({ passkey }: { passkey: Passkey }) {
    const { id, name, authenticator } = passkey;

    return (
        <li className="flex items-center justify-between gap-3 p-3">
            <div className="min-w-0">
                <p className="truncate font-semibold">
                    {[name, authenticator].filter(Boolean).join(' · ')}
                </p>
                <p className="text-small text-muted">
                    {passkey.last_used_at_diff
                        ? t('passkeys.last_used', {
                              when: passkey.last_used_at_diff,
                          })
                        : t('passkeys.added', {
                              when: passkey.created_at_diff,
                          })}
                </p>
            </div>
            <ConfirmDialog
                title={t('passkeys.remove_title', { name })}
                description={t('common.irreversible')}
                onConfirm={() =>
                    router.delete(destroy.url(id), { preserveScroll: true })
                }
            >
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={t('passkeys.remove_name', { name })}
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </ConfirmDialog>
        </li>
    );
}
