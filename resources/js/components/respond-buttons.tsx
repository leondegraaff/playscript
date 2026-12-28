import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { dayLabel } from '@/lib/planning';
import { cn } from '@/lib/utils';
import { respond } from '@/routes/productions/planning/events';
import type { EventSummary, OwnCall } from '@/types';

/** 'Ik kom' and 'Afmelden', until the event starts. */
export default function RespondButtons({
    production,
    event,
    own,
    isOnCard = false,
}: {
    production: string;
    event: EventSummary;
    own: OwnCall;
    /** On the coloured card of the next event. */
    isOnCard?: boolean;
}) {
    const place = { production, event: event.id };

    if (!own.can_respond) {
        return null;
    }

    const isComing = own.response === 'coming';

    return (
        <div className="grid grid-cols-2 gap-2">
            {own.can_come && (
                <Button
                    variant={isOnCard || isComing ? 'default' : 'outline'}
                    aria-pressed={isComing}
                    onClick={() =>
                        router.put(
                            respond.url(place),
                            { response: 'coming' },
                            {
                                preserveScroll: true,
                                onError: ({ response }) =>
                                    toast.error(
                                        response ??
                                            t('common.something_went_wrong'),
                                    ),
                            },
                        )
                    }
                >
                    {t(isComing ? 'respond.is_coming' : 'respond.coming')}
                </Button>
            )}
            <FormDialog
                title={t('respond.cancel_title', {
                    event: `${event.label}, ${dayLabel(event.date)}`,
                })}
                submitLabel={t('respond.cancel')}
                form={respond.form(place)}
                trigger={
                    <Button
                        variant="outline"
                        className={cn(
                            isOnCard &&
                                'border-on-slate bg-transparent text-on-slate hover:bg-transparent',
                        )}
                    >
                        {t(
                            own.response === 'cancelled'
                                ? 'respond.change_reason'
                                : 'respond.cancel',
                        )}
                    </Button>
                }
                fields={(errors) => (
                    <>
                        <input
                            type="hidden"
                            name="response"
                            value="cancelled"
                        />
                        <Field
                            name="reason"
                            label={t('respond.reason')}
                            error={errors.reason ?? errors.response}
                        >
                            <Input
                                id="reason"
                                name="reason"
                                maxLength={255}
                                required
                                defaultValue={own.reason ?? ''}
                            />
                        </Field>
                    </>
                )}
            />
        </div>
    );
}
