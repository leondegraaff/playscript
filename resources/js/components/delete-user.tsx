import { Form } from '@inertiajs/react';
import Field from '@/components/field';
import Panel from '@/components/panel';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { t } from '@/lib/i18n';
import { clearAll } from '@/lib/offline';
import { destroy } from '@/routes/profile';

export default function DeleteUser() {
    return (
        <Panel title={t('settings.delete_account')}>
            <Dialog>
                <DialogTrigger asChild>
                    <Button variant="destructive" className="self-start">
                        {t('settings.delete_account')}
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogTitle>
                        {t('settings.delete_account_title')}
                    </DialogTitle>
                    <DialogDescription>
                        {t('common.irreversible')}
                    </DialogDescription>
                    <Form
                        {...destroy.form()}
                        options={{ preserveScroll: true }}
                        onSuccess={() => void clearAll()}
                        className="grid gap-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <Field
                                    name="password"
                                    label={t('field.password')}
                                    error={errors.password}
                                >
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="current-password"
                                    />
                                </Field>
                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button type="button" variant="outline">
                                            {t('common.cancel')}
                                        </Button>
                                    </DialogClose>
                                    <Button
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        {t('common.remove')}
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </Panel>
    );
}
